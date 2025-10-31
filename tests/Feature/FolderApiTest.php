<?php

use App\Models\AccessToken;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('can list folders when authenticated', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-123',
    ]);

    $folder1 = Folder::create([
        'name' => 'Work',
        'user_id' => $user->id,
    ]);

    $folder2 = Folder::create([
        'name' => 'Personal',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-123',
        'Content-Type' => 'application/json',
    ])->getJson('/api/folders');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Personal')
        ->assertJsonPath('data.1.name', 'Work');
});

test('cannot list folders without authentication', function () {
    $response = $this->getJson('/api/folders');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Token missing']);
});

test('can create folder when authenticated', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-456',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-456',
        'Content-Type' => 'application/json',
    ])->postJson('/api/folders', [
        'name' => 'New Folder',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('name', 'New Folder')
        ->assertJsonPath('user_id', $user->id);

    $this->assertDatabaseHas('folders', [
        'name' => 'New Folder',
        'user_id' => $user->id,
    ]);
});

test('cannot create folder without name', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-789',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-789',
        'Content-Type' => 'application/json',
    ])->postJson('/api/folders', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

test('can show folder when owner', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-show',
    ]);

    $folder = Folder::create([
        'name' => 'My Folder',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-show',
        'Content-Type' => 'application/json',
    ])->getJson("/api/folders/{$folder->id}");

    $response->assertStatus(200)
        ->assertJsonPath('id', $folder->id)
        ->assertJsonPath('name', 'My Folder');
});

test('cannot show folder that does not exist', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-missing',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-missing',
        'Content-Type' => 'application/json',
    ])->getJson('/api/folders/999');

    $response->assertStatus(404)
        ->assertJson(['message' => 'Folder not found']);
});

test('can update folder when owner', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-update',
    ]);

    $folder = Folder::create([
        'name' => 'Original Name',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-update',
        'Content-Type' => 'application/json',
    ])->putJson("/api/folders/{$folder->id}", [
        'name' => 'Updated Name',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('name', 'Updated Name');

    $this->assertDatabaseHas('folders', [
        'id' => $folder->id,
        'name' => 'Updated Name',
        'user_id' => $user->id,
    ]);
});

test('cannot update folder without name', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-invalid',
    ]);

    $folder = Folder::create([
        'name' => 'Test Folder',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-invalid',
        'Content-Type' => 'application/json',
    ])->putJson("/api/folders/{$folder->id}", []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

test('can delete folder when owner', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-delete',
    ]);

    $folder = Folder::create([
        'name' => 'Folder to Delete',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-delete',
        'Content-Type' => 'application/json',
    ])->deleteJson("/api/folders/{$folder->id}");

    $response->assertStatus(204);

    $this->assertDatabaseMissing('folders', [
        'id' => $folder->id,
        'name' => 'Folder to Delete',
    ]);
});

test('cannot delete folder that does not exist', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-token-notfound',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-token-notfound',
        'Content-Type' => 'application/json',
    ])->deleteJson('/api/folders/999');

    $response->assertStatus(404)
        ->assertJson(['message' => 'Folder not found']);
});

test('cannot access folder with invalid token', function () {
    $response = $this->withHeaders([
        'Authorization' => 'Bearer invalid-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/folders');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Invalid token']);
});

test('cannot access folder with expired token', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'expired-token',
        'expire' => now()->subDay(),
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer expired-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/folders');

    $response->assertStatus(401)
        ->assertJson(['message' => 'Token expired']);
});