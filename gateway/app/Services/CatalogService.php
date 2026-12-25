<?php

namespace App\Services;

use App\Clients\OrderClient;
use App\Clients\ProductClient;

final class CatalogService
{
    public function __construct(private ProductClient $products, private OrderClient $orders) {}

    public function available(string $token): array
    {
        $products = $this->products->products($token);
        $reserved = array_column($this->orders->reservations($token), 'reserved', 'product_id');
        $rows = [];
        foreach ($products as $product) {
            $quantity = (int) ($reserved[$product['id']] ?? 0);
            $rows[] = [
                'id' => $product['id'], 'name' => $product['name'],
                'price' => $product['price'], 'unit' => $product['description'] ?? '',
                'quantity' => $product['quantity'] + $quantity, 'reserved' => $quantity,
                'available' => $product['quantity'],
            ];
        }
        return $rows;
    }
}
