<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {

        /*
        |--------------------------------------------------------------------------
        | Railway / Reverse Proxy vertrouwen
        |--------------------------------------------------------------------------
        |
        | Railway plaatst de Laravel-app achter een reverse proxy.
        |
        | Zonder deze instelling kan Laravel bij:
        |
        |     $request->ip()
        |
        | bijvoorbeeld het interne IP-adres van Railway zien in plaats
        | van het publieke IP-adres van de bezoeker.
        |
        | Door de Railway proxy te vertrouwen kan Laravel gebruikmaken van
        | forwarding headers zoals:
        |
        | - X-Forwarded-For
        | - X-Forwarded-Proto
        | - X-Forwarded-Host
        | - X-Forwarded-Port
        |
        | Dit is belangrijk voor onze login-security module.
        |
        */

        $middleware->trustProxies(
            at: '*'
        );

        // Telegram Mini App requests are authenticated with Telegram's signed initData
        // (HMAC-SHA256), a short auth_date window, and a one-time handoff token.
        // Exempt only this endpoint from session CSRF so Telegram's embedded webview
        // is not blocked by third-party/session-cookie restrictions.
        $middleware->validateCsrfTokens(except: [
            'auth/telegram/mini-app/auth',
        ]);

        // The web session is available to this middleware after StartSession.
        // Apply visitor language preference to public and authenticated pages.
        $middleware->web(append: [\App\Http\Middleware\SetSiteLocale::class]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {

        // Capture Telegram endpoint failures raised before controller execution.
        // Never log request bodies, query strings, cookies, tokens, or user data.
        $exceptions->report(static function (\\Throwable $exception): void {
            $request = request();

            if ($request->is('auth/telegram/mini-app/auth')) {
                Log::error('Telegram Mini App framework or middleware failure.', [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                    'http_status' => method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : null,
                    'method' => $request->method(),
                    'path' => $request->path(),
                    'content_type' => $request->header('Content-Type'),
                    'origin_present' => $request->headers->has('Origin'),
                    'csrf_header_present' => $request->headers->has('X-CSRF-TOKEN'),
                    'route_name' => optional($request->route())->getName(),
                ]);
            }
        });

        /*
        |--------------------------------------------------------------------------
        | JSON responses voor API requests
        |--------------------------------------------------------------------------
        |
        | Bestaande Mashal-configuratie behouden.
        |
        */

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool =>
                $request->is('api/*') ||
                $request->expectsJson(),
        );

        // A contact form submitted from an expired or replaced session
        // should offer a fresh, CSRF-protected form instead of Laravel's
        // generic 419 page. The token check remains fully enabled.
        $exceptions->render(
            static function (HttpExceptionInterface $exception, Request $request) {
                if (
                    $exception->getStatusCode() === 419
                    && $request->isMethod('POST')
                    && $request->is('contact')
                    && ! $request->expectsJson()
                ) {
                    return redirect()->route(
                        'contact',
                        ['session_expired' => '1'],
                        303
                    );
                }

                return null;
            }
        );
    })

    ->create();