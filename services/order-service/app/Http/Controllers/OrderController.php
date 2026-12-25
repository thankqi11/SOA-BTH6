<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Services\OrderService;
use Illuminate\Http\Request;

final class OrderController extends Controller
{
    public function __construct(private OrderService $orders, private OrderRequest $input) {}

    public function index()
    {
        return response()->json($this->orders->all());
    }

    public function show($id)
    {
        return response()->json($this->orders->find($id));
    }

    public function store(Request $request)
    {
        $data = $this->input->store($request);

        return response()->json($this->orders->create($data), 201);
    }

    public function update(Request $request, $id)
    {
        $data = $this->input->update($request);
        return response()->json($this->orders->changeStatus($id, $data['status']));
    }

    public function destroy($id)
    {
        $this->orders->delete($id);
        return response('', 204);
    }
}
