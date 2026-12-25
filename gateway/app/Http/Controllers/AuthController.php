<?php

namespace App\Http\Controllers;

use App\Clients\AuthClient;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceApiException;

final class AuthController extends Controller
{
    public function __construct(private AuthClient $auth) {}

    public function create()
    {
        return session('pims_expires_at', 0) > time() ? redirect()->route('dashboard') : view('auth.login');
    }

    public function store(Request $request)
    {
        $input = $request->validate([
            'userName' => 'required|string|max:255',
            'password' => 'required|string|max:255',
        ], ['required' => 'Vui lòng nhập tài khoản và mật khẩu.']);

        try {
            $result = $this->auth->login($input['userName'], $input['password']);
        } catch (ServiceApiException $e) {
            $message = $e->status === 401 ? 'Tên đăng nhập hoặc mật khẩu chưa đúng.' : $e->getMessage();
            if ($this->jsonRoute()) {
                return response()->json(['message' => $message], $e->status);
            }
            return back()->withInput($request->only('userName'))->with('error', $message);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'pims_token' => $result['access_token'],
            'pims_user' => $result['user'],
            'pims_expires_at' => time() + (int) $result['expires_in'] - 5,
        ]);

        return $this->jsonRoute()
            ? response()->json(['name' => $result['user']['UserName']])
            : redirect()->intended(route('dashboard'));
    }

    public function session()
    {
        return response()->json(['name' => $this->auth->user($this->token())['UserName']]);
    }

    public function destroy(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return $this->jsonRoute() ? response()->noContent() : redirect()->route('login');
    }
}
