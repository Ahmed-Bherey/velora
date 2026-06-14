<?php

namespace App\Exceptions;

use App\Helpers\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->handleApiException($e);
        }

        return parent::render($request, $e);
    }

    private function handleApiException(Throwable $e)
    {
        if ($e instanceof ValidationException) {
            return ApiResponse::validationError($e->errors(), $e->getMessage());
        }

        if ($e instanceof ModelNotFoundException) {
            $model = class_basename($e->getModel());
            return ApiResponse::notFound("{$model} not found.");
        }

        if ($e instanceof NotFoundHttpException) {
            return ApiResponse::notFound('Route not found.');
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::unauthorized('Unauthenticated. Please log in.');
        }

        if ($e instanceof AccessDeniedHttpException) {
            return ApiResponse::forbidden('You are not authorized to perform this action.');
        }

        if ($e instanceof HttpException) {
            return ApiResponse::error(
                $e->getMessage() ?: 'Request failed.',
                null,
                $e->getStatusCode()
            );
        }

        if ($e instanceof ReservationConflictException) {
            return ApiResponse::error($e->getMessage(), null, 409);
        }

        if ($e instanceof TableUnavailableException) {
            return ApiResponse::error($e->getMessage(), null, 422);
        }

        if ($e instanceof \InvalidArgumentException) {
            return ApiResponse::error($e->getMessage(), null, 422);
        }

        // Generic server error
        return ApiResponse::error(
            config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.',
            null,
            500
        );
    }
}
