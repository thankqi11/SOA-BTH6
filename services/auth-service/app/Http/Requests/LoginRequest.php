<?php

namespace App\Http\Requests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class LoginRequest
{
    public function credentials(Request $request): array
    {
        $input = Validator::make($request->all(), [
            'userName' => 'required|string|max:255',
            'password' => 'required|string|max:1024',
        ])->validate();

        $password = base64_decode($input['password'], true);
        if ($password === false || $password === '' || base64_encode($password) !== $input['password']) {
            abort(422, 'password must be valid Base64.');
        }
        return [$input['userName'], $password];
    }
}
