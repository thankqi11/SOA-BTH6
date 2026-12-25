<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class PimsAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        $session = $request->session();
        if (!$session->has(['pims_token', 'pims_user']) || $session->get('pims_expires_at', 0) <= time()) {
            $session->forget(['pims_token', 'pims_user', 'pims_expires_at']);
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Vui lòng đăng nhập.'], 401);
            }
            return redirect()->guest(route('login'));
        }

        view()->share('currentUser', $session->get('pims_user'));
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        return $response;
    }
}
