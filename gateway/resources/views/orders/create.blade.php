@extends('layouts.app')
@section('title', 'Tạo đơn hàng')
@section('content')
@include('partials.back')
<div class="heading"><div><h1>Tạo đơn hàng</h1><p class="muted">Khi lưu đơn, hệ thống trừ số lượng có thể đặt. Hủy đơn sẽ hoàn lại số lượng đó.</p></div></div>
<form id="create" method="post" action="{{ route('orders.store') }}" data-selected="{{ request()->integer('product') }}">
    @csrf
    <section class="content-card pad">
        <h2><span data-icon="user"></span>Thông tin khách hàng</h2>
        <div class="fields">
            <label>Họ và tên<input name="name" autocomplete="name" placeholder="Nguyễn Minh Anh" maxlength="255" required></label>
            <label>Email<input name="email" autocomplete="email" type="email" placeholder="anh@example.com" maxlength="255" required></label>
        </div>
    </section>
    <section class="content-card pad">
        <h2><span data-icon="pill"></span>Thuốc trong đơn</h2>
        <div class="lines"></div>
        <button id="add" type="button" class="btn light"><span data-icon="plus"></span>Thêm thuốc</button>
        <div class="total">Tổng tiền <strong class="sum">—</strong></div>
        <p class="error" role="alert" hidden></p>
        <div class="actions end">
            <a href="{{ route('orders.index') }}" class="btn">Quay lại</a>
            <button type="submit" class="btn primary" disabled><span data-icon="orders"></span>Lưu đơn hàng</button>
        </div>
    </section>
</form>
<script type="application/json" id="products">@json($products)</script>
@endsection
@push('scripts')
    <script type="module" src="{{ asset('order.js') }}"></script>
@endpush
