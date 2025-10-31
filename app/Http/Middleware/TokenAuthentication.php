<?php

namespace App\Http\Middleware;

use App\Models\AccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TokenAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get Authorization header
        $authHeader = $request->header('Authorization');

        if (!$authHeader) {
            return response()->json([
                'message' => 'Token missing'
            ], 401);
        }

        // Extract Bearer token
        if (!str_starts_with($authHeader, 'Bearer ')) {
            return response()->json([
                'message' => 'Invalid token format. Use: Bearer <token>'
            ], 401);
        }

        $token = substr($authHeader, 7); // Remove "Bearer " prefix

        // Find token in database
        $accessToken = AccessToken::with('user')->where('token', $token)->first();

        if (!$accessToken) {
            return response()->json([
                'message' => 'Invalid token'
            ], 401);
        }

        // Check if token is expired
        if ($accessToken->isExpired()) {
            return response()->json([
                'message' => 'Token expired'
            ], 401);
        }

        // Attach authenticated user to request
        $request->setUserResolver(function () use ($accessToken) {
            return $accessToken->user;
        });

        return $next($request);
    }
}
