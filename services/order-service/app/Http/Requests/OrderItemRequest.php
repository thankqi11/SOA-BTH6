<?php

namespace App\Http\Requests;

use Illuminate\Http\Request;

final class OrderItemRequest extends ApiRequest
{
    public function store(Request $request): array
    {
        return $this->body($request, [
            'order_id' => $this->positiveInt(),
            'product_id' => $this->positiveInt(),
            'unit_price' => 'sometimes|numeric|decimal:0,2|min:0|max:99999999.99',
            'quantity' => $this->positiveInt(),
        ]);
    }

    public function update(Request $request): array
    {
        return $this->body($request, [
            'product_id' => $this->positiveInt('required_without:quantity'),
            'quantity' => $this->positiveInt('required_without:product_id'),
            'unit_price' => 'sometimes|numeric|decimal:0,2|min:0|max:99999999.99',
        ]);
    }

    public function orderId(Request $request): ?int
    {
        if (!$request->query->has('order_id')) {
            return null;
        }
        $id = $request->query('order_id');
        if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id) || $id > 2147483647) {
            abort(422, 'order_id không hợp lệ.');
        }
        return (int) $id;
    }
}
