<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

final class StockService
{
    // Lượng phân bổ là số tuyệt đối cho từng cặp đơn – sản phẩm, không phải số cần trừ thêm.
    public function apply(int $order, array $changes): void
    {
        DB::transaction(function () use ($order, $changes) {
            $ids = array_column($changes, 'product_id');
            $products = Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($products->count() !== count($ids)) {
                abort(422, 'Có sản phẩm không tồn tại.');
            }

            foreach ($changes as $row) {
                $product = $products[$row['product_id']];
                $key = ['order_id' => $order, 'product_id' => $product->id];
                $allocation = DB::table('stock_allocations')->where($key)->lockForUpdate()->first();
                $current = (int) ($allocation->quantity ?? 0);
                $target = (int) $row['after'];
                if ($current === $target) {
                    continue;
                }
                if ($current !== (int) $row['before']) {
                    abort(409, 'Lượng đã phân bổ thay đổi. Hãy tải lại đơn.');
                }
                $remaining = $product->quantity - ($target - $current);
                if ($remaining < 0) {
                    abort(409, "$product->name chỉ còn ".($product->quantity + $current).' sản phẩm có thể đặt.');
                }
                if ($remaining > 2147483647) {
                    abort(409, 'Số lượng hoàn lại vượt giới hạn kho.');
                }
                $product->quantity = $remaining;
                $product->save();
                if ($target === 0) {
                    DB::table('stock_allocations')->where($key)->delete();
                } else {
                    DB::table('stock_allocations')->updateOrInsert($key, ['quantity' => $target]);
                }
            }
        }, 3);
    }
}
