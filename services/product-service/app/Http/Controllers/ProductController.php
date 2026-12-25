<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Services\ProductService;
use App\Services\StockService;
use Illuminate\Http\Request;

final class ProductController extends Controller
{
    public function __construct(private ProductService $products, private ProductRequest $input) {}

    public function index()
    {
        return response()->json($this->products->all());
    }

    public function show($id)
    {
        return response()->json($this->products->find($id));
    }

    public function store(Request $request)
    {
        return response()->json($this->products->create($this->input->validated($request)), 201);
    }

    public function update(Request $request, $id, StockService $stock)
    {
        if ($request->has('adjustments')) {
            $key = (string) env('STOCK_SERVICE_KEY');
            if ($key === '' || !hash_equals($key, (string) $request->header('X-Pims-Stock-Key'))) {
                abort(403, 'Chỉ dịch vụ đơn hàng được ghi nhận phân bổ tồn kho.');
            }
            $data = $this->validate($request, [
                'order_id' => 'required|integer|min:1',
                'adjustments' => 'required|array|list',
                'adjustments.*.product_id' => 'required|integer|min:1|distinct',
                'adjustments.*.before' => 'required|integer|min:0|max:2147483647',
                'adjustments.*.after' => 'required|integer|min:0|max:2147483647',
            ]);
            if ((int) $id !== (int) $data['adjustments'][0]['product_id']) {
                abort(422, 'Sai mã sản phẩm.');
            }
            $stock->apply($data['order_id'], $data['adjustments']);
            return response()->json(['order_id' => $data['order_id'], 'updated' => true]);
        }
        $data = $this->input->validated($request, true);
        return response()->json($this->products->update($id, $data));
    }

    public function destroy($id)
    {
        $this->products->delete($id);
        return response()->json(['message' => 'Product deleted successfully']);
    }
}
