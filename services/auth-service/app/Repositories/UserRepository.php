<?php

namespace App\Repositories;

use App\Models\User;

final class UserRepository
{
    public function byName(string $name): ?User
    {
        return User::where('UserName', $name)->first();
    }

    public function rememberToken(User $user, string $token): void
    {
        $user->Token = hash('sha256', $token);
        $user->save();
    }
}
