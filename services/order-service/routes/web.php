<?php

$router->get('/', function () {
    return response()->json([
        'service' => 'BTH6 - Quản lý đơn đặt thuốc',
        'resources' => ['/orders', '/order_items'],
        'authentication' => 'Bearer JWT (BTH2)',
        'docs' => 'https://github.com/thankqi11/SOA-BTH6#readme',
    ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});

$router->get('/health', 'HealthController@show');

$router->group(['middleware' => 'auth.service'], function () use ($router) {
    $router->get('/reservations', 'OrderItemController@reservations');
    $router->get('/orders', 'OrderController@index');
    $router->get('/orders/{id:[1-9][0-9]*}', 'OrderController@show');
    $router->post('/orders', 'OrderController@store');
    $router->put('/orders/{id:[1-9][0-9]*}', 'OrderController@update');
    $router->delete('/orders/{id:[1-9][0-9]*}', 'OrderController@destroy');

    $router->get('/order_items', 'OrderItemController@index');
    $router->get('/order_items/{id:[1-9][0-9]*}', 'OrderItemController@show');
    $router->post('/order_items', 'OrderItemController@store');
    $router->put('/order_items/{id:[1-9][0-9]*}', 'OrderItemController@update');
    $router->delete('/order_items/{id:[1-9][0-9]*}', 'OrderItemController@destroy');
});
