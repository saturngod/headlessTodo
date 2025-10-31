# Todo API Documentation

This directory contains comprehensive documentation for the Todo API, including OpenAPI specifications and authentication guides.

## Documentation Files

### API Specification
- **`api.yaml`** - Complete OpenAPI 3.1.0 specification for all REST endpoints
  - Includes all todo and folder endpoints
  - Detailed request/response schemas
  - Authentication requirements
  - Error responses
  - Example requests and responses

### Authentication
- **`authentication.md`** - Detailed guide to API authentication
  - Token generation and management
  - Authentication methods
  - Security best practices
  - Integration examples in multiple languages

## Quick Start

### 1. Generate an Access Token
```bash
php artisan generate:token
```

### 2. Make Your First API Call
```bash
curl -X GET "http://localhost:8000/api/todos" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json"
```

## API Overview

### Base URL
- Development: `http://localhost:8000/api`
- Production: `https://yourdomain.com/api`

### Authentication
All endpoints require Bearer token authentication:
```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

### Core Resources

#### Todos
- `GET /todos` - List todos with pagination and filtering
- `POST /todos` - Create a new todo
- `GET /todos/{id}` - Get a specific todo
- `PUT/PATCH /todos/{id}` - Update a todo
- `DELETE /todos/{id}` - Delete a todo
- `PATCH /todos/{id}/complete` - Mark todo as completed
- `PATCH /todos/{id}/incomplete` - Mark todo as incomplete
- `PATCH /todos/{id}/toggle` - Toggle completion status
- `GET /todos/search` - Search todos with multiple criteria

#### Folders
- `GET /folders` - List folders with pagination
- `POST /folders` - Create a new folder
- `GET /folders/{id}` - Get a specific folder
- `PUT/PATCH /folders/{id}` - Update a folder
- `DELETE /folders/{id}` - Delete a folder

## Features

### Todo Management
- Create, read, update, delete todos
- Assign todos to folders
- Set due dates and priority levels
- Mark todos as completed/incomplete
- Search and filter todos

### Folder Organization
- Create and manage folders
- Organize todos by category
- Nested folder support (planned)

### Advanced Search
- Search by title (case-insensitive)
- Filter by due date range
- Filter by priority level
- Filter by completion status
- Filter by folder

### Pagination
- All list endpoints support pagination
- 20 items per page by default
- Full pagination metadata included

## Data Models

### Todo
```json
{
  "id": 1,
  "title": "Buy groceries",
  "due_date": "2023-12-31",
  "priority": "high",
  "completed": false,
  "completed_at": null,
  "user_id": 1,
  "folder_id": 1,
  "folder": { ... },
  "created_at": "2023-01-01T00:00:00.000000Z",
  "updated_at": "2023-01-01T00:00:00.000000Z"
}
```

### Folder
```json
{
  "id": 1,
  "name": "Work Projects",
  "user_id": 1,
  "created_at": "2023-01-01T00:00:00.000000Z",
  "updated_at": "2023-01-01T00:00:00.000000Z"
}
```

## Error Handling

The API returns standard HTTP status codes and consistent error responses:

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "title": ["The title field is required."]
  }
}
```

Common status codes:
- `200` - Success
- `201` - Created
- `204` - No Content (successful deletion)
- `400` - Bad Request
- `401` - Unauthorized
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

## Testing

### Setup
1. Copy `.env.example` to `.env` and configure your database
2. Run `composer install`
3. Run `php artisan migrate`
4. Generate a test token: `php artisan generate:token`

### Test Examples
```bash
# Create a todo
curl -X POST "http://localhost:8000/api/todos" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Test todo",
    "priority": "high"
  }'

# Search todos
curl -X GET "http://localhost:8000/api/todos/search?priority=high&completed=false" \
  -H "Authorization: Bearer YOUR_TOKEN"

# Create a folder
curl -X POST "http://localhost:8000/api/folders" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test Folder"
  }'
```

## Tools and Integration

### Swagger UI
You can view the interactive API documentation using Swagger UI:
1. Install Swagger UI locally or use an online version
2. Load the `api.yaml` file
3. Explore and test endpoints directly from your browser

### Postman Collection
Import the OpenAPI specification into Postman:
1. Open Postman
2. Click "Import"
3. Select "Link" and paste your API URL
4. Or upload the `api.yaml` file

### Code Generation
Use the OpenAPI specification to generate client SDKs:
- OpenAPI Generator
- Swagger Codegen
- Various language-specific generators

## Rate Limiting

Currently, the API does not implement rate limiting. Consider implementing rate limiting based on:
- Tokens per minute/hour
- Endpoints with different limits
- User-based limits

## Security Considerations

- All endpoints require authentication
- Tokens are stored securely in the database
- HTTPS recommended for production
- Consider implementing token rotation
- Validate and sanitize all input
- Implement proper CORS policies

## Development

### Adding New Endpoints
1. Update the route definitions in `routes/api.php`
2. Implement the controller methods
3. Update the OpenAPI specification in `docs/api.yaml`
4. Add appropriate tests

### Database Schema
The API uses the following main tables:
- `users` - User accounts
- `todos` - Todo items
- `folders` - Folder organization
- `access_tokens` - API authentication tokens

## Support

For issues or questions about the API:
1. Check the authentication guide
2. Review the OpenAPI specification
3. Test with the provided examples
4. Check Laravel logs for debugging information