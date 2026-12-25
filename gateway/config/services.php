<?php

return [
    'pims' => [
        'auth_url' => env('AUTH_SERVICE_URL', 'http://127.0.0.1:8600'),
        'product_url' => env('PRODUCT_SERVICE_URL', 'http://127.0.0.1:8601'),
        'report_url' => env('REPORT_SERVICE_URL', 'http://127.0.0.1:8603'),
        'order_url' => env('ORDER_SERVICE_URL', 'http://127.0.0.1:8602'),
    ],
];
