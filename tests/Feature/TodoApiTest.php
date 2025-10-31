<?php

use App\Models\AccessToken;
use App\Models\Folder;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('can list todos when authenticated', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-todo-token',
    ]);

    $folder = Folder::create([
        'name' => 'Work',
        'user_id' => $user->id,
    ]);

    $todo1 = Todo::create([
        'title' => 'Task 1',
        'user_id' => $user->id,
        'folder_id' => $folder->id,
    ]);

    $todo2 = Todo::create([
        'title' => 'Task 2',
        'user_id' => $user->id,
        'priority' => 'high',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-todo-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['title' => 'Task 1'])
        ->assertJsonFragment(['title' => 'Task 2']);
});

test('can list todos filtered by folder', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-filter-token',
    ]);

    $folder = Folder::create([
        'name' => 'Work',
        'user_id' => $user->id,
    ]);

    $todo1 = Todo::create([
        'title' => 'Work Task',
        'user_id' => $user->id,
        'folder_id' => $folder->id,
    ]);

    $todo2 = Todo::create([
        'title' => 'Personal Task',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-filter-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos?folder_id=' . $folder->id);

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Work Task')
        ->assertJsonPath('data.0.folder_id', $folder->id);
});

test('can list unorganized todos', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-unorg-token',
    ]);

    $folder = Folder::create([
        'name' => 'Work',
        'user_id' => $user->id,
    ]);

    $todo1 = Todo::create([
        'title' => 'Organized Task',
        'user_id' => $user->id,
        'folder_id' => $folder->id,
    ]);

    $todo2 = Todo::create([
        'title' => 'Unorganized Task',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-unorg-token',
        'Content-Type' => 'application/json',
    ])->getJson('/api/todos?folder_id=null');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Unorganized Task')
        ->assertJsonPath('data.0.folder_id', null);
});

test('can create todo with minimum fields', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-create-token',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-create-token',
        'Content-Type' => 'application/json',
    ])->postJson('/api/todos', [
        'title' => 'New Task',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('title', 'New Task')
        ->assertJsonPath('user_id', $user->id)
        ->assertJsonPath('due_date', null)
        ->assertJsonPath('priority', null)
        ->assertJsonPath('folder_id', null);

    $this->assertDatabaseHas('todos', [
        'title' => 'New Task',
        'user_id' => $user->id,
    ]);
});

test('can create todo with all fields', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-full-token',
    ]);

    $folder = Folder::create([
        'name' => 'Work',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-full-token',
        'Content-Type' => 'application/json',
    ])->postJson('/api/todos', [
        'title' => 'Complete Project',
        'due_date' => '2025-12-31',
        'priority' => 'high',
        'folder_id' => $folder->id,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('title', 'Complete Project')
        ->assertJsonPath('due_date', '2025-12-31T00:00:00.000000Z')
        ->assertJsonPath('priority', 'high')
        ->assertJsonPath('folder_id', $folder->id);
});

test('cannot create todo with invalid folder', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-invalid-folder-token',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-invalid-folder-token',
        'Content-Type' => 'application/json',
    ])->postJson('/api/todos', [
        'title' => 'Task with Invalid Folder',
        'folder_id' => 999,
    ]);

    $response->assertStatus(404)
        ->assertJson(['message' => 'Folder not found']);
});

test('can update todo', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-update-todo-token',
    ]);

    $folder = Folder::create([
        'name' => 'Work',
        'user_id' => $user->id,
    ]);

    $todo = Todo::create([
        'title' => 'Original Task',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-update-todo-token',
        'Content-Type' => 'application/json',
    ])->putJson("/api/todos/{$todo->id}", [
        'title' => 'Updated Task',
        'priority' => 'medium',
        'folder_id' => $folder->id,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('title', 'Updated Task')
        ->assertJsonPath('priority', 'medium')
        ->assertJsonPath('folder_id', $folder->id);

    $this->assertDatabaseHas('todos', [
        'id' => $todo->id,
        'title' => 'Updated Task',
        'priority' => 'medium',
        'folder_id' => $folder->id,
    ]);
});

test('can remove todo from folder', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-remove-folder-token',
    ]);

    $folder = Folder::create([
        'name' => 'Work',
        'user_id' => $user->id,
    ]);

    $todo = Todo::create([
        'title' => 'Task in Folder',
        'user_id' => $user->id,
        'folder_id' => $folder->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-remove-folder-token',
        'Content-Type' => 'application/json',
    ])->putJson("/api/todos/{$todo->id}", [
        'folder_id' => null,
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('folder_id', null);

    $this->assertDatabaseHas('todos', [
        'id' => $todo->id,
        'title' => 'Task in Folder',
        'folder_id' => null,
    ]);
});

test('can delete todo', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-delete-todo-token',
    ]);

    $todo = Todo::create([
        'title' => 'Task to Delete',
        'user_id' => $user->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-delete-todo-token',
        'Content-Type' => 'application/json',
    ])->deleteJson("/api/todos/{$todo->id}");

    $response->assertStatus(204);

    $this->assertDatabaseMissing('todos', [
        'id' => $todo->id,
        'title' => 'Task to Delete',
    ]);
});

test('cannot access another users todo', function () {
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

    $token = AccessToken::create([
        'user_id' => $user1->id,
        'token' => 'test-user1-token',
    ]);

    $todo = Todo::create([
        'title' => 'User 2 Task',
        'user_id' => $user2->id,
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-user1-token',
        'Content-Type' => 'application/json',
    ])->getJson("/api/todos/{$todo->id}");

    $response->assertStatus(404)
        ->assertJson(['message' => 'Todo not found']);
});

test('cannot create todo without title', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-no-title-token',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-no-title-token',
        'Content-Type' => 'application/json',
    ])->postJson('/api/todos', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['title']);
});

test('cannot create todo with invalid priority', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-invalid-priority-token',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-invalid-priority-token',
        'Content-Type' => 'application/json',
    ])->postJson('/api/todos', [
        'title' => 'Task',
        'priority' => 'invalid',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['priority']);
});

test('cannot create todo with invalid due date', function () {
    $user = User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    $token = AccessToken::create([
        'user_id' => $user->id,
        'token' => 'test-invalid-date-token',
    ]);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer test-invalid-date-token',
        'Content-Type' => 'application/json',
    ])->postJson('/api/todos', [
        'title' => 'Task',
        'due_date' => 'invalid-date',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['due_date']);
});
