<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->isJson() || $request->acceptsJson() || true) {
                $status = 500;
                $type = 'internalServer';
                $title = 'Internal Server Error';
                $details = $e->getMessage();
                $errors = null;


                if ($e instanceof AuthenticationException) {
                    $status = 401;
                    $type = 'unauthorized';
                    $title = 'Unauthorized';
                    $details = 'Authorization required';
                } elseif ($e instanceof AuthorizationException) {
                    $status = 403;
                    $type = 'forbidden';
                    $title = 'Forbidden';
                    $details = 'Insufficient Privileges';
                } else if ($e instanceof NotFoundHttpException) {
                    $status = 404;
                    $type = 'notfound';
                    $title = 'Not found';
                    $details = 'Resource Not Found';
                } else if ($e instanceof ValidationException) {
                    $status = 400;
                    $type = 'validation';
                    $title = "Validation";
                    $details = 'Request Failed Validation';
                } else if ($e instanceof HttpException && $e->getStatusCode() === 409) {
                    $status = 409;
                    $type = 'conflict';
                    $title = 'Conflict';
                    $details = $e->getMessage;
                }
            }

            return response()->json([
                'type' => "http://localhost:8080/problemtype/{$type}",
                'title' => $title,
                'status' => $status,
                'details' => $details,
                'errors' => $errors,
            ], $status, ['Content-Type' => 'application/problem+json']);
        });
    })->create();
