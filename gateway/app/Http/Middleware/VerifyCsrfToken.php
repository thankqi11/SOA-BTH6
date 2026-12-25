<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

final class VerifyCsrfToken extends ValidateCsrfToken
{
    // Biểu mẫu Blade có @csrf. Các tuyến JSON dùng PimsJson kiểm tra nguồn và header riêng.
    protected $except = ['api/*'];
    protected $addHttpCookie = false;
}
