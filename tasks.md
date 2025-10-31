# Headless Todo API - Implementation Tasks

## Database Layer

### 1. Database Migrations
- [ ] Create `todos` table migration
  - Fields: id, title (string, required), due_date (datetime, nullable), priority (enum: low,medium,high, nullable), user_id (foreign key), folder_id (foreign key, nullable), timestamps
  - Indexes: user_id, folder_id, due_date, priority
- [ ] Create `folders` table migration
  - Fields: id, name (string), user_id (foreign key), timestamps
  - Indexes: user_id, name
- [ ] Create `access_tokens` table migration
  - Fields: id, user_id (foreign key), token (string, unique), expire (datetime, nullable), timestamps
  - Indexes: token, user_id, expire

### 2. Eloquent Models
- [ ] Create `Todo` model with relationships
  - BelongsTo User
  - BelongsTo Folder (nullable)
  - Fillable fields: title, due_date, priority, user_id, folder_id
  - Casts: due_date (datetime), priority (enum)
- [ ] Create `Folder` model with relationships
  - BelongsTo User
  - HasMany Todos
  - Fillable fields: name, user_id
- [ ] Create `AccessToken` model with relationships
  - BelongsTo User
  - Fillable fields: user_id, token, expire
  - Casts: expire (datetime)

## Authentication System

### 3. Token Management
- [ ] Create `GenerateTokenCommand` Artisan command
  - Signature: `generate:token {user_id} {expires=never}`
  - Generate secure random token
  - Handle "never" vs datetime expiration
  - Output token to user
  - Note: Only validate token expiration during requests, no automatic cleanup
- [ ] Create `TokenAuthentication` middleware
  - Validate Bearer token from Authorization header
  - Check token exists in access_tokens table
  - Validate expiration (if set)
  - Attach authenticated user to request
  - Return 401 for invalid/missing/expired tokens
- [ ] Register middleware in Kernel

### 4. API Routes Setup
- [ ] Create `api.php` routes file
- [ ] Apply token authentication middleware to all API routes
- [ ] Set up API route groups with proper versioning (e.g., /api/v1)

## API Controllers - Folders

### 5. FolderController
- [ ] Create `FolderController`
- [ ] `POST /api/folders` - Create Folder
  - Validate: name (required, string, max:255)
  - Return created folder with 201 status
- [ ] `GET /api/folders` - Folder List
  - Return all folders for authenticated user
  - Pagination support
- [ ] `PUT /api/folders/{id}` - Rename Folder
  - Validate: name (required, string, max:255)
  - Ensure folder belongs to authenticated user
  - Return updated folder
- [ ] `DELETE /api/folders/{id}` - Delete Folder
  - Ensure folder belongs to authenticated user
  - Set folder_id to null for all todos in this folder
  - Delete folder
  - Return 204 status

## API Controllers - Todos

### 6. TodoController
- [ ] Create `TodoController`
- [ ] `POST /api/todos` - Create Todo
  - Validate: title (required), due_date (nullable, date), priority (nullable, enum: low,medium,high), folder_id (nullable, exists:folders,id)
  - Ensure folder belongs to authenticated user if provided
  - Return created todo with 201 status
- [ ] `GET /api/todos` - Todo List (all + folder options)
  - Query parameters: folder_id (optional, "null" for unfoldered)
  - If folder_id=null: return todos with folder_id = null
  - If folder_id provided: return todos in that folder
  - If no folder_id: return all todos for user
  - Pagination support
- [ ] `PUT /api/todos/{id}` - Edit Todo
  - Validate: title (optional), due_date (optional), priority (optional), folder_id (optional)
  - Ensure todo belongs to authenticated user
  - Ensure folder belongs to user if folder_id provided
  - Return updated todo
- [ ] `DELETE /api/todos/{id}` - Delete Todo
  - Ensure todo belongs to authenticated user
  - Delete todo
  - Return 204 status

### 7. Todo Search Controller
- [ ] Create `TodoSearchController`
- [ ] `GET /api/todos/search` - Search Todos
  - Query parameters: title, due_date_from, due_date_to, priority, folder_id
  - Support individual and combined searches
  - Case-insensitive title search using LIKE matching
  - Date range filtering for due_date
  - Priority exact matching
  - Folder filtering (including "null" for unfoldered)
  - Always filter by authenticated user
  - Pagination support

## MCP Server Integration

### 8. MCP Server Setup
- [ ] Install MCP PHP SDK (`modelcontextprotocol/php-sdk`)
- [ ] Create MCP Server configuration
- [ ] Implement MCP Server class
  - Initialize server with proper configuration
  - Set up authentication integration (same tokens as REST API)
  - Share same business logic with REST API controllers
- [ ] MCP Tools Implementation
  - Folder management tools (create, list, rename, delete)
  - Todo management tools (create, list, update, delete)
  - Todo search tools
