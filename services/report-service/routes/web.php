<?php

$router->get('/', fn () => response()->json(['service' => 'BTH6', 'resources' => ['/reports/orders', '/reports/products']]));
$router->get('/health', 'HealthController@show');
$router->group(['middleware' => 'auth.service', 'prefix' => 'reports'], function () use ($router) {
    $router->post('/orders', 'ReportController@storeOrder');
    $router->post('/products', 'ReportController@storeProducts');
    $router->get('/orders', 'ReportController@orders');
    $router->get('/orders/{id:[1-9][0-9]*}', 'ReportController@order');
    $router->get('/products', 'ReportController@products');
    $router->get('/products/{id:[1-9][0-9]*}', 'ReportController@product');
});
