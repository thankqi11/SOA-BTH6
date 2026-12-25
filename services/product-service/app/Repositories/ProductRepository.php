<?php

namespace App\Repositories;

use App\Models\Product;
use Illuminate\Support\Collection;

final class ProductRepository
{
    public function all(): Collection
    {
        return Product::orderBy('id')->get();
    }

    public function find(string $id): Product
    {
        return Product::findOrFail($id);
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);
        return $product;
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }
}
