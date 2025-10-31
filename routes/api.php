<?php

use App\Http\Controllers\FolderController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\TodoSearchController;
use Illuminate\Support\Facades\Route;

// All API routes require token authentication
Route::middleware("token.auth")->group(function () {
    // Folder routes
    Route::apiResource("folders", FolderController::class);

    // Todo search route (must come before resource routes)
    Route::get("/todos/search", [TodoSearchController::class, "search"]);

    // Todo completion routes (must come before resource routes)
    Route::patch("/todos/{todo}/complete", [TodoController::class, "markAsCompleted"]);
    Route::patch("/todos/{todo}/incomplete", [TodoController::class, "markAsIncomplete"]);
    Route::patch("/todos/{todo}/toggle", [TodoController::class, "toggleCompletion"]);

    // Todo routes
    Route::apiResource("todos", TodoController::class);
});
