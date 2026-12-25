@extends('layouts.app')
@section('title', 'Danh mục thuốc')
@section('content')
<div class="heading">
    <div><h1>Danh mục thuốc</h1><p class="muted">Số có thể đặt đã trừ các đơn đang chờ. Chọn một thuốc để bắt đầu mua hàng.</p></div>
    <a class="btn" href="{{ route('medicines.index') }}"><span data-icon="refresh"></span>Làm mới</a>
</div>
<section class="content-card">
    <div class="toolbar">
        <div class="search"><span data-icon="search"></span><input type="search" id="search" aria-label="Tìm thuốc" placeholder="Tìm theo tên hoặc mã thuốc"></div>
        <label class="check"><input id="in-stock" type="checkbox">Chỉ hiện thuốc còn hàng</label>
    </div>
    <div class="scroll">
        <table>
            <thead><tr><th>Thuốc</th><th class="right">Đơn giá</th><th class="right">Tồn kho</th><th class="right">Đang giữ</th><th class="right">Có thể đặt</th><th></th></tr></thead>
            <tbody id="medicines">
                @foreach($products as $p)
                    <tr data-available="{{ $p['available'] }}">
                        <td><div class="medicine">
                            <span class="symbol" data-icon="pill"></span>
                            <div><strong>{{ $p['name'] }}</strong><small>#{{ $p['id'] }} · {{ $p['unit'] ?: 'Đơn vị' }}</small></div>
                        </div></td>
                        <td class="right">@include('partials.money', ['value' => $p['price']])</td>
                        <td class="right">{{ $p['quantity'] }}</td>
                        <td class="right">{{ $p['reserved'] }}</td>
                        <td class="right"><span class="badge {{ $p['available'] ? 'completed' : 'cancelled' }}">{{ $p['available'] ?: 'Hết hàng' }}</span></td>
                        <td class="right">
                            @if($p['available'])
                                <a class="btn light small" href="{{ route('orders.create', ['product' => $p['id']]) }}"><span data-icon="plus"></span>Tạo đơn</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr id="empty" hidden><td class="empty" colspan="6">Không có thuốc phù hợp.</td></tr>
            </tbody>
        </table>
    </div>
    <div class="foot">Tồn tại nhà thuốc = số đang giữ cho đơn chờ + số có thể đặt.</div>
</section>
@endsection
