<?php

namespace App\Services;

use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Support\Collection;

final class ProductService
{
    public function __construct(private ProductRepository $products) {}

    public function all(): Collection
    {
        return $this->products->all();
    }

    public function find(string $id): Product
    {
        return $this->products->find($id);
    }

    public function create(array $data): Product
    {
        return $this->products->create($this->normalize($data));
    }

    public function update(string $id, array $data): Product
    {
        return $this->products->update($this->find($id), $this->normalize($data));
    }

    public function delete(string $id): void
    {
        if (\Illuminate\Support\Facades\DB::table('stock_allocations')->where('product_id', $id)->exists()) {
            abort(409, 'Sản phẩm đã có giao dịch bán hàng.');
        }
        $this->products->delete($this->find($id));
    }

    private function normalize(array $data): array
    {
        if (isset($data['name'])) {
            $data['name'] = trim($data['name']);
        }
        if (isset($data['quantity'])) {
            $data['quantity'] = (int) $data['quantity'];
        }
        return $data;
    }
}
