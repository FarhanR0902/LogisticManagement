<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [\App\Http\Middleware\CatatInput::class]);

        // alias middleware ROLE
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

    })

    ->withExceptions(function (Exceptions $exceptions) {
    $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
    if ($e->getStatusCode() !== 419) return null;

    $pesan = ['title' => 'Sesi habis', 'errors' => ['Halaman sudah kedaluwarsa. Refresh, lalu ulangi input.']];

    return $request->expectsJson()
        ? response()->json(['success' => false] + $pesan, 419)
        : back()->withInput($request->except('_token', 'password'))->with('save_error', $pesan);
});
    })
    ->create();