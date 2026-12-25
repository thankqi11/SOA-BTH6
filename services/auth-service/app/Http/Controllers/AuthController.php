<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\Request;

final class AuthController extends Controller
{
    public function login(Request $request, LoginRequest $input, AuthService $auth)
    {
        [$name, $password] = $input->credentials($request);
        return response()->json($auth->login($name, $password))->header('Cache-Control', 'no-store');
    }

    public function authenticate(Request $request)
    {
        return response()->json(['message' => 'Token is valid.', 'user' => $request->user()]);
    }
}
