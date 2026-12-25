@extends('layouts.app')
@section('title', 'Thông báo')
@section('content')
    <section class="content-card empty">
        <p>{{ $message }}</p>
        <a class="btn" href="{{ route('orders.index') }}">Danh sách đơn</a>
        <a class="btn" href="{{ route('services.index') }}">Kiểm tra dịch vụ</a>
    </section>
@endsection
