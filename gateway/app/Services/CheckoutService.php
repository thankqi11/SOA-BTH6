<?php

namespace App\Services;

use App\Clients\OrderClient;
use App\Clients\ReportClient;
use Pims\Common\Exceptions\ServiceApiException;
use Throwable;

final class CheckoutService
{
    public function __construct(private OrderClient $orders, private ReportClient $reports) {}

    public function create(string $token, array $input): array
    {
        $items = $input['items'] ?? [];
        if (!is_array($items) || !array_is_list($items) || count($items) < 1 || count($items) > 50) {
            throw new ServiceApiException(422, 'Đơn phải có từ 1 đến 50 dòng sản phẩm.');
        }
        $order = $this->orders->create($token, [
            'customer_name' => $input['customer_name'] ?? null,
            'customer_email' => $input['customer_email'] ?? null,
        ]);
        try {
            foreach ($items as $line) {
                if (!is_array($line)) {
                    throw new ServiceApiException(422, 'Dòng thuốc không hợp lệ.');
                }
                // Thêm dòng tại BTH4 sẽ đồng bộ PUT /products/{id} với BTH3.
                $this->orders->addItem($token, ['order_id' => $order['id']] + $line);
            }
        } catch (Throwable $error) {
            // Gỡ cả đơn đang tạo và hoàn lại những dòng đã trừ thành công.
            try {
                $this->orders->delete($token, $order['id']);
            } catch (Throwable $failure) {
                report($failure);
                throw new ServiceApiException(503, "Kiểm tra đơn #{$order['id']} trước khi đặt lại. Chưa xác nhận được hoàn kho.");
            }
            throw $error;
        }
        return $this->orders->show($token, $order['id']);
    }

    public function update(string $token, int $id, array $data): array
    {
        $order = $this->orders->changeStatus($token, $id, $data);
        if ($order['status'] === 'completed') {
            try {
                $this->reports->publish($token, $order);
                $order['report_status'] = 'synced';
            } catch (ServiceApiException $exception) {
                // Đã bán hàng. Gửi lại cùng trạng thái để đồng bộ báo cáo, không đặt lại đơn.
                $order['report_status'] = 'retry';
            }
        }
        return $order;
    }
}
