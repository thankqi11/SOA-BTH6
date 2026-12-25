@extends('layouts.app')
@section('title', 'Chi tiết đơn hàng')
@section('content')
@php($editable = $order['status'] === 'pending')
@include('partials.back')
<div class="heading">
    <div>
        <h1>Đơn {{ sprintf('ĐH-%04d', $order['id']) }} @include('partials.status', ['status' => $order['status']])</h1>
        <p class="muted">Ngày tạo · {{ \Carbon\Carbon::parse($order['created_at'])->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</p>
    </div>
    @if($order['status'] !== 'completed')
    <button class="btn danger" id="delete"><span data-icon="trash"></span>Xóa đơn</button>
    @endif
</div>
@if($order['status'] === 'completed')
    <div class="sale-notice {{ $synced ? 'ok' : 'waiting' }}">
        <div>
            <strong>{{ $synced ? 'Đã ghi nhận doanh thu' : 'Cần đồng bộ báo cáo' }}</strong>
            <small>Đã thanh toán và giao hàng (mô phỏng) · {{ \Carbon\Carbon::parse($order['completed_at'])->format('H:i d/m/Y') }}</small>
        </div>
        @if($synced)
            <a class="btn" href="{{ route('reports.show', ['type' => 'orders', 'id' => $order['id']]) }}">Xem báo cáo đơn <span data-icon="arrow"></span></a>
        @else
            <button id="resync" class="btn"><span data-icon="refresh"></span>Đồng bộ lại</button>
        @endif
    </div>
@elseif($editable)
    <ol class="steps">
        <li class="passed"><span data-icon="done"></span>Đã tạo đơn</li>
        <li class="current">2. Thanh toán và giao hàng</li>
        <li>3. Báo cáo doanh số</li>
    </ol>
@endif
<section class="content-card pad">
    <div class="patient-band">
        <span class="symbol" data-icon="user"></span>
        <div><strong>{{ $order['customer_name'] }}</strong><small>{{ $order['customer_email'] }}</small></div>
    </div>
    <div class="heading">
        <h2>Thuốc trong đơn ({{ count($order['items']) }})</h2>
        @if($editable)
            <button class="btn light" id="add-line"><span data-icon="plus"></span>Thêm thuốc</button>
        @endif
    </div>
    <div class="scroll"><table>
        <thead><tr><th>Tên thuốc</th><th class="right">Số lượng</th><th class="right">Đơn giá</th><th class="right">Thành tiền</th><th></th></tr></thead>
        <tbody>
        @forelse($order['items'] as $item)
            <tr>
                <td><strong>{{ $item['product_name'] }}</strong></td>
                <td class="right">{{ $item['quantity'] }}</td>
                <td class="right">@include('partials.money', ['value' => $item['unit_price']])</td>
                <td class="right"><strong>@include('partials.money', ['value' => $item['total_price']])</strong></td>
                <td class="right">
                    @if($editable)
                        <button class="icon-button" aria-label="Sửa dòng thuốc" data-edit="{{ $item['id'] }}" data-icon="edit"></button>
                        <button class="icon-button trash" aria-label="Xóa dòng thuốc" data-remove="{{ $item['id'] }}" data-icon="trash"></button>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">Đơn trống. Hãy thêm thuốc để hoàn tất.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="total">Tổng tiền <strong>@include('partials.money', ['value' => $order['total_amount']])</strong></div>
    @if($editable)
        <p class="muted right">Thanh toán và vận chuyển được mô phỏng trong bài thực hành.</p>
        <div class="actions end">
            <button class="btn danger" id="cancel">Hủy đơn</button>
            <button class="btn primary" id="complete" @disabled(!$order['items'])><span data-icon="done"></span>Xác nhận bán hàng</button>
        </div>
    @endif
</section>
<script type="application/json" id="order">@json($order)</script>
@endsection
@push('scripts')
    <script type="module" src="{{ asset('order.js') }}"></script>
@endpush
