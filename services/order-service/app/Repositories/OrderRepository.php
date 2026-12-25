<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class OrderRepository
{
    public function all(): Collection
    {
        return Order::orderByDesc('id')->get();
    }

    public function find(string $id): Order
    {
        return Order::with('items')->findOrFail($id);
    }

    public function create(array $customer): Order
    {
        return Order::create($customer);
    }

    public function lock(string $id): Order
    {
        return Order::lockForUpdate()->findOrFail($id);
    }

    public function items(?int $orderId): Collection
    {
        return OrderItem::when($orderId, fn ($q) => $q->where('order_id', $orderId))
            ->orderBy('id')->get();
    }

    public function findItem(string $id): OrderItem
    {
        return OrderItem::findOrFail($id);
    }

    public function lockItem(Order $order, string $id): OrderItem
    {
        return $order->items()->lockForUpdate()->findOrFail($id);
    }

    public function hasProduct(Order $order, int $id): bool
    {
        return $order->items()->where('product_id', $id)->lockForUpdate()->first() !== null;
    }

    public function lineTotals(Order $order): Collection
    {
        return $order->items()->lockForUpdate()->get(['total_price']);
    }

    private function pending()
    {
        return DB::table('order_items as i')
            ->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.status', 'pending');
    }

    public function reservations(): Collection
    {
        return $this->pending()->groupBy('i.product_id')
            ->selectRaw('i.product_id, SUM(i.quantity) AS reserved')->get();
    }
}
