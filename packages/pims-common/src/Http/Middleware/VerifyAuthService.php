<?php

namespace Pims\Common\Http\Middleware;

use Pims\Common\Clients\AuthClient;
use Closure;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceApiException;

final class VerifyAuthService
{
    public function __construct(private AuthClient $auth) {}

    public function handle(Request $request, Closure $next)
    {
        try {
            if (!preg_match('/^Bearer [^\s,]+$/iD', $request->header('Authorization', ''))) {
                throw new ServiceApiException(401, 'Cần có Bearer token của BTH2.');
            }
            $user = $this->auth->authenticate($request->bearerToken());
        } catch (ServiceApiException $e) {
            $headers = $e->status === 401 ? ['WWW-Authenticate' => 'Bearer'] : [];
            return response()->json($e->payload(), $e->status, $headers);
        }
        $request->setUserResolver(fn () => $user);
        return $next($request);
    }
}
