<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

final class HealthController extends Controller
{
    public function show()
    {
        DB::table('order_reports')->limit(1)->get(['order_id']);
        DB::table('product_sales')->limit(1)->get(['product_id']);
        return response()->json(['status' => 'ok']);
    }
}
