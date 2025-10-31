<?php
require_once __DIR__ . "/../vendor/autoload.php";
require_once __DIR__ . "/McpLogger.php";

// Bootstrap Laravel application
$app = require_once __DIR__ . "/../bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Now load MCP bootstrap
require_once __DIR__ . "/bootstrap.php";

chdir(__DIR__);

use Http\Discovery\Psr17Factory;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\Enum\LoggingLevel;
use Mcp\Schema\ServerCapabilities;
use Mcp\Server;
use Mcp\Server\ClientGateway;
use Mcp\Server\Session\FileSessionStore;
use Mcp\Server\Transport\StreamableHttpTransport;
use function GuzzleHttp\json_encode;

require_once __DIR__ . "/McpLogger.php";

$request = new Psr17Factory()->createServerRequestFromGlobals();

$sessionDir = __DIR__ . "/sessions";
$capabilities = new ServerCapabilities(logging: true, tools: true);
$logger = mcpLogger();

/**
 * Get current user ID from the Bearer token
 * This function extracts the user ID from the Authorization header using the AccessToken model
 */
function getCurrentUserId(ClientGateway $client): ?int
{
    try {
        // Use the PSR-7 request created at the top of the file (line 15)
        global $request;

        // Extract Bearer token from Authorization header using PSR-7 method
        $authHeader = $request->getHeaderLine("Authorization");

        if (empty($authHeader)) {
            McpLogger::warning("Authorization header missing");
            return null;
        }

        McpLogger::info(
            "Authorization header found: " . substr($authHeader, 0, 20) . "...",
        );

        // Extract Bearer token
        if (!str_starts_with($authHeader, "Bearer ")) {
            McpLogger::warning(
                "Invalid token format. Expected: Bearer <token>, got: " .
                    substr($authHeader, 0, 20) .
                    "...",
            );
            return null;
        }

        $token = substr($authHeader, 7); // Remove "Bearer " prefix

        if (empty($token)) {
            McpLogger::warning("Token is empty after Bearer prefix");
            return null;
        }

        McpLogger::info("Extracted token: " . substr($token, 0, 10) . "...");

        // Find token in database
        $accessToken = \App\Models\AccessToken::where("token", $token)->first();

        if (!$accessToken) {
            McpLogger::warning("Invalid access token - not found in database");
            return null;
        }

        // Check if token is expired
        if ($accessToken->isExpired()) {
            McpLogger::warning(
                "Access token expired on: " . $accessToken->expire,
            );
            return null;
        }

        McpLogger::info(
            sprintf("User authenticated via token: %s", $accessToken->user_id),
        );

        return $accessToken->user_id;
    } catch (\Exception $e) {
        McpLogger::error(
            "Error getting current user: " .
                $e->getMessage() .
                " in " .
                $e->getFile() .
                ":" .
                $e->getLine(),
        );
        return null;
    }
}

