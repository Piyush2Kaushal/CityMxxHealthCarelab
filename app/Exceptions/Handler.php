<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;

/**
 * Every API failure comes back as the same JSON envelope with a correct
 * status code. Internals are never leaked in production.
 */
class Handler extends ExceptionHandler
{
    protected $dontFlash = ['current_password', 'password', 'password_confirmation'];

    public function register(): void
    {
        $this->renderable(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return $this->renderApiException($e);
        });
    }

    private function renderApiException(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => $this->json(
                'The given data was invalid.', 422, $e->errors()
            ),

            $e instanceof AuthenticationException => $this->json(
                'Unauthenticated. Please log in.', 401
            ),

            $e instanceof TokenExpiredException => $this->json(
                'Your session has expired. Please log in again.', 401, null, 'token_expired'
            ),

            $e instanceof TokenInvalidException => $this->json(
                'Invalid authentication token.', 401, null, 'token_invalid'
            ),

            $e instanceof JWTException => $this->json(
                'Authentication token not provided.', 401, null, 'token_absent'
            ),

            $e instanceof AuthorizationException => $this->json(
                $e->getMessage() ?: 'You are not authorised to perform this action.', 403
            ),

            $e instanceof ModelNotFoundException => $this->json(
                'The requested resource was not found.', 404
            ),

            $e instanceof NotFoundHttpException => $this->json(
                'Endpoint not found.', 404
            ),

            $e instanceof MethodNotAllowedHttpException => $this->json(
                'This HTTP method is not allowed on this endpoint.', 405
            ),

            $e instanceof TooManyRequestsHttpException => $this->json(
                'Too many requests. Please slow down and try again shortly.', 429
            ),

            $e instanceof HttpExceptionInterface => $this->json(
                $e->getMessage() ?: 'Request failed.', $e->getStatusCode()
            ),

            // Anything unhandled: log it, show a generic message in production.
            default => $this->json(
                config('app.debug') ? $e->getMessage() : 'An unexpected server error occurred.',
                500,
                config('app.debug') ? [
                    'exception' => get_class($e),
                    'file'      => $e->getFile(),
                    'line'      => $e->getLine(),
                    'trace'     => collect($e->getTrace())->take(5)->all(),
                ] : null
            ),
        };
    }

    private function json(string $message, int $status, mixed $errors = null, ?string $code = null): JsonResponse
    {
        $payload = ['success' => false, 'message' => $message];

        if ($code) {
            $payload['code'] = $code;
        }

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
