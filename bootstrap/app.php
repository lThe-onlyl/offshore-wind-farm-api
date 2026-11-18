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
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        apiPrefix: '',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn() => null);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->isJson() || $request->wantsJson() || true) {
                $status = 500;
                $type = 'internalserver';
                $title = 'Internal Server Error';
                $detail = $e->getMessage();
                $errors = null;

                if ($e instanceof AuthenticationException) {
                    $status = 401;
                    $type = 'unauthorized';
                    $title = 'Unauthorized';
                    $detail = 'Authorization required';
                } elseif ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
                    $status = 403;
                    $type = 'forbidden';
                    $title = 'Forbidden';
                    $detail = 'Insufficient Privileges';
                } elseif ($e instanceof NotFoundHttpException) {
                    $status = 404;
                    $type = 'notfound';
                    $title = 'Not found';
                    $detail = 'Resource Not Found';
                } elseif ($e instanceof ValidationException) {
                    $status = 400;
                    $type = 'validation';
                    $title = 'Validation';
                    $detail = 'Request Failed Validation';
                    $errors = $e->errors();
                } elseif ($e instanceof HttpException && $e->getStatusCode() === 409) {
                    $status = 409;
                    $type = 'conflict';
                    $title = 'Conflict';
                    $detail = $e->getMessage();
                }

                return response()->json([
                    'type' => "http://localhost:8080/problemtype/{$type}",
                    'title' => $title,
                    'status' => $status,
                    'detail' => $detail,
                    'errors' => $errors,
                ], $status, ['Content-Type' => 'application/problem+json']);
            }
        });
    })->create();
