<?php

namespace Pims\Common\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class CorrelationId
{
    public function handle(Request $request, Closure $next)
    {
        $id = $request->header('X-Correlation-ID', '');
        if (!preg_match('/^[a-zA-Z0-9._-]{1,80}$/D', $id)) {
            $id = bin2hex(random_bytes(16));
        }
        $request->headers->set('X-Correlation-ID', $id);
        $response = $next($request);
        $response->headers->set('X-Correlation-ID', $id);
        return $response;
    }
}
