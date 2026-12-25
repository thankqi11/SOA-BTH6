<?php

namespace App\Http\Requests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

abstract class ApiRequest
{
    protected function body(Request $request, array $rules): array
    {
        if (!$request->isJson()) {
            abort(415, 'Hãy gửi Content-Type: application/json.');
        }
        $body = $request->json()->all();
        if (!$body || array_is_list($body)) {
            abort(422, 'Cần gửi một đối tượng JSON có dữ liệu.');
        }
        foreach (['customer_name', 'customer_email'] as $field) {
            if (is_string($body[$field] ?? null)) {
                $body[$field] = trim($body[$field]);
            }
        }

        return Validator::make($body, $rules, [
            'required' => ':attribute là trường bắt buộc.',
            'required_without' => 'Cần có product_id hoặc quantity.',
            'email' => 'Email khách hàng không hợp lệ.',
            'string' => ':attribute phải là chuỗi.',
            'max.string' => ':attribute không quá :max ký tự.',
            'regex' => 'Họ tên khách hàng không hợp lệ.',
            'in' => 'Trạng thái phải là pending, completed hoặc cancelled.',
            'array' => ':attribute phải là mảng.',
            'list' => ':attribute phải là danh sách.',
            'distinct' => 'Mỗi sản phẩm chỉ được xuất hiện một lần trong đơn.',
        ])->validate();
    }

    protected function positiveInt(string $presence = 'required'): array
    {
        return ['bail', $presence, function ($attribute, $value, $fail) {
            if (!is_int($value) || $value <= 0 || $value > 2147483647) {
                $fail("$attribute phải là số nguyên từ 1 đến 2147483647.");
            }
        }];
    }
}
