<?php

namespace App\Http\Controllers;

use App\Clients\OrderClient;
use Illuminate\Http\Request;

final class OrderItemController extends Controller
{
    public function __construct(private OrderClient $orders) {}

    public function index(Request $request)
    {
        return response()->json($this->orders->items($this->token(), $request->only('order_id')));
    }

    public function show(int $id)
    {
        return response()->json($this->orders->item($this->token(), $id));
    }

    public function store(Request $request)
    {
        $input = $request->only(['order_id', 'product_id', 'quantity']);
        return response()->json($this->orders->addItem($this->token(), $input), 201);
    }

    public function update(Request $request, int $id)
    {
        $input = $request->only(['product_id', 'quantity']);
        return response()->json($this->orders->updateItem($this->token(), $id, $input));
    }

    public function destroy(int $id)
    {
        $this->orders->deleteItem($this->token(), $id);
        return response()->noContent();
    }
}
