<?php

namespace App\Services;

use App\Clients\ProductClient;
use App\Models\Order;
use Closure;
use Illuminate\Support\Facades\DB;
use Pims\Common\Exceptions\ServiceApiException;
use Throwable;

final class StockTransaction
{
    public function __construct(private ProductClient $products) {}

    public function run(Closure $load, Closure $change): mixed
    {
        $reverse = [];
        $id = null;
        try {
            return DB::transaction(function () use ($load, $change, &$reverse, &$id) {
                $order = $load();
                $id = $order->id;
                $before = $this->quantities($order);
                $result = $change($order);
                $after = $this->quantities($order);
                $changes = [];
                foreach (array_keys($before + $after) as $productId) {
                    $old = $before[$productId] ?? 0;
                    $new = $after[$productId] ?? 0;
                    if ($new !== $old) {
                        $changes[] = ['product_id' => $productId, 'before' => $old, 'after' => $new];
                        $reverse[] = ['product_id' => $productId, 'before' => $new, 'after' => $old];
                    }
                }
                if ($changes) {
                    $this->products->adjust($id, $changes);
                }
                return $result;
            });
        } catch (Throwable $failure) {
            // BTH3 từ chối 4xx trước khi commit. Nếu mất phản hồi hoặc commit cục bộ lỗi,
            // yêu cầu trả về số lượng trước đó với cùng khóa đơn và sản phẩm.
            if ($reverse && !($failure instanceof ServiceApiException && $failure->status < 500)) {
                try {
                    $this->products->adjust($id, $reverse);
                } catch (Throwable $recovery) {
                    error_log("Cần đối soát phân bổ kho đơn #$id: ".$recovery->getMessage());
                }
            }
            throw $failure;
        }
    }

    private function quantities(Order $order): array
    {
        if (!$order->exists || $order->status === 'cancelled') {
            return [];
        }
        return $order->items()->lockForUpdate()->pluck('quantity', 'product_id')->all();
    }
}
