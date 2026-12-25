<?php

namespace App\Clients;

use Illuminate\Http\Request;
use Pims\Common\Clients\ServiceHttpClient;

final class OrderClient
{
    public function __construct(private ServiceHttpClient $http, private Request $request) {}

    public function find(int $id): array
    {
        return $this->http->request('order', 'GET', "/orders/$id", $this->request->bearerToken());
    }
}
