<?php

namespace App\Http\Requests;

use Illuminate\Http\Request;

final class OrderRequest extends ApiRequest
{
    public function store(Request $request): array
    {
        return $this->body($request, [
            'customer_name' => ['bail', 'required', 'string', 'max:255',
                "regex:/^\p{L}[\p{L}\p{M}]*(?:[ .’'-]+[\p{L}\p{M}]+)*$/uD"],
            'customer_email' => 'bail|required|string|max:255|email',
            'items' => 'bail|sometimes|required|array|list|max:50',
            'items.*' => 'required|array',
            'items.*.product_id' => [...$this->positiveInt(), 'distinct'],
            'items.*.unit_price' => 'sometimes|numeric|decimal:0,2|min:0|max:99999999.99',
            'items.*.quantity' => $this->positiveInt(),
        ]);
    }

    public function update(Request $request): array
    {
        return $this->body($request, ['status' => 'required|string|in:pending,completed,cancelled']);
    }
}
