<?php

namespace App\Clients;

use Pims\Common\Clients\ServiceHttpClient;

final class AuthClient
{
    public function __construct(private ServiceHttpClient $http) {}

    public function login(string $name, string $password): array
    {
        return $this->http->request('auth', 'POST', '/login', null, [
            'userName' => $name, 'password' => base64_encode($password),
        ]);
    }

    public function user(string $token): array
    {
        return $this->http->request('auth', 'GET', '/auth', $token)['user'];
    }
}
