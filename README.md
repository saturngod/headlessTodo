# Todo Later - Headless Todo API

Support RESTful API and MCP

## Installation

Copy `.env.example` to `.env` and edit it.

```
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

## Generate Token

```
php artisan generate:token
```

## To Run MCP Server

```
cd mcp
php -S localhost:1234 server.php
```

## To Run MCP Client

```json
{
	"servers": {
        "TodoApp": {
     			"url": "http://localhost:1234",
     			"type": "http",
     			"headers": {
        				"Authorization": "Bearer MY_TOKEN",
        				"Content-Type": "application/json"
     			}
        }
    }
}
```
