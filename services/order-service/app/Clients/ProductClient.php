<?php

namespace App\Clients;

use Illuminate\Http\Request;
use Pims\Common\Clients\ServiceHttpClient;
use Pims\Common\Exceptions\ServiceApiException;

final class ProductClient
{
    public function __construct(private ServiceHttpClient $http, private Request $request) {}

    public function product(int $id): array
    {
        try {
            $product = $this->http->request('product', 'GET', "/products/$id", $this->request->bearerToken());
        } catch (ServiceApiException $e) {
            if ($e->status === 404) {
                abort(422, "Sản phẩm #$id không tồn tại trong BTH3.");
            }
            throw $e;
        }
        if (($product['id'] ?? null) !== $id
            || !is_string($product['name'] ?? null) || trim($product['name']) === ''
            || mb_strlen($product['name']) > 255
            || !is_int($product['quantity'] ?? null) || $product['quantity'] < 0
            || !is_numeric($product['cost'] ?? null) || $product['cost'] < 0
            || !is_scalar($product['price'] ?? null) || is_bool($product['price'])
            || !preg_match('/^\d{1,8}(\.\d{1,2})?$/D', (string) $product['price'])) {
            abort(502, "Dữ liệu sản phẩm #$id từ BTH3 không hợp lệ.");
        }
        return $product;
    }

    public function adjust(int $orderId, array $changes): void
    {
        $first = $changes[0]['product_id'];
        $this->http->request('product', 'PUT', "/products/$first", $this->request->bearerToken(), [
            'order_id' => $orderId,
            'adjustments' => $changes,
        ], 8, (string) env('STOCK_SERVICE_KEY'));
    }
}
