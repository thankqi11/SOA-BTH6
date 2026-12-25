<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

final class HealthController extends Controller
{
    public function show()
    {
        DB::table('orders')->limit(1)->get(['id']);
        DB::table('order_items')->limit(1)->get(['id']);
        return response()->json(['status' => 'ok']);
    }
}
