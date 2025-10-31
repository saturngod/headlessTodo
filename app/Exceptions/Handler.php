<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\AuthenticationException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $exception): JsonResponse
    {
        // Handle API requests with consistent JSON error responses
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->handleApiException($request, $exception);
        }

        return parent::render($request, $exception);
    }

    /**
     * Handle API exceptions and return consistent JSON responses.
     */
    protected function handleApiException(Request $request, Throwable $exception): JsonResponse
    {
        $exception = $this->prepareException($exception);

        if ($exception instanceof ValidationException) {
            return $this->handleValidationException($request, $exception);
        }

        if ($exception instanceof ModelNotFoundException) {
            return $this->handleModelNotFoundException($request, $exception);
        }

        if ($exception instanceof AuthenticationException) {
            return $this->handleAuthenticationException($request, $exception);
        }

        if ($exception instanceof \App\Exceptions\TodoException) {
            return $this->handleTodoException($exception);
        }

        if ($exception instanceof \App\Exceptions\FolderException) {
            return $this->handleFolderException($exception);
        }

        // Handle other exceptions
        return response()->json([
            'success' => false,
            'message' => 'An unexpected error occurred',
            'error' => config('app.debug') ? $exception->getMessage() : 'Server error',
            'code' => 500
        ], 500);
    }

    /**
     * Handle validation exceptions.
     */
    protected function handleValidationException(Request $request, ValidationException $exception): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $exception->errors(),
            'code' => 422
        ], 422);
    }

    /**
     * Handle model not found exceptions.
     */
    protected function handleModelNotFoundException(Request $request, ModelNotFoundException $exception): JsonResponse
    {
        $modelName = class_basename($exception->getModel());

        return response()->json([
            'success' => false,
            'message' => "{$modelName} not found",
            'code' => 404
        ], 404);
    }

    /**
     * Handle authentication exceptions.
     */
    protected function handleAuthenticationException(Request $request, AuthenticationException $exception): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated',
            'code' => 401
        ], 401);
    }

    /**
     * Handle Todo exceptions.
     */
    protected function handleTodoException(\App\Exceptions\TodoException $exception): JsonResponse
    {
        // For validation errors, return Laravel's standard format
        if ($exception->getCode() === 422 && $exception->getDetails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $exception->getDetails()
            ], 422);
        }

        return response()->json([
            'message' => $exception->getMessage()
        ], $exception->getCode());
    }

    /**
     * Handle Folder exceptions.
     */
    protected function handleFolderException(\App\Exceptions\FolderException $exception): JsonResponse
    {
        return response()->json([
            'message' => $exception->getMessage()
        ], $exception->getCode());
    }
}