@extends('layouts.app')
@section('title', 'Đơn hàng')
@section('content')
<div class="heading">
    <div><h1>Đơn hàng</h1><p class="muted">Theo dõi và xử lý đơn đặt thuốc tại nhà thuốc.</p></div>
    <a class="btn primary" href="{{ route('orders.create') }}"><span data-icon="plus"></span>Tạo đơn hàng</a>
</div>
<div class="stats">
    @foreach(['all' => ['Tất cả đơn', 'orders'], 'pending' => ['Chờ xử lý', 'clock'], 'completed' => ['Hoàn tất', 'done'], 'cancelled' => ['Đã hủy', 'cancel']] as $key => [$label, $icon])
        <button class="stat {{ $key }}" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">
            <span class="symbol" data-icon="{{ $icon }}"></span>
            <span>{{ $label }}<strong>{{ $counts[$key] ?? 0 }}</strong></span>
        </button>
    @endforeach
</div>
<section class="content-card" id="order-list">
    <div class="toolbar">
        <div class="search"><span data-icon="search"></span><input type="search" id="search" aria-label="Tìm đơn" placeholder="Tìm mã đơn, tên hoặc email khách hàng"></div>
        <a class="btn" href="{{ route('orders.index') }}"><span data-icon="refresh"></span>Làm mới</a>
    </div>
    <div class="scroll">
        <table>
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày tạo</th><th class="right">Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr data-status="{{ $order['status'] }}">
                        <td><a class="link" href="{{ route('orders.show', $order['id']) }}">{{ sprintf('ĐH-%04d', $order['id']) }}</a></td>
                        <td class="wrap"><strong>{{ $order['customer_name'] }}</strong><small>{{ $order['customer_email'] }}</small></td>
                        <td>{{ \Carbon\Carbon::parse($order['created_at'])->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</td>
                        <td class="right"><strong>@include('partials.money', ['value' => $order['total_amount']])</strong></td>
                        <td>@include('partials.status', ['status' => $order['status']])</td>
                        <td><a class="link" href="{{ route('orders.show', $order['id']) }}">Chi tiết <span data-icon="arrow"></span></a></td>
                    </tr>
                @endforeach
                <tr id="empty" @if($orders) hidden @endif><td colspan="6" class="empty">
                    <div class="symbol" data-icon="orders"></div>
                    @if($orders)
                        <h2>Không có đơn phù hợp</h2><p class="muted">Thử chọn trạng thái khác hoặc thay đổi từ khóa.</p>
                    @else
                        <h2>Chưa có đơn hàng</h2><p class="muted">Tạo đơn đầu tiên để bắt đầu theo dõi tại đây.</p>
                        <a class="btn primary" href="{{ route('orders.create') }}"><span data-icon="plus"></span>Tạo đơn hàng</a>
                    @endif
                </td></tr>
            </tbody>
        </table>
    </div>
    <div class="foot" id="pages" hidden>
        <span id="range"></span>
        <div class="actions"><button class="btn small" id="prev">Trước</button><button class="btn small" id="next">Sau</button></div>
    </div>
</section>
@endsection
