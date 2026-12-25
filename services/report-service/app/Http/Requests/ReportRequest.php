<?php

namespace App\Http\Requests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class ReportRequest
{
    public function sale(Request $request): array
    {
        if (!$request->isJson()) {
            abort(415, 'Hãy gửi nội dung JSON.');
        }
        return Validator::make($request->json()->all(), [
            'order_id' => 'required|integer|min:1|max:2147483647',
            'items' => 'sometimes|required|list|min:1',
            'items.*.product_id' => 'required|integer|min:1|distinct',
            'items.*.total_sold' => 'required|integer|min:1|max:2147483647',
            'items.*.revenue' => 'required|numeric|decimal:0,2|min:0|max:99999999.99',
            'items.*.cost' => 'required|numeric|decimal:0,2|min:0|max:99999999.99',
        ])->validate();
    }

    public function range(Request $request): array
    {
        $range = Validator::make($request->query(), [
            'from' => 'sometimes|date_format:Y-m-d',
            'to' => 'sometimes|date_format:Y-m-d',
        ])->validate();
        if (($range['from'] ?? '') > ($range['to'] ?? '9999-12-31')) {
            abort(422, 'Ngày bắt đầu không được sau ngày kết thúc.');
        }
        return $range;
    }
}
