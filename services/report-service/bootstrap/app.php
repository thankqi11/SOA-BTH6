<?php

use App\Exceptions\Handler;
use Pims\Common\Http\Middleware\VerifyAuthService;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Laravel\Lumen\Application;
use Laravel\Lumen\Bootstrap\LoadEnvironmentVariables;

require_once __DIR__.'/../vendor/autoload.php';

(new LoadEnvironmentVariables(dirname(__DIR__)))->bootstrap();
$app = new Application(dirname(__DIR__));
// Phiên MySQL của Lumen và các phép tính trong PHP dùng UTC.
date_default_timezone_set('UTC');
$app->withFacades();
$app->withEloquent();
$app->configure('services');
$app->singleton(Illuminate\Contracts\Console\Kernel::class, App\Console\Kernel::class);
$app->middleware([Pims\Common\Http\Middleware\CorrelationId::class]);
$app->singleton(ExceptionHandler::class, Handler::class);
$app->routeMiddleware(['auth.service' => VerifyAuthService::class]);

$app->router->group(['namespace' => 'App\Http\Controllers'], function ($router) {
    require __DIR__.'/../routes/web.php';
});

return $app;