- [ ] MCP Server Command
  - Create Artisan command to start MCP server
  - Handle server lifecycle
  - Error handling and logging

## Testing

### 9. Feature Tests
- [ ] Token Management Tests
  - Test token generation command
  - Test authentication middleware
  - Test token expiration validation
- [ ] Folder API Tests
  - Test folder creation, listing, renaming, deletion
  - Test authorization (user can only access own folders)
  - Test folder deletion sets todos folder_id to null
- [ ] Todo API Tests
  - Test todo creation, listing, updating, deletion
  - Test authorization (user can only access own todos)
  - Test folder filtering
- [ ] Search API Tests
  - Test individual search parameters
  - Test combined search parameters
  - Test case-insensitive title search
  - Test date range filtering

### 10. Database Tests
- [ ] Model Relationship Tests
  - Test User-Folder-Todo relationships
  - Test AccessToken-User relationship
- [ ] Migration Tests
  - Test tables are created with correct structure
  - Test indexes are properly created

## Configuration & Documentation

### 11. Configuration
- [ ] Update environment variables if needed
- [ ] Configure rate limiting for API endpoints
- [ ] Set up proper CORS headers for API

### 12. Documentation
- [ ] Create API documentation (OpenAPI/Swagger)
  - Document all endpoints
  - Include request/response examples
  - Document authentication method
- [ ] Update README with setup and usage instructions
- [ ] Create MCP server usage documentation

## Error Handling & Validation

### 13. API Error Handling
- [ ] Create specific error responses for each failure scenario
  - Validation errors (422) - Detailed field-specific messages
  - Authentication errors (401) - "Invalid token", "Token expired", "Token missing"
  - Authorization errors (403) - "Access denied to this resource"
  - Not found errors (404) - "Folder not found", "Todo not found"
  - Server errors (500) - Generic server error message
- [ ] Implement global exception handler for API
- [ ] Add request validation for all endpoints
- [ ] Use Laravel standard JSON response format

### 14. Additional Considerations
- [ ] Add API rate limiting
- [ ] Implement request logging
- [ ] Add database transaction support for critical operations
- [ ] Consider adding soft deletes for todos/folders
- [ ] Add todo completion status if needed in future

## Implementation Decisions (Clarified)

1. **MCP Server Scope**: Share same functionality between REST API and MCP server
2. **Token Cleanup**: Only validate token expiration during requests, no automatic cleanup
3. **API Response Format**: Use Laravel standard JSON responses
4. **Search Details**: Case-insensitive search using LIKE matching
5. **Error Messages**: Specific error messages for different failure scenarios

## Implementation Status

### ✅ COMPLETED - Phase 1: Database Setup & Models
- [x] Create todos table migration with proper indexes
- [x] Create folders table migration with foreign keys
- [x] Create access_tokens table migration
- [x] Create Todo model with relationships to User and Folder
- [x] Create Folder model with relationships to User and Todos
- [x] Create AccessToken model with user relationship and expiration checking

### ✅ COMPLETED - Phase 2: Authentication System
- [x] Create GenerateTokenCommand Artisan command
  - Signature: `generate:token {user_id} {expires=never}`
  - Supports "never" or datetime expiration
  - Generates secure 64-character tokens
- [x] Create TokenAuthentication middleware
  - Validates Bearer tokens from Authorization header
  - Returns specific error messages for missing/invalid/expired tokens
  - Attaches authenticated user to request
- [x] Register middleware in Laravel Kernel

### ✅ COMPLETED - Phase 3: API Routes & Controllers
- [x] Set up API routes with token authentication middleware
- [x] Create FolderController with full CRUD operations
  - GET /api/folders - List folders (paginated)
  - POST /api/folders - Create folder
  - GET /api/folders/{id} - Show folder
  - PUT /api/folders/{id} - Update folder
  - DELETE /api/folders/{id} - Delete folder (sets todos.folder_id to null)
- [x] Create TodoController with full CRUD operations
  - GET /api/todos - List todos with folder filtering support
  - POST /api/todos - Create todo with folder validation
  - GET /api/todos/{id} - Show todo
  - PUT /api/todos/{id} - Update todo
  - DELETE /api/todos/{id} - Delete todo
- [x] Create TodoSearchController with advanced search functionality
  - GET /api/todos/search - Search by title, due date range, priority, folder

### ✅ COMPLETED - Phase 4: API Testing & Validation
- [x] Created test user and generated access token
- [x] Successfully tested all API endpoints:
  - Folder creation and listing
  - Todo creation with folder assignment
  - Search functionality (case-insensitive LIKE matching)
  - Authentication (returns proper error messages for missing/invalid tokens)
- [x] Fixed route ordering issue (search route before resource routes)

