<?php

namespace App\Http\Controllers;

use App\Clients\AuthClient;
use App\Clients\OrderClient;
use App\Clients\ReportClient;
use App\Clients\ProductClient;
use Pims\Common\Exceptions\ServiceApiException;

final class ServiceController extends Controller
{
    public function index(AuthClient $auth, ProductClient $products, OrderClient $orders, ReportClient $reports)
    {
        $checks = [];
        $probes = [
            'AUTH' => ['/auth', $auth->user(...)],
            'PRODUCT' => ['/products', $products->products(...)],
            'ORDER' => ['/reservations', $orders->reservations(...)],
            'REPORT' => ['/reports/orders', $reports->orders(...)],
        ];
        foreach ($probes as $service => [$path, $probe]) {
            $start = hrtime(true);
            try {
                $probe($this->token());
                $status = 200;
            } catch (ServiceApiException $e) {
                if ($service === 'AUTH' && $e->status === 401) {
                    throw $e;
                }
                $status = $e->status;
            }
            $ms = (int) round((hrtime(true) - $start) / 1e6);
            $checks[] = compact('service', 'path', 'status', 'ms');
        }
        return $this->jsonRoute() ? response()->json($checks) : view('services.index', compact('checks'));
    }
}
