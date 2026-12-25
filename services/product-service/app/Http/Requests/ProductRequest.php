<?php

namespace App\Http\Requests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class ProductRequest
{
    public function validated(Request $request, bool $partial = false): array
    {
        $presence = $partial ? 'sometimes|required' : 'required';

        return Validator::make($request->all(), [
            'name' => "$presence|string|max:255",
            'description' => 'nullable|string',
            'cost' => 'sometimes|numeric|decimal:0,2|min:0|max:99999999.99',
            'price' => "$presence|numeric|decimal:0,2|min:0|max:99999999.99",
            'quantity' => [...explode('|', $presence), 'integer', 'min:0', 'max:2147483647',
                function ($field, $value, $fail) {
                    if (is_bool($value)) {
                        $fail('Số lượng phải là số nguyên.');
                    }
                },
            ],
        ])->validate();
    }
}
