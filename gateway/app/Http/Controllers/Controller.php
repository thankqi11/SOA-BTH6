<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    protected function token(): string
    {
        return session('pims_token');
    }

    protected function jsonRoute(): bool
    {
        return request()->is('api/*');
    }
}
