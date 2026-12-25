<?php

namespace App\Services;

use App\Clients\ProductClient;
use App\Repositories\OrderRepository;
use App\Models\Order;
use Illuminate\Support\Collection;
use App\Models\OrderItem;

class OrderService
{
    private const MAX_CENTS = 9999999999; // DECIMAL(10,2)

    public function __construct(
        private ProductClient $products,
        private OrderRepository $repository,
        private StockTransaction $stock,
    ) {
    }

    public function all(): Collection
    {
        return $this->repository->all();
    }

    public function find(string $id): Order
    {
        return $this->repository->find($id);
    }

    public function items(?int $orderId): Collection
    {
        return $this->repository->items($orderId);
    }

    public function findItem(string $id): OrderItem
    {
        return $this->repository->findItem($id);
    }

    public function reservations(): Collection
    {
        return $this->repository->reservations();
    }

    public function create(array $data): Order
    {
        $lines = $data['items'] ?? [];
        $products = [];
        foreach ($lines as $line) {
            $products[$line['product_id']] = $this->products->product($line['product_id']);
        }
        return $this->stock->run(
            fn () => $this->repository->create([
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
            ]),
            function (Order $order) use ($lines, $products) {
                foreach ($lines as $line) {
                    $this->saveItem($order, new OrderItem(), $products[$line['product_id']], $line['quantity'], $line['unit_price'] ?? null);
                }
                $this->recalculate($order);
                return $order->load('items');
            }
        );
    }

    public function changeStatus(string $id, string $status): Order
    {
        return $this->stock->run(fn () => $this->repository->lock($id), function (Order $order) use ($status) {
            if ($order->status === $status) {
                return $order->load('items');
            }
            $this->ensurePending($order);
            if ($status === 'completed') {
                if (!$order->items()->exists()) {
                    abort(409, 'Không thể hoàn tất đơn trống.');
                }
                // Thanh toán và giao hàng đã được xác nhận ở bước mô phỏng.
                $order->completed_at = $order->freshTimestamp();
            }
            $order->status = $status;
            $order->save();
            return $order->load('items');
        });
    }

    public function delete(string $id): void
    {
        $this->stock->run(fn () => $this->repository->lock($id), function (Order $order) {
            if ($order->status === 'completed') {
                abort(409, 'Đơn đã ghi nhận bán hàng cần được giữ để đối soát báo cáo.');
            }
            $order->delete();
        });
    }

    public function addItem(array $data): OrderItem
    {
        return $this->stock->run(fn () => $this->repository->lock($data['order_id']), function (Order $order) use ($data) {
            $this->ensurePending($order);
            $product = $this->products->product($data['product_id']);
            $item = new OrderItem();
            $this->saveItem($order, $item, $product, $data['quantity'], $data['unit_price'] ?? null);
            $this->recalculate($order);
            return $item;
        });
    }

    public function updateItem(string $id, array $data): OrderItem
    {
        $owner = $this->repository->findItem($id);
        return $this->stock->run(fn () => $this->repository->lock($owner->order_id), function (Order $order) use ($id, $data) {
            $this->ensurePending($order);
            $item = $this->repository->lockItem($order, $id);
            $product = $this->products->product($data['product_id'] ?? $item->product_id);
            $this->saveItem($order, $item, $product, $data['quantity'] ?? $item->quantity, $data['unit_price'] ?? null);
            $this->recalculate($order);
            return $item;
        });
    }

    public function deleteItem(string $id): void
    {
        $owner = $this->repository->findItem($id);
        $this->stock->run(fn () => $this->repository->lock($owner->order_id), function (Order $order) use ($id) {
            $this->ensurePending($order);
            $this->repository->lockItem($order, $id)->delete();
            $this->recalculate($order);
        });
    }

    private function ensurePending(Order $order): void
    {
        if ($order->status !== 'pending') {
            abort(409, 'Đơn đã hoàn tất hoặc đã hủy, không thể chỉnh sửa.');
        }
    }

    private function saveItem(Order $order, OrderItem $item, array $product, int $quantity, mixed $quote = null): void
    {
        if ($item->product_id !== $product['id']) {
            if ($this->repository->hasProduct($order, $product['id'])) {
                abort(409, 'Sản phẩm đã có trong đơn. Hãy cập nhật số lượng dòng hiện tại.');
            }
            if ($quote !== null && number_format((float) $quote, 2, '.', '') !== (string) $product['price']) {
                abort(409, 'Giá thuốc đã thay đổi. Hãy tải lại danh mục.');
            }
            $item->unit_cost = $product['cost'];
            // Giữ nguyên tên và đơn giá khi chỉ sửa số lượng.
            $item->product_id = $product['id'];
            $item->product_name = $product['name'];
            $item->unit_price = $product['price'];
        }

        $price = $this->cents($item->unit_price);
        if ($price > intdiv(self::MAX_CENTS, $quantity)) {
            abort(422, 'Thành tiền vượt giới hạn DECIMAL(10,2).');
        }
        $item->quantity = $quantity;
        $item->total_price = $this->decimal($price * $quantity);
        $order->items()->save($item);
    }

    private function recalculate(Order $order): void
    {
        // Đọc có khóa để lấy cả thay đổi vừa commit nếu phải đợi một giao dịch khác.
        $total = 0;
        foreach ($this->repository->lineTotals($order) as $item) {
            $total += $this->cents($item->total_price);
            if ($total > self::MAX_CENTS) {
                abort(422, 'Tổng tiền vượt giới hạn DECIMAL(10,2).');
            }
        }
        $order->total_amount = $this->decimal($total);
        $order->updated_at = $order->freshTimestamp();
        $order->save();
    }

    // Eloquent decimal:2 trả về chuỗi. Tính tiền theo đơn vị 0,01, tránh sai số float.
    private function cents(string $amount): int
    {
        return (int) str_replace('.', '', $amount);
    }

    private function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
