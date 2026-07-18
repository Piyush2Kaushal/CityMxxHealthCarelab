<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Verifies the bearer token and rejects tokens belonging to users who
 * have since been deactivated or deleted — a valid signature alone is
 * not enough to get through here.
 */
class JwtAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (TokenExpiredException) {
            return response()->json([
                'success' => false,
                'message' => 'Your session has expired. Please log in again.',
                'code'    => 'token_expired',
            ], 401);
        } catch (TokenInvalidException) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid authentication token.',
                'code'    => 'token_invalid',
            ], 401);
        } catch (JWTException) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication token not provided.',
                'code'    => 'token_absent',
            ], 401);
        }

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'This account has been deactivated.',
                'code'    => 'account_disabled',
            ], 403);
        }

        return $next($request);
    }
}
