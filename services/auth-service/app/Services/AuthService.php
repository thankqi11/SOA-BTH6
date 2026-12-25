<?php

namespace App\Services;

use App\Repositories\UserRepository;

final class AuthService
{
    public function __construct(private UserRepository $users, private JwtService $jwt) {}

    public function login(string $name, string $password): array
    {
        $user = $this->users->byName($name);
        if (!$user || !password_verify($password, $user->Password)) {
            abort(401, 'Invalid username or password.');
        }
        $token = $this->jwt->issue($user);
        $this->users->rememberToken($user, $token);

        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.ttl'),
            'user' => $user,
        ];
    }
}
