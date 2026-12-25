<?php

namespace App\Repositories;

use App\Models\OrderReport;
use Illuminate\Support\Facades\DB;

final class ReportRepository
{
    public function save(array $summary, array $items, bool $includeProducts): array
    {
        return DB::transaction(function () use ($summary, $items, $includeProducts) {
            $order = OrderReport::firstOrCreate(
                ['order_id' => $summary['order_id']], $summary + ['items' => $items]
            );
            $inserted = $order->wasRecentlyCreated;
            $order = OrderReport::lockForUpdate()->findOrFail($summary['order_id']);
            if ($includeProducts && !$order->products_ready) {
                DB::table('product_sales')->insert($order->items);
                $order->products_ready = true;
                $order->save();
                $inserted = true;
            }
            return [$order, $inserted];
        }, 3);
    }

    private function period($query, array $range)
    {
        return $query->when($range['from'] ?? null, fn ($q, $date) => $q->where('sold_on', '>=', $date))
            ->when($range['to'] ?? null, fn ($q, $date) => $q->where('sold_on', '<=', $date));
    }

    public function orders(array $range)
    {
        return $this->period(OrderReport::query(), $range)
            ->orderByDesc('completed_at')->orderByDesc('order_id')->get()->makeHidden('items');
    }

    public function order(int $id, array $range): OrderReport
    {
        return $this->period(OrderReport::query(), $range)->findOrFail($id);
    }

    private function sales(array $range)
    {
        return $this->period(DB::table('product_sales as s')
            ->join('order_reports as o', 'o.order_id', '=', 's.order_id'), $range);
    }

    public function products(array $range, ?int $id = null)
    {
        // Dùng tên tại lần bán gần nhất trong kỳ nếu sản phẩm đã được đổi tên.
        $sales = $this->sales($range)->when($id, fn ($q) => $q->where('s.product_id', $id))
            ->selectRaw('s.*, FIRST_VALUE(s.product_name) OVER (
                PARTITION BY s.product_id ORDER BY o.completed_at DESC, s.order_id DESC
            ) AS latest_name');
        return DB::query()->fromSub($sales, 's')
            ->selectRaw('s.product_id AS id, s.product_id, MAX(s.latest_name) AS product_name,
                COUNT(*) AS order_count, CAST(SUM(s.total_sold) AS SIGNED) AS total_sold,
                SUM(s.revenue) AS revenue, SUM(s.cost) AS cost, SUM(s.profit) AS profit')
            ->groupBy('s.product_id')->orderByDesc('revenue')->orderBy('s.product_id')->get();
    }

    public function product(int $id, array $range): array
    {
        $product = $this->products($range, $id)->first();
        if (!$product) {
            abort(404);
        }
        $orders = $this->sales($range)->where('s.product_id', $id)
            ->orderByDesc('completed_at')->get(['s.*', 'o.completed_at', 'o.customer_name']);
        return (array) $product + ['orders' => $orders];
    }
}
