<?php

namespace App\Clients;

use Pims\Common\Clients\ServiceHttpClient;

final class ReportClient
{
    public function __construct(private ServiceHttpClient $http) {}

    public function publish(string $token, array $order): void
    {
        $body = [
            'order_id' => $order['id'],
            'items' => array_map(fn ($line) => [
                'product_id' => $line['product_id'],
                'total_sold' => $line['quantity'],
                'revenue' => $line['unit_price'],
                'cost' => $line['unit_cost'],
            ], $order['items']),
        ];
        foreach (['orders', 'products'] as $type) {
            $this->http->request('report', 'POST', "/reports/$type", $token, $body, 12);
        }
    }

    public function orders(string $token, array $range = []): array
    {
        return $this->read($token, 'orders', null, $range);
    }

    public function read(string $token, string $type, ?int $id = null, array $range = []): array
    {
        $path = '/reports/'.$type.($id === null ? '' : '/'.$id);
        if ($range) {
            $path .= '?'.http_build_query($range);
        }
        return $this->http->request('report', 'GET', $path, $token);
    }
}
