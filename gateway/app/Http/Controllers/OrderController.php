<?php

namespace App\Http\Controllers;

use App\Clients\OrderClient;
use App\Services\CatalogService;
use App\Services\CheckoutService;
use App\Clients\ReportClient;
use Pims\Common\Exceptions\ServiceApiException;
use Illuminate\Http\Request;

final class OrderController extends Controller
{
    public function __construct(private OrderClient $orders, private CheckoutService $checkout) {}

    public function index()
    {
        $orders = $this->orders->orders($this->token());
        if ($this->jsonRoute()) {
            return response()->json($orders);
        }
        $counts = array_count_values(array_column($orders, 'status'));
        $counts['all'] = count($orders);
        return view('orders.index', compact('orders', 'counts'));
    }

    public function create(CatalogService $catalog)
    {
        $products = $catalog->available($this->token());
        return view('orders.create', compact('products'));
    }

    public function show(int $id, ReportClient $reports)
    {
        $order = $this->orders->show($this->token(), $id);
        if ($this->jsonRoute()) {
            return response()->json($order);
        }
        $synced = false;
        if ($order['status'] === 'completed') {
            try {
                $synced = $reports->read($this->token(), 'orders', $id)['products_ready'];
            } catch (ServiceApiException $exception) {
                if ($exception->status === 401) {
                    throw $exception;
                }
            }
        }
        return view('orders.show', compact('order', 'synced'));
    }

    public function store(Request $request)
    {
        $data = $request->only(['customer_name', 'customer_email', 'items']);
        $order = $this->checkout->create($this->token(), $data);
        return response()->json($order, 201);
    }

    public function update(Request $request, int $id)
    {
        $order = $this->checkout->update($this->token(), $id, $request->only('status'));
        return response()->json($order);
    }

    public function destroy(int $id)
    {
        $this->orders->delete($this->token(), $id);
        return response()->noContent();
    }
}
