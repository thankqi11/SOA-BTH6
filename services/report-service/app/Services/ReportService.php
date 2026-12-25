<?php

namespace App\Services;

use App\Clients\OrderClient;
use App\Repositories\ReportRepository;
use Brick\Math\BigDecimal;
use DateTimeImmutable;
use DateTimeZone;

final class ReportService
{
    public function __construct(private OrderClient $orders, private ReportRepository $reports) {}

    // Mỗi đơn có một bản chụp giá bán và giá vốn. Không lấy giá hiện tại từ danh mục.
    public function record(array $input, bool $withProducts): array
    {
        $order = $this->orders->find($input['order_id']);
        if ($order['status'] !== 'completed' || empty($order['completed_at']) || !$order['items']) {
            abort(409, 'Chỉ lập báo cáo cho đơn đã thanh toán và giao hàng.');
        }
        $provided = isset($input['items']) ? array_column($input['items'], null, 'product_id') : null;
        if ($provided !== null && count($provided) !== count($order['items'])) {
            abort(422, 'Danh sách sản phẩm không khớp đơn hàng.');
        }

        $lines = [];
        $sold = 0;
        $revenue = $cost = BigDecimal::of('0.00');
        foreach ($order['items'] as $item) {
            $id = $item['product_id'];
            $qty = $item['quantity'];
            $price = BigDecimal::of($item['unit_price']);
            $base = BigDecimal::of($item['unit_cost']);
            $row = $provided[$id] ?? null;
            if ($provided !== null && (!$row || (int) $row['total_sold'] !== $qty
                || !$price->isEqualTo((string) $row['revenue']) || !$base->isEqualTo((string) $row['cost']))) {
                abort(422, "Số lượng hoặc đơn giá của sản phẩm #$id không khớp đơn hàng.");
            }
            $lineRevenue = $price->multipliedBy($qty);
            $lineCost = $base->multipliedBy($qty);
            $lines[] = [
                'order_id' => $order['id'], 'product_id' => $id, 'product_name' => $item['product_name'],
                'total_sold' => $qty, 'unit_price' => (string) $price, 'unit_cost' => (string) $base,
                'revenue' => (string) $lineRevenue, 'cost' => (string) $lineCost,
                'profit' => (string) $lineRevenue->minus($lineCost),
            ];
            $sold += $qty;
            $revenue = $revenue->plus($lineRevenue);
            $cost = $cost->plus($lineCost);
        }
        $date = (new DateTimeImmutable($order['completed_at']))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
        $summary = [
            'order_id' => $order['id'], 'customer_name' => $order['customer_name'],
            'completed_at' => $date->format(DATE_ATOM), 'sold_on' => $date->format('Y-m-d'),
            'total_sold' => $sold, 'revenue' => (string) $revenue, 'cost' => (string) $cost,
            'profit' => (string) $revenue->minus($cost),
        ];
        return $this->reports->save($summary, $lines, $withProducts);
    }
}
