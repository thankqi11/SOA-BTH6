@extends('layouts.app')
@section('title', 'Kiến trúc SOA')
@section('content')
@php
    $info = [
        'AUTH' => ['Xác thực', 'BTH2', 8600, 'SQLite · auth.sqlite', 'Đăng nhập, cấp JWT và xác minh phiên làm việc.'],
        'PRODUCT' => ['Sản phẩm', 'BTH3', 8601, 'MariaDB · product_service_db', 'Cung cấp tên, giá bán và số lượng tồn của từng thuốc.'],
        'ORDER' => ['Đơn hàng', 'BTH4', 8602, 'MariaDB · order_service_db', 'Tạo đơn, tính tiền và cập nhật số lượng tại kho.'],
        'REPORT' => ['Báo cáo', 'BTH5', 8603, 'MariaDB · report_service_db', 'Tổng hợp doanh thu, giá vốn và số lượng đã bán.'],
    ];
@endphp
<div class="heading">
    <div><h1>Kiến trúc SOA</h1><p class="muted">Kiểm tra kết nối trực tiếp từ gateway tới từng dịch vụ.</p></div>
    <a class="btn" href="{{ route('services.index') }}"><span data-icon="refresh"></span>Làm mới</a>
</div>
<section class="content-card pad topology">
    <div class="gateway"><span data-icon="layers"></span><div><strong>PIMS Gateway · 8086</strong><small>Giao diện web và điều phối HTTP</small></div></div>
    <div class="branches">
        @foreach ($checks as $check)
            @php([$title, $lab, $port, $db, $text] = $info[$check['service']])
            <article>
                <div class="node">
                    <span>{{ $lab }} · {{ $port }}</span>
                    <span class="badge {{ $check['status'] === 200 ? 'completed' : 'cancelled' }}">HTTP {{ $check['status'] }}</span>
                </div>
                <h2>{{ $title }}</h2>
                <p>{{ $text }}</p>
                <code>GET {{ $check['path'] }} · {{ $check['ms'] }} ms</code>
                <div class="db"><span data-icon="server"></span>{{ $db }}</div>
            </article>
        @endforeach
    </div>
</section>
<section class="content-card pad">
    <h2>Luồng mua hàng · BTH6</h2>
    <ol class="flow">
        <li>Gateway lấy danh mục từ <code>GET /products</code> rồi gửi <code>POST /orders</code> và <code>POST /order_items</code>.</li>
        <li>BTH4 gọi <code>GET /auth</code> tại BTH2 để xác thực và <code>GET /products/{id}</code> tại BTH3 để kiểm tra từng thuốc.</li>
        <li>BTH4 gọi <code>PUT /products/{id}</code> để trừ kho khi thêm hàng hoặc hoàn kho khi hủy đơn.</li>
        <li>Sau khi giả lập thanh toán và giao hàng thành công, gateway gọi <code>PUT /orders/{id}</code> với trạng thái completed.</li>
        <li>Gateway gửi <code>POST /reports/orders</code> và <code>POST /reports/products</code>. BTH5 đối chiếu lại đơn đã hoàn tất trước khi ghi doanh số.</li>
    </ol>
</section>
@endsection
