<?php

use App\Console\Commands\CleanupExpiredRecords;
use App\Console\Commands\CreateStaffUser;
use App\Http\Middleware\EnsureStaffRole;
use App\Http\Middleware\EnsureCustomerUsername;
use App\Http\Middleware\ResolveBusinessContext;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([CreateStaffUser::class, CleanupExpiredRecords::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => route('staff.portal.login'));
        $middleware->alias([
            'staff.role' => EnsureStaffRole::class,
            'staff.manager' => EnsureStaffRole::class,
            'staff.editor' => EnsureStaffRole::class,
            'business.context' => ResolveBusinessContext::class,
            'customer.username' => EnsureCustomerUsername::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'برای ادامه ابتدا وارد حساب کاربری شوید.',
                    ],
                ], 401);
            }
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => 'مورد درخواستی پیدا نشد.',
                    ],
                ], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => 'مورد درخواستی پیدا نشد.',
                    ],
                ], 404);
            }
        });
    })->create();
