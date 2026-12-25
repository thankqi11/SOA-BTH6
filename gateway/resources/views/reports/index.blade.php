@extends('layouts.app')
@section('title', 'Báo cáo bán hàng')
@section('content')
@php($type = request('view') === 'products' ? 'products' : 'orders')
@php($byOrder = $type === 'orders')
<div class="heading">
    <div><h1>Báo cáo bán hàng</h1><p class="muted">Theo ngày hoàn tất đơn tại Việt Nam · Chỉ tính đơn đã thanh toán và giao hàng.</p></div>
    <a class="btn" href="{{ route('reports.index', ['view' => $type] + $range) }}"><span data-icon="refresh"></span>Làm mới</a>
</div>
<form class="period" method="get" action="{{ route('reports.index') }}">
    <input type="hidden" name="view" value="{{ $type }}">
    <label>Từ ngày<input type="date" name="from" value="{{ $range['from'] ?? '' }}"></label>
    <label>Đến ngày<input type="date" name="to" value="{{ $range['to'] ?? '' }}"></label>
    <button class="btn primary">Lọc báo cáo</button>
    <a class="btn" href="{{ route('reports.index', ['view' => $type]) }}">Tất cả ngày</a>
</form>
<div class="stats report-stats">
    <div class="stat featured">Doanh thu<strong>@include('partials.money',['value'=>$summary['revenue']])</strong><small>{{ $summary['count'] }} đơn hoàn tất</small></div>
    <div class="stat">Giá vốn<strong>@include('partials.money',['value'=>$summary['cost']])</strong><small>Tại thời điểm đặt</small></div>
    <div class="stat">Lãi gộp<strong class="profit">@include('partials.money',['value'=>$summary['profit']])</strong><small>Doanh thu trừ giá vốn</small></div>
    <div class="stat">Số lượng bán<strong>{{ $summary['sold'] }}</strong><small>{{ count($products) }} loại sản phẩm</small></div>
</div>
@if($summary['pending'])
    <div class="sale-notice waiting">Còn {{ $summary['pending'] }} đơn chưa đồng bộ đủ sản phẩm. Mở đơn để đồng bộ lại.</div>
@endif
<section class="content-card">
    <div class="report-head">
        <nav class="report-tabs" aria-label="Loại báo cáo">
            <a @class(['selected'=>$byOrder]) href="{{ route('reports.index', ['view'=>'orders'] + $range) }}">Theo đơn hàng</a>
            <a @class(['selected'=>!$byOrder]) href="{{ route('reports.index', ['view'=>'products'] + $range) }}">Theo sản phẩm</a>
        </nav>
        <a class="btn small" href="{{ route('reports.export', ['type'=>$type] + $range) }}">Tải CSV</a>
    </div>
    <div class="scroll"><table class="report-table">
        <thead><tr><th>{{ $byOrder ? 'Đơn hàng' : 'Sản phẩm' }}</th><th>{{ $byOrder ? 'Khách hàng' : 'Số đơn' }}</th>
            <th class="right">Đã bán</th><th class="right">Doanh thu</th><th class="right">Giá vốn</th><th class="right">Lãi gộp</th><th></th></tr></thead>
        <tbody>
        @forelse(($byOrder ? $orders : $products) as $row)
            @php($detail = route('reports.show', ['type'=>$type, 'id'=>$row['id']] + $range))
            <tr>
                <td><a class="link" href="{{ $detail }}">{{ $byOrder ? sprintf('ĐH-%04d', $row['id']) : $row['product_name'] }}</a>
                    @if($byOrder)
                        <small>{{ \Carbon\Carbon::parse($row['completed_at'])->format('H:i d/m/Y') }}</small>
                        @unless($row['products_ready'])<a class="link" href="{{ route('orders.show',$row['id']) }}">Cần đồng bộ</a>@endunless
                    @else
                        <div class="metric-row"><meter aria-label="Tỷ lệ doanh thu" min="0" max="{{ max(1,$summary['revenue']) }}" value="{{ $row['revenue'] }}"></meter></div>
                    @endif
                </td>
                <td>{{ $byOrder ? $row['customer_name'] : $row['order_count'] }}</td>
                <td class="right">{{ $row['total_sold'] }}</td>
                @foreach(['revenue','cost','profit'] as $k)
                    <td class="right {{ $k === 'profit' && $row[$k] >= 0 ? 'profit' : '' }}">@include('partials.money',['value'=>$row[$k]])</td>
                @endforeach
                <td><a class="link" href="{{ $detail }}">Chi tiết <span data-icon="arrow"></span></a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty"><div class="symbol" data-icon="chart"></div>
            <h2>Chưa có doanh số trong khoảng này</h2><p class="muted">Hoàn tất đơn hàng để ghi nhận doanh số.</p>
            <a href="{{ route('orders.index') }}" class="btn light">Xem đơn hàng</a></td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@endsection
