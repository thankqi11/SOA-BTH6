<?php

use App\Http\Middleware\PimsAuthenticated;
use App\Http\Middleware\PimsJson;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceApiException;
use Pims\Common\Http\Middleware\CorrelationId;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(CorrelationId::class);
        $middleware->web(replace: [ValidateCsrfToken::class => VerifyCsrfToken::class]);
        $middleware->alias(['pims.auth' => PimsAuthenticated::class, 'pims.json' => PimsJson::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReport([ServiceApiException::class]);
        $exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());
        $exceptions->render(function (ServiceApiException $e, Request $request) {
            if ($e->status === 401) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            if ($request->is('api/*')) {
                return response()->json($e->payload(), $e->status);
            }
            if ($e->status === 401) {
                return redirect()->route('login')->with('error', 'Phiên đã hết hạn. Hãy đăng nhập lại.');
            }
            if (!$request->isMethod('GET')) {
                return back()->withInput($request->except('password'))->with('error', $e->getMessage());
            }
            return response()->view('errors.service', ['message' => $e->getMessage()], $e->status);
        });
    })->create();