### ✅ COMPLETED - Phase 5: MCP Server Integration
- [x] Install official MCP PHP SDK (`mcp/sdk`)
- [x] Create TodoMCPServer class extending MCP Server
- [x] Implement MCP authentication system using same access tokens as REST API
- [x] Create complete set of MCP tools:
  - **Folder Management:** create_folder, list_folders, update_folder, delete_folder
  - **Todo Management:** create_todo, list_todos, update_todo, delete_todo
  - **Search:** search_todos with comprehensive filtering
- [x] Create MCP Server Artisan command (`mcp:serve`)
  - Options: --host (default: 127.0.0.1), --port (default: 3000)
  - Usage: `php artisan mcp:serve --host=0.0.0.0 --port=3000`
- [x] Share same business logic and authentication as REST API
- [x] Implement proper JSON responses and error handling
- [x] Support for MCP protocol version 2024-11-05

### ✅ COMPLETED - Phase 6: Testing, Documentation & Error Handling
- [x] Create comprehensive unit tests for models
  - AccessToken model tests (expiration checking, relationships)
  - Folder model tests (user relationships, todo relationships)
  - Todo model tests (folder and user relationships)
- [x] Create extensive feature tests for API endpoints
  - **Folder API Tests** (12 tests): Authentication, CRUD operations, validation, error handling
  - **Todo API Tests** (15 tests): CRUD operations, filtering, search, validation, authorization
  - **Authentication Middleware Tests** (12 tests): Token validation, error cases, user attachment
- [x] Create API documentation (docs/api.md)
  - Complete endpoint documentation with request/response examples
  - Authentication instructions and error handling examples
  - MCP server usage instructions
- [x] Create comprehensive README.md
  - Installation and setup instructions
  - API usage examples and command reference
  - Project structure and configuration details
- [x] Add error handling improvements
  - Custom exception handler with consistent JSON error responses
  - TodoException and FolderException for domain-specific errors
  - Enhanced controller error handling with try-catch blocks
  - Global API exception handling for better debugging

## ✅ PROJECT COMPLETED - ALL PHASES DONE

### Final Implementation Summary:
- **Database**: 3 migrations with proper relationships and indexes
- **Authentication**: Custom Bearer token system with expiration support
- **REST API**: Complete CRUD operations for todos and folders with advanced search
- **MCP Server**: Full Model Context Protocol integration with shared business logic
- **Testing**: 39 passing tests covering all functionality
- **Documentation**: Complete API documentation and comprehensive README
- **Error Handling**: Robust exception handling with consistent error responses

## Implementation Priority

1. **Phase 1**: ✅ Database setup, basic models, token system
2. **Phase 2**: ✅ Folder API endpoints
3. **Phase 3**: ✅ Todo API endpoints
4. **Phase 4**: ✅ Search functionality
5. **Phase 5**: ✅ MCP server integration (COMPLETED)
6. **Phase 6**: ✅ Testing, documentation & error handling (COMPLETED)

## Sample API Usage

### Authentication
```bash
# Generate token for user
php artisan generate:token 1

# Use token in API requests
curl -H "Authorization: Bearer YOUR_TOKEN_HERE" ...
```

### Sample API Endpoints Tested
```bash
# Create folder
curl -X POST "/api/folders" \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name": "Work Projects"}'

# Create todo
curl -X POST "/api/todos" \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title": "Complete project documentation", "priority": "high", "folder_id": 1}'

# Search todos
curl -X GET "/api/todos/search?title=documentation" \
  -H "Authorization: Bearer TOKEN"
```

## MCP Server Usage

### Starting the MCP Server
```bash
# Start MCP server on default host/port
php artisan mcp:serve

# Start MCP server with custom host/port
php artisan mcp:serve --host=0.0.0.0 --port=3000
```

### MCP Tools Available

The MCP server exposes the same functionality as the REST API through MCP tools:

1. **Folder Management**
   - `create_folder` - Create new folder
   - `list_folders` - List all folders
   - `update_folder` - Update existing folder
   - `delete_folder` - Delete folder

2. **Todo Management**
   - `create_todo` - Create new todo
   - `list_todos` - List todos with filtering
   - `update_todo` - Update existing todo
   - `delete_todo` - Delete todo

3. **Search**
   - `search_todos` - Search todos by title, due date, priority, folder

### MCP Authentication
The MCP server uses the same authentication tokens as the REST API. Include your access token in the client initialization:

```json
{
  "method": "initialize",
  "params": {
    "clientInfo": {
      "token": "YOUR_ACCESS_TOKEN_HERE"
    }
  }
}
```

### Example MCP Tool Call
```json
{
  "method": "tools/call",
  "params": {
    "name": "create_todo",
    "arguments": {
      "title": "Complete project documentation",
      "priority": "high",
      "folder_id": 1
    }
  }
}
```