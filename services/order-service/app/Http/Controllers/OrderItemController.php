<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderItemRequest;
use App\Services\OrderService;
use Illuminate\Http\Request;

final class OrderItemController extends Controller
{
    public function __construct(private OrderService $orders, private OrderItemRequest $input) {}

    public function reservations()
    {
        return response()->json($this->orders->reservations());
    }

    public function index(Request $request)
    {
        return response()->json($this->orders->items($this->input->orderId($request)));
    }

    public function show($id)
    {
        return response()->json($this->orders->findItem($id));
    }

    public function store(Request $request)
    {
        $data = $this->input->store($request);
        return response()->json($this->orders->addItem($data), 201);
    }

    public function update(Request $request, $id)
    {
        $data = $this->input->update($request);
        return response()->json($this->orders->updateItem($id, $data));
    }

    public function destroy($id)
    {
        $this->orders->deleteItem($id);
        return response('', 204);
    }
}
