<?php

namespace Pims\Common\Clients;

use Pims\Common\Exceptions\ServiceApiException;

final class AuthClient
{
    public function __construct(private ServiceHttpClient $http) {}

    public function authenticate(string $token): array
    {
        $data = $this->http->request('auth', 'GET', '/auth', $token);
        if (!isset($data['user']['IdUser'])) {
            throw new ServiceApiException(502, 'BTH2 không trả về tài khoản hợp lệ.');
        }
        return $data['user'];
    }
}
