# Authentication Guide

## Overview

The Todo API uses Bearer token authentication for all API endpoints. Each request must include a valid access token in the `Authorization` header.

## Authentication Method

### Bearer Token

All API endpoints require authentication using Bearer tokens in the Authorization header:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
```

## Token Management

### Creating Access Tokens

Access tokens are managed through the Laravel application using the custom command:

```bash
php artisan generate:token [user_id] [never|datetime]
```

**Parameters:**
- `user_id` (optional): ID of the user to generate token for (default: 1)
- `expiration` (optional): Token expiration time (default: never)

**Examples:**
```bash
# Generate token for user 1 that never expires
php artisan generate:token

# Generate token for user 2 that expires on December 31, 2023
php artisan generate:token 2 "2023-12-31 23:59:59"

# Generate token that expires in 30 days
php artisan generate:token 1 "+30 days"
```

### Token Storage

Access tokens are stored in the `access_tokens` table with the following structure:
- `id`: Primary key
- `user_id`: ID of the user who owns the token
- `token`: The actual token string
- `expire`: Token expiration timestamp (nullable)
- `created_at`: Token creation timestamp
- `updated_at`: Token last update timestamp

## Using the API with Authentication

### Example Requests

#### Get all todos with authentication
```bash
curl -X GET "http://localhost:8000/api/todos" \
  -H "Authorization: Bearer your_token_here" \
  -H "Accept: application/json"
```

#### Create a new todo with authentication
```bash
curl -X POST "http://localhost:8000/api/todos" \
  -H "Authorization: Bearer your_token_here" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Buy groceries",
    "priority": "high",
    "due_date": "2023-12-31"
  }'
```

#### Search todos with authentication
```bash
curl -X GET "http://localhost:8000/api/todos/search?title=groceries&priority=high" \
  -H "Authorization: Bearer your_token_here" \
  -H "Accept: application/json"
```

## Authentication Errors

### 401 Unauthorized

When authentication fails, the API returns a 401 status with an error response:

```json
{
  "message": "Unauthenticated."
}
```

Common causes:
- Missing `Authorization` header
- Invalid token format
- Expired token
- Token not found in database

### Token Validation

The custom middleware `token.auth` validates tokens by:
1. Extracting the token from the `Authorization` header
2. Looking up the token in the `access_tokens` table
3. Checking if the token has expired (if expiration is set)
4. Retrieving the associated user and making them available to the request

## Security Considerations

### Token Security

- **Keep tokens secret**: Access tokens grant full access to the user's data
- **Use HTTPS**: Always send tokens over encrypted connections
- **Token rotation**: Consider implementing token rotation for enhanced security
- **Limited scope**: Tokens provide full access to the user's todos and folders

### Best Practices

1. **Storage**: Store tokens securely on the client side (e.g., secure storage on mobile apps, httpOnly cookies for web apps)
2. **Transmission**: Always send tokens over HTTPS to prevent interception
3. **Expiration**: Use appropriate expiration times based on your security requirements
4. **Revocation**: Implement token revocation mechanisms for compromised tokens
5. **Monitoring**: Log authentication attempts and monitor for suspicious activity

## User Management

### Creating Users

Users are typically created through Laravel's built-in authentication system or programmatically:

```php
// Using Laravel Tinker
$user = App\Models\User::create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'password' => bcrypt('secure_password')
]);
```

### Default User

If no user ID is specified when generating a token, the system defaults to user ID 1. Ensure this user exists in your database.

## Integration Examples

### JavaScript/Fetch API

```javascript
const token = 'your_token_here';

const response = await fetch('/api/todos', {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
});

const data = await response.json();
console.log(data);
```

### Python/Requests

```python
import requests

token = 'your_token_here'
headers = {
    'Authorization': f'Bearer {token}',
    'Content-Type': 'application/json',
    'Accept': 'application/json'
}

response = requests.get('http://localhost:8000/api/todos', headers=headers)
data = response.json()
print(data)
```

### PHP/Guzzle

```php
use GuzzleHttp\Client;

$client = new Client();
$token = 'your_token_here';

$response = $client->get('http://localhost:8000/api/todos', [
    'headers' => [
        'Authorization' => "Bearer {$token}",
        'Accept' => 'application/json'
    ]
]);

$data = json_decode($response->getBody(), true);
print_r($data);
```

## Troubleshooting

### Common Issues

1. **"Unauthenticated" error**
   - Verify the token is correct
   - Check if the token has expired
   - Ensure the Authorization header format is correct

2. **"User not found" error**
   - Verify the user ID associated with the token exists
   - Check if the user is active/not deleted

3. **CORS issues**
   - Ensure your API is configured to handle CORS properly
   - Check that the Authorization header is allowed in CORS configuration

### Debugging

To debug authentication issues, you can:

1. Check the Laravel logs for authentication errors
2. Verify the token exists in the `access_tokens` table
3. Use debugging tools to inspect request headers
4. Enable debug mode to see detailed error messages

```bash
# Check tokens in the database
php artisan tinker
>>> App\Models\AccessToken::all();
```