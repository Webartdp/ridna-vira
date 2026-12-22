<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\RenderContentPage;
use App\Http\Middleware\SearchMetadata;
use App\Services\AdminTelegramWebhook;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SearchMetadata::class);
        $middleware->validateCsrfTokens(except: ['oplata/wayforpay', 'oplata/povernennia/*', ltrim(AdminTelegramWebhook::PATH, '/')]);
        $middleware->web(append: [EnsureActiveAccount::class, RenderContentPage::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('account.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'koshyk/nova-poshta/*')
                || $request->routeIs('contact.submit')
                || ($request->routeIs('shop.cart.update') && $request->expectsJson()),
        );
    })->create();
