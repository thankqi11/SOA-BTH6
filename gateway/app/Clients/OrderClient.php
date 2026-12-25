<?php

namespace App\Clients;

use Pims\Common\Clients\ServiceHttpClient;

final class OrderClient
{
    public function __construct(private ServiceHttpClient $http) {}

    public function orders(string $token): array
    {
        return $this->http->request('order', 'GET', '/orders', $token);
    }

    public function show(string $token, int $id): array
    {
        return $this->http->request('order', 'GET', "/orders/$id", $token);
    }

    public function create(string $token, array $input): array
    {
        return $this->http->request('order', 'POST', '/orders', $token, $input, 20);
    }

    public function changeStatus(string $token, int $id, array $input): array
    {
        return $this->http->request('order', 'PUT', "/orders/$id", $token, $input, 20);
    }

    public function delete(string $token, int $id): void
    {
        $this->http->request('order', 'DELETE', "/orders/$id", $token);
    }

    public function reservations(string $token): array
    {
        return $this->http->request('order', 'GET', '/reservations', $token);
    }

    public function items(string $token, array $filter): array
    {
        $query = $filter ? '?'.http_build_query($filter) : '';
        return $this->http->request('order', 'GET', '/order_items'.$query, $token);
    }

    public function item(string $token, int $id): array
    {
        return $this->http->request('order', 'GET', "/order_items/$id", $token);
    }

    public function addItem(string $token, array $data): array
    {
        return $this->http->request('order', 'POST', '/order_items', $token, $data, 10);
    }

    public function updateItem(string $token, int $id, array $data): array
    {
        return $this->http->request('order', 'PUT', "/order_items/$id", $token, $data, 10);
    }

    public function deleteItem(string $token, int $id): void
    {
        $this->http->request('order', 'DELETE', "/order_items/$id", $token);
    }
}
