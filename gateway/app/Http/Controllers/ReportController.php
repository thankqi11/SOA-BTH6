<?php

namespace App\Http\Controllers;

use App\Clients\ReportClient;
use Illuminate\Http\Request;

final class ReportController extends Controller
{
    public function __construct(private ReportClient $reports) {}

    public function index(Request $request)
    {
        $range = $this->range($request);
        $orders = $this->reports->orders($this->token(), $range);
        $products = $this->reports->read($this->token(), 'products', null, $range);
        $summary = [
            'count' => count($orders),
            'sold' => array_sum(array_column($orders, 'total_sold')),
            'pending' => count(array_filter($orders, fn ($row) => !$row['products_ready'])),
        ];
        foreach (['revenue', 'cost', 'profit'] as $field) {
            $summary[$field] = collect($orders)->sum(fn ($r) => (int) str_replace('.', '', $r[$field])) / 100;
        }
        return view('reports.index', compact('range', 'orders', 'products', 'summary'));
    }

    public function show(Request $request, string $type, int $id)
    {
        $range = $this->range($request);
        $report = $this->reports->read($this->token(), $type, $id, $range);
        return view('reports.show', compact('range', 'type', 'report'));
    }

    public function export(Request $request, string $type)
    {
        $rows = $this->reports->read($this->token(), $type, null, $this->range($request));
        return response()->streamDownload(function () use ($rows, $type) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $byOrder = $type === 'orders';
            fputcsv($out, ['Mã', $byOrder ? 'Khách hàng' : 'Sản phẩm', $byOrder ? 'Ngày bán' : 'Số đơn',
                'Số lượng', 'Doanh thu', 'Giá vốn', 'Lãi gộp'], ',', '"', '');
            foreach ($rows as $row) {
                $label = $byOrder ? $row['customer_name'] : $row['product_name'];
                if (preg_match('/^\s*[=+@-]/u', $label)) {
                    $label = "'".$label;
                }
                fputcsv($out, [$row['id'], $label, $byOrder ? $row['sold_on'] : $row['order_count'],
                    $row['total_sold'], $row['revenue'], $row['cost'], $row['profit']], ',', '"', '');
            }
            fclose($out);
        }, "pims-$type.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ], ['date_format' => 'Ngày không hợp lệ.']);
        if (($data['from'] ?? '') > ($data['to'] ?? '9999-12-31')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.']);
        }
        return array_filter($data);
    }
}
