<?php

return [
    'driver' => env('SESSION_DRIVER', 'file'),
    'lifetime' => 60,
    'files' => storage_path('framework/sessions'),
    'cookie' => 'pims_bth6',
    'path' => '/',
    'http_only' => true,
    'same_site' => 'strict',
    'secure' => env('SESSION_SECURE_COOKIE', false),
];
