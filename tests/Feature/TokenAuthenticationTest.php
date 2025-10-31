<?php

use App\Http\Middleware\TokenAuthentication;
use App\Models\AccessToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('middleware passes with valid token', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'middleware-test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'valid-middleware-token',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer valid-middleware-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(200);
});

test('middleware fails with missing token', function () {
    $response = $this->getJson('/api/todos');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Token missing']);
});

test('middleware fails with malformed authorization header', function () {
    $response = $this->withHeaders([
        'Authorization' => 'InvalidFormat token123',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Invalid token format. Use: Bearer <token>']);
});

test('middleware fails with invalid token', function () {
    $response = $this->withHeaders([
        'Authorization' => 'Bearer invalid-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Invalid token']);
});

test('middleware fails with expired token', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'expired-test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'expired-middleware-token',
        'expire' => now()->subDay(),
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer expired-middleware-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Token expired']);
});

test('middleware passes with token that expires in future', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'future-test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'future-middleware-token',
        'expire' => now()->addDays(7),
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer future-middleware-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(200);
});

test('middleware passes with token that has no expiration', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'no-expiry-test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'no-expiry-token',
        'expire' => null,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer no-expiry-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(200);
});

test('middleware fails with empty bearer token', function () {
    $response = $this->withHeaders([
        'Authorization' => 'Bearer ',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Invalid token']);
});

test('middleware is case sensitive for Bearer prefix', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'case-test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'case-sensitive-token',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'bearer case-sensitive-token', // lowercase 'bearer'
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Invalid token format. Use: Bearer <token>']);
});

test('middleware attaches correct user to request', function () {
    $user1 = User::create([
        'name' => 'User 1',
        'email' => 'user1@example.com',
        'password' => 'password',
    ]);

    $user2 = User::create([
        'name' => 'User 2',
        'email' => 'user2@example.com',
        'password' => 'password',
    ]);

    $token1 = AccessToken::create([
        'user_id' => $user1->id,
        'token' => 'user1-token',
    ]);

    $token2 = AccessToken::create([
        'user_id' => $user2->id,
        'token' => 'user2-token',
    ]);

    // Create a todo with user1's token
    $createResponse = $this->withHeaders([
        'Authorization' => 'Bearer user1-token',
        'Content-Type' => 'application/json',
    ])->postJson('/api/todos', [
        'title' => 'User 1 Todo',
    ]);

    $createResponse->assertStatus(201)
        ->assertJsonPath('user_id', $user1->id);

    // Try to access with user2's token (should fail because todo belongs to user1)
    $todoId = $createResponse->json('id');
    $accessResponse = $this->withHeaders([
        'Authorization' => 'Bearer user2-token',
        'Content-Type' => 'application/json',
    ])->getJson("/api/todos/{$todoId}");

    $accessResponse->assertStatus(404);
});

test('middleware protects folders endpoint', function () {
    $response = $this->getJson('/api/folders');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Token missing']);
});

test('middleware protects todos search endpoint', function () {
    $response = $this->getJson('/api/todos/search');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Token missing']);
});