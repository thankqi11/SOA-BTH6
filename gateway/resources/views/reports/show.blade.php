@extends('layouts.app')
@section('title','Chi tiết báo cáo')
@section('content')
@php($byOrder = $type === 'orders')
<a class="back" href="{{ route('reports.index', ['view'=>$type] + $range) }}"><span data-icon="back"></span>Báo cáo bán hàng</a>
<div class="heading"><div>
    <h1>{{ $byOrder ? sprintf('Đơn ĐH-%04d', $report['id']) : $report['product_name'] }}</h1>
    <p class="muted">{{ $byOrder ? $report['customer_name'].' · '.\Carbon\Carbon::parse($report['completed_at'])->format('H:i d/m/Y') : $report['order_count'].' đơn trong kỳ' }}</p>
</div>
@if($byOrder)<a class="btn" href="{{ route('orders.show', $report['id']) }}">Mở đơn hàng</a>@endif
</div>
<section class="content-card">
    <div class="report-head"><h2>{{ $byOrder ? 'Sản phẩm đã bán' : 'Các đơn có sản phẩm này' }}</h2></div>
    <div class="scroll"><table class="report-table">
        <thead><tr><th>{{ $byOrder ? 'Tên sản phẩm' : 'Đơn hàng' }}</th><th class="right">Đã bán</th><th class="right">Giá bán / đơn vị</th><th class="right">Giá gốc / đơn vị</th><th class="right">Doanh thu</th><th class="right">Giá vốn</th><th class="right">Lãi gộp</th></tr></thead>
        <tbody>
            @foreach(($byOrder ? $report['items'] : $report['orders']) as $line)
                <tr><td>
                    @if($byOrder)
                        {{ $line['product_name'] }}
                    @else
                        <a class="link" href="{{ route('reports.show',['type'=>'orders','id'=>$line['order_id']] + $range) }}">{{ sprintf('ĐH-%04d', $line['order_id']) }}</a>
                        <small>{{ $line['customer_name'] }}</small>
                    @endif
                </td><td class="right">{{ $line['total_sold'] }}</td>
                @foreach(['unit_price','unit_cost','revenue','cost','profit'] as $field)
                    <td class="right">@include('partials.money',['value'=>$line[$field]])</td>
                @endforeach</tr>
            @endforeach
        </tbody>
        <tfoot><tr><th>Tổng</th><th class="right">{{ $report['total_sold'] }}</th><th colspan="2"></th>
            @foreach(['revenue','cost','profit'] as $field)
                <th class="right">@include('partials.money',['value'=>$report[$field]])</th>
            @endforeach
        </tr></tfoot>
    </table></div>
</section>
@endsection
