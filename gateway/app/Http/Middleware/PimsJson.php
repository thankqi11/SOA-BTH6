<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class PimsJson
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->header('X-PIMS') !== '1'
            || $request->header('Sec-Fetch-Site', 'same-origin') !== 'same-origin'
            || ($request->hasHeader('Origin') && $request->header('Origin') !== $request->getSchemeAndHttpHost())) {
            abort(403, 'Yêu cầu không hợp lệ.');
        }
        if (in_array($request->method(), ['POST', 'PUT'], true) && !$request->is('api/logout')) {
            abort_unless($request->isJson(), 415, 'Yêu cầu cần có nội dung JSON.');
            abort_if(array_is_list($request->json()->all()), 422, 'Dữ liệu không hợp lệ.');
        }
        return $next($request);
    }
}
