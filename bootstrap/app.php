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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\CountUniqueVisitor::class,
        ]);
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\EnableRaffles::class,
        );
        $middleware->redirectUsersTo(fn () => route('home', absolute: false));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'token', 'invite', 'otp', 'phone', 'body']);
        $exceptions->report(function (Throwable $exception) {
            if (!app('request')->is('meu-amigo/chat/*')) {
                return;
            }

            \Illuminate\Support\Facades\Log::warning('Falha ao processar a conversa.', ['type' => $exception::class]);

            return false;
        });
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            if (request()->is('meu-amigo/chat/*')) {
                if ($response->getStatusCode() === 401 && !request()->expectsJson()) {
                    $response = response()->view('amigo-secreto.pwa.chat-unauthorized', [], 401);
                } elseif ($response->getStatusCode() >= 500) {
                    $message = 'Não foi possível acessar o chat. Tente novamente em instantes.';
                    $response = request()->expectsJson() ? response()->json(['message' => $message], 500) : response($message, 500);
                }
                $response->headers->set('Cache-Control', 'private, no-store');
                $response->headers->set('Referrer-Policy', 'no-referrer');
            }

            return $response;
        });
    })->create()->usePublicPath(dirname(__DIR__).'/public_html');