$server = Server::builder()
    ->setServerInfo("HTTP Client Communication Demo", "1.0.0")
    ->setLogger($logger)
    ->setContainer(container())
    ->setSession(new FileSessionStore($sessionDir))
    ->setCapabilities($capabilities)
    // Folder Management Tools
    ->addTool(
        function (ClientGateway $client, string $name): array {
            McpLogger::info(sprintf('Creating folder "%s"', $name));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $validator = validator(
                ["name" => $name],
                [
                    "name" => "required|string|max:255",
                ],
            );

            if ($validator->fails()) {
                throw new ToolCallException(
                    "Validation failed: " .
                        implode(", ", $validator->errors()->all()),
                );
            }

            $folder = \App\Models\Folder::create([
                "name" => $name,
                "user_id" => $userId,
            ]);

            McpLogger::info(sprintf('Folder "%s" created successfully', $name));

            return $folder->toArray();
        },
        name: "create_folder",
        description: "Create a new folder for organizing todos.",
    )

    ->addTool(
        function (ClientGateway $client): array {
            McpLogger::info("Fetching all folders");

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $folders = \App\Models\Folder::where("user_id", $userId)
                ->orderBy("name")
                ->get();

            McpLogger::info(sprintf("Found %d folders", $folders->count()));

            return $folders->toArray();
        },
        name: "list_folders",
        description: "List all folders for the current user.",
    )

    ->addTool(
        function (ClientGateway $client, int $folderId): array {
            McpLogger::info(sprintf("Fetching folder %d", $folderId));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $folder = \App\Models\Folder::where("user_id", $userId)->find(
                $folderId,
            );

            if (!$folder) {
                throw new ToolCallException("Folder not found", 404);
            }

            McpLogger::info(
                sprintf('Folder "%s" retrieved successfully', $folder->name),
            );

            return $folder->toArray();
        },
        name: "get_folder",
        description: "Get details of a specific folder.",
    )

    ->addTool(
        function (ClientGateway $client, int $folderId, string $name): array {
            McpLogger::info(
                sprintf('Updating folder %d to "%s"', $folderId, $name),
            );

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $validator = validator(
                ["name" => $name],
                [
                    "name" => "required|string|max:255",
                ],
            );

            if ($validator->fails()) {
                throw new ToolCallException(
                    "Validation failed: " .
                        implode(", ", $validator->errors()->all()),
                );
            }

            $folder = \App\Models\Folder::where("user_id", $userId)->find(
                $folderId,
            );

            if (!$folder) {
                throw new ToolCallException("Folder not found", 404);
            }

            $folder->update(["name" => $name]);

            McpLogger::info(
                sprintf('Folder updated to "%s" successfully', $name),
            );

            return $folder->toArray();
        },
        name: "update_folder",
        description: "Update an existing folder's name.",
    )

    ->addTool(
        function (ClientGateway $client, int $folderId): array {
            McpLogger::info(sprintf("Deleting folder %d", $folderId));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $folder = \App\Models\Folder::where("user_id", $userId)->find(
                $folderId,
            );

            if (!$folder) {
                throw new ToolCallException("Folder not found", 404);
            }

            // Set folder_id to null for all todos in this folder
            $folder->todos()->update(["folder_id" => null]);

            $folderName = $folder->name;
            $folder->delete();

            McpLogger::info(
                sprintf('Folder "%s" deleted successfully', $folderName),
            );

            return ["message" => "Folder deleted successfully"];
        },
        name: "delete_folder",
        description: "Delete a folder (todos will be unorganized but not deleted).",
    )

    // Todo Management Tools
    ->addTool(
        function (
            ClientGateway $client,
            string $title,
            ?string $dueDate = null,
            ?string $priority = null,
            ?int $folderId = null,
            ?bool $completed = null,
        ): array {
            McpLogger::info(sprintf('Creating todo "%s"', $title));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $data = [
                "title" => $title,
                "due_date" => $dueDate,
                "priority" => $priority,
                "folder_id" => $folderId,
                "completed" => $completed,
            ];

            $validator = validator($data, [
                "title" => "required|string|max:255",
                "due_date" => "nullable|date",
                "priority" => "nullable|in:low,medium,high",
                "folder_id" => "nullable|integer",
                "completed" => "nullable|boolean",
            ]);

            if ($validator->fails()) {
                throw new ToolCallException(
                    "Validation failed: " .
                        implode(", ", $validator->errors()->all()),
                );
            }

            // Validate folder belongs to user if provided
            if ($folderId) {
                $folder = \App\Models\Folder::where("id", $folderId)
                    ->where("user_id", $userId)
                    ->first();

                if (!$folder) {
                    throw new ToolCallException("Folder not found", 404);
                }
            }

            $todoData = [
                "title" => $title,
                "due_date" => $dueDate,
                "priority" => $priority,
                "folder_id" => $folderId,
                "user_id" => $userId,
            ];

            // Add completion data if provided
            if ($completed !== null) {
                $todoData["completed"] = $completed;
                $todoData["completed_at"] = $completed ? now() : null;
            }

            $todo = \App\Models\Todo::create($todoData);

            McpLogger::info(sprintf('Todo "%s" created successfully', $title));

            return $todo->load("folder")->toArray();
        },
        name: "create_todo",
        description: "Create a new todo item. Parameters: title (required, string), due_date (optional, YYYY-MM-DD format), priority (optional, low/medium/high), folder_id (optional, integer), completed (optional, boolean, default: false).",
    )

    ->addTool(
        function (ClientGateway $client, ?int $folderId = null): array {
            McpLogger::info("Fetching todos" . $folderId);

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $query = \App\Models\Todo::where("user_id", $userId);

            // Handle folder filtering
            if ($folderId !== null) {
                if ($folderId === 0) {
                    $query->whereNull("folder_id");
                } else {
                    $query->where("folder_id", $folderId);
                }
            }

            $todos = $query
                ->with("folder")
                ->orderBy("created_at", "desc")
                ->get();

            McpLogger::info(
                sprintf(
                    "Found %d todos %s",
                    $todos->count(),
                    json_encode($todos->toArray()),
                ),
            );

            return $todos->toArray();
        },
        name: "list_todos",
        description: "List todos, optionally filtered by folder (use 0 for unfoldered todos). Returns todos with completion status and timestamps.",
    )

    ->addTool(
        function (ClientGateway $client, int $todoId): array {
            McpLogger::info(sprintf("Fetching todo %d", $todoId));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $todo = \App\Models\Todo::where("user_id", $userId)
                ->with("folder")
                ->find($todoId);

            if (!$todo) {
                throw new ToolCallException("Todo not found", 404);
            }

            McpLogger::info(
                sprintf('Todo "%s" retrieved successfully', $todo->title),
            );

            return $todo->toArray();
        },
        name: "get_todo",
        description: "Get details of a specific todo.",
    )

    ->addTool(
        function (
            ClientGateway $client,
            int $todoId,
            ?string $title = null,
            ?string $dueDate = null,
            ?string $priority = null,
            ?int $folderId = null,
            ?bool $completed = null,
        ): array {
            McpLogger::info(sprintf("Updating todo %d", $todoId));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $updateData = [];
            if ($title !== null) {
                $updateData["title"] = $title;
            }
            if ($dueDate !== null) {
                $updateData["due_date"] = $dueDate;
            }
            if ($priority !== null) {
                $updateData["priority"] = $priority;
            }
            if ($folderId !== null) {
                $updateData["folder_id"] = $folderId;
            }
            if ($completed !== null) {
                $updateData["completed"] = $completed;
                $updateData["completed_at"] = $completed ? now() : null;
            }

            $validator = validator($updateData, [
                "title" => "sometimes|required|string|max:255",
                "due_date" => "sometimes|nullable|date",
                "priority" => "sometimes|nullable|in:low,medium,high",
                "folder_id" => "sometimes|nullable|exists:folders,id",
                "completed" => "sometimes|nullable|boolean",
            ]);

            if ($validator->fails()) {
                throw new ToolCallException(
                    "Validation failed: " .
                        implode(", ", $validator->errors()->all()),
                );
            }

            $todo = \App\Models\Todo::where("user_id", $userId)->find($todoId);

            if (!$todo) {
                throw new ToolCallException("Todo not found", 404);
            }

            // Validate folder belongs to user if provided
            if ($folderId !== null && $folderId) {
                $folder = \App\Models\Folder::where("id", $folderId)
                    ->where("user_id", $userId)
                    ->first();

                if (!$folder) {
                    throw new ToolCallException("Folder not found", 404);
                }
            }

            $todo->update($updateData);

            McpLogger::info(sprintf("Todo %d updated successfully", $todoId));

            return $todo->load("folder")->toArray();
        },
        name: "update_todo",
        description: "Update an existing todo. Available fields: title (string), due_date (YYYY-MM-DD format), priority (low/medium/high), folder_id (integer), completed (boolean). Only provide the fields you want to change.",
    )

    ->addTool(
        function (ClientGateway $client, int $todoId): array {
            McpLogger::info(sprintf("Deleting todo %d", $todoId));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $todo = \App\Models\Todo::where("user_id", $userId)->find($todoId);

            if (!$todo) {
                throw new ToolCallException("Todo not found", 404);
            }

            $todoTitle = $todo->title;
            $todo->delete();

            McpLogger::info(
                sprintf('Todo "%s" deleted successfully', $todoTitle),
            );

            return ["message" => "Todo deleted successfully"];
        },
        name: "delete_todo",
        description: "Delete a todo item.",
    )

    ->addTool(
        function (ClientGateway $client, int $todoId): array {
            McpLogger::info(sprintf("Completing todo %d", $todoId));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $todo = \App\Models\Todo::where("user_id", $userId)->find($todoId);

            if (!$todo) {
                throw new ToolCallException("Todo not found", 404);
            }

            $todo->markAsCompleted();

            McpLogger::info(
                sprintf(
                    'Todo "%s" marked as completed successfully',
                    $todo->title,
                ),
            );

            return $todo->load("folder")->toArray();
        },
        name: "complete_todo",
        description: "Mark a todo item as completed.",
    )

    ->addTool(
        function (ClientGateway $client, int $todoId): array {
            McpLogger::info(sprintf("Uncompleting todo %d", $todoId));

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $todo = \App\Models\Todo::where("user_id", $userId)->find($todoId);

            if (!$todo) {
                throw new ToolCallException("Todo not found", 404);
            }

            $todo->markAsIncomplete();

            McpLogger::info(
                sprintf(
                    'Todo "%s" marked as incomplete successfully',
                    $todo->title,
                ),
            );

            return $todo->load("folder")->toArray();
        },
        name: "uncomplete_todo",
        description: "Mark a todo item as incomplete.",
    )

    ->addTool(
        function (ClientGateway $client, int $todoId): array {
            McpLogger::info(
                sprintf("Toggling completion status for todo %d", $todoId),
            );

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $todo = \App\Models\Todo::where("user_id", $userId)->find($todoId);

            if (!$todo) {
                throw new ToolCallException("Todo not found", 404);
            }

            $previousStatus = $todo->completed;
            $todo->toggleCompletion();
            $newStatus = $todo->completed;

            McpLogger::info(
                sprintf(
                    'Todo "%s" completion status changed from %s to %s',
                    $todo->title,
                    $previousStatus ? "completed" : "incomplete",
                    $newStatus ? "completed" : "incomplete",
                ),
            );

            return $todo->load("folder")->toArray();
        },
        name: "toggle_todo_completion",
        description: "Toggle the completion status of a todo item.",
    )

    // Todo Search Tool
    ->addTool(
        function (
            ClientGateway $client,
            ?string $title = null,
            ?string $dueDateFrom = null,
            ?string $dueDateTo = null,
            ?string $priority = null,
            ?int $folderId = null,
            ?bool $completed = null,
        ): array {
            McpLogger::info("Searching todos with provided criteria");

            $userId = getCurrentUserId($client);
            if (!$userId) {
                throw new ToolCallException("User authentication required");
            }

            $query = \App\Models\Todo::where("user_id", $userId);

            // Search by title (case-insensitive LIKE matching)
            if ($title !== null && $title !== "") {
                $query->where("title", "LIKE", "%" . $title . "%");
                McpLogger::info(sprintf('Searching by title: "%s"', $title));
            }

            // Search by due date range
            if ($dueDateFrom !== null && $dueDateFrom !== "") {
                $query->whereDate("due_date", ">=", $dueDateFrom);
                McpLogger::info(
                    sprintf("Filtering by due date from: %s", $dueDateFrom),
                );
            }

            if ($dueDateTo !== null && $dueDateTo !== "") {
                $query->whereDate("due_date", "<=", $dueDateTo);
                McpLogger::info(
                    sprintf("Filtering by due date to: %s", $dueDateTo),
                );
            }

            // Search by priority
            if ($priority !== null && $priority !== "") {
                $query->where("priority", $priority);
                McpLogger::info(
                    sprintf("Filtering by priority: %s", $priority),
                );
            }

            // Search by folder
            if ($folderId !== null) {
                if ($folderId === 0) {
                    $query->whereNull("folder_id");
                    McpLogger::info("Filtering unfoldered todos");
                } else {
                    $query->where("folder_id", $folderId);
                    McpLogger::info(
                        sprintf("Filtering by folder ID: %d", $folderId),
                    );
                }
            }

            // Search by completion status
            if ($completed !== null) {
                $query->where("completed", $completed);
                McpLogger::info(
                    sprintf(
                        "Filtering by completion status: %s",
                        $completed ? "completed" : "incomplete",
                    ),
                );
            }

            $todos = $query
                ->with("folder")
                ->orderBy("created_at", "desc")
                ->get();

            McpLogger::info(
                sprintf("Search complete, found %d todos", $todos->count()),
            );

            return $todos->toArray();
        },
        name: "search_todos",
        description: "Search todos by title, due date range, priority, folder, or completion status. Parameters: title (partial match), due_date_from (YYYY-MM-DD), due_date_to (YYYY-MM-DD), priority (low/medium/high), folder_id (integer or 0 for unfoldered), completed (boolean). All parameters are optional.",
    )
    ->build();

$transport = new StreamableHttpTransport($request, logger: $logger);

$response = $server->run($transport);

new SapiEmitter()->emit($response);
