<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use App\Exceptions\TodoException;
use App\Exceptions\FolderException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TodoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Todo::where('user_id', request()->user()->id);

            // Handle folder filtering
            $folderId = $request->query('folder_id');
            if ($folderId !== null) {
                if ($folderId === 'null') {
                    $query->whereNull('folder_id');
                } else {
                    $query->where('folder_id', $folderId);
                }
            }

            $todos = $query->with('folder')
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return response()->json($todos);

        } catch (\Exception $e) {
            return $this->handleException($e, 'Failed to retrieve todos');
        }
    }

    /**
     * Handle exceptions and return consistent error responses.
     */
    protected function handleException(\Exception $e, string $defaultMessage): JsonResponse
    {
        if ($e instanceof TodoException) {
            return response()->json($e->toArray(), $e->getCode());
        }

        if ($e instanceof FolderException) {
            return response()->json($e->toArray(), $e->getCode());
        }

        if ($e instanceof ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => 'Todo not found',
                'code' => 404
            ], 404);
        }

        return response()->json([
            'success' => false,
            'message' => $defaultMessage,
            'error' => config('app.debug') ? $e->getMessage() : 'Server error'
        ], 500);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'due_date' => 'nullable|date',
                'priority' => 'nullable|in:low,medium,high',
                'folder_id' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()->toArray()
                ], 422);
            }

            // Validate folder belongs to user if provided
            if ($request->folder_id) {
                $folder = \App\Models\Folder::where('id', $request->folder_id)
                    ->where('user_id', request()->user()->id)
                    ->first();

                if (!$folder) {
                    return response()->json([
                        'message' => 'Folder not found'
                    ], 404);
                }
            }

            $todo = Todo::create([
                'title' => $request->title,
                'due_date' => $request->due_date,
                'priority' => $request->priority,
                'folder_id' => $request->folder_id,
                'user_id' => request()->user()->id,
            ]);

            return response()->json($todo->load('folder'), 201);

        } catch (TodoException $e) {
            return response()->json($e->toArray(), $e->getCode());
        } catch (FolderException $e) {
            return response()->json($e->toArray(), $e->getCode());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create todo',
                'error' => config('app.debug') ? $e->getMessage() : 'Server error'
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        try {
            $todo = Todo::where('user_id', request()->user()->id)
                ->with('folder')
                ->findOrFail($id);

            return response()->json($todo);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Todo not found'
            ], 404);
        } catch (\Exception $e) {
            return $this->handleException($e, 'Failed to retrieve todo');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'due_date' => 'sometimes|nullable|date',
            'priority' => 'sometimes|nullable|in:low,medium,high',
            'folder_id' => 'sometimes|nullable|exists:folders,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $todo = Todo::where('user_id', request()->user()->id)->find($id);

        if (!$todo) {
            return response()->json([
                'message' => 'Todo not found'
            ], 404);
        }

        // Validate folder belongs to user if provided
        if ($request->has('folder_id') && $request->folder_id) {
            $folder = \App\Models\Folder::where('id', $request->folder_id)
                ->where('user_id', request()->user()->id)
                ->first();

            if (!$folder) {
                return response()->json([
                    'message' => 'Folder not found'
                ], 404);
            }
        }

        $todo->update($request->all());

        return response()->json($todo->load('folder'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $todo = Todo::where('user_id', request()->user()->id)->find($id);

        if (!$todo) {
            return response()->json([
                'message' => 'Todo not found'
            ], 404);
        }

        $todo->delete();

        return response()->json(null, 204);
    }

    /**
     * Mark a todo as completed.
     */
    public function markAsCompleted(string $id): JsonResponse
    {
        try {
            $todo = Todo::where('user_id', request()->user()->id)->find($id);

            if (!$todo) {
                return response()->json([
                    'message' => 'Todo not found'
                ], 404);
            }

            $todo->markAsCompleted();

            return response()->json([
                'message' => 'Todo marked as completed successfully',
                'todo' => $todo->load('folder')
            ]);

        } catch (\Exception $e) {
            return $this->handleException($e, 'Failed to mark todo as completed');
        }
    }

    /**
     * Mark a todo as incomplete.
     */
    public function markAsIncomplete(string $id): JsonResponse
    {
        try {
            $todo = Todo::where('user_id', request()->user()->id)->find($id);

            if (!$todo) {
                return response()->json([
                    'message' => 'Todo not found'
                ], 404);
            }

            $todo->markAsIncomplete();

            return response()->json([
                'message' => 'Todo marked as incomplete successfully',
                'todo' => $todo->load('folder')
            ]);

        } catch (\Exception $e) {
            return $this->handleException($e, 'Failed to mark todo as incomplete');
        }
    }

    /**
     * Toggle the completion status of a todo.
     */
    public function toggleCompletion(string $id): JsonResponse
    {
        try {
            $todo = Todo::where('user_id', request()->user()->id)->find($id);

            if (!$todo) {
                return response()->json([
                    'message' => 'Todo not found'
                ], 404);
            }

            $previousStatus = $todo->completed;
            $todo->toggleCompletion();
            $newStatus = $todo->completed;

            return response()->json([
                'message' => sprintf(
                    'Todo completion status changed from %s to %s successfully',
                    $previousStatus ? 'completed' : 'incomplete',
                    $newStatus ? 'completed' : 'incomplete'
                ),
                'todo' => $todo->load('folder')
            ]);

        } catch (\Exception $e) {
            return $this->handleException($e, 'Failed to toggle todo completion status');
        }
    }
}
