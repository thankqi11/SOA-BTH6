<?php

namespace App\Clients;

use Pims\Common\Clients\ServiceHttpClient;

final class ProductClient
{
    public function __construct(private ServiceHttpClient $http) {}

    public function products(string $token): array
    {
        return $this->http->request('product', 'GET', '/products', $token);
    }
}
