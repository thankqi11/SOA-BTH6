@include('partials.head')
<div id="workspace">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('orders.index') }}"><img src="/brand.svg" alt=""><span>PIMS<small>Bán hàng nhà thuốc</small></span></a>
        <nav aria-label="Chức năng">
            <h3>Nghiệp vụ</h3>
            <a href="{{ route('orders.index') }}" @class(['active' => request()->routeIs('dashboard', 'orders.index', 'orders.show')])><span data-icon="orders"></span>Đơn hàng</a>
            <a href="{{ route('orders.create') }}" @class(['active' => request()->routeIs('orders.create')])><span data-icon="plusBox"></span>Tạo đơn hàng</a>
            <a href="{{ route('medicines.index') }}" @class(['active' => request()->routeIs('medicines.index')])><span data-icon="pill"></span>Danh mục thuốc</a>
            <a href="{{ route('reports.index') }}" @class(['active' => request()->routeIs('reports.*')])><span data-icon="chart"></span>Báo cáo bán hàng</a>
            <h3>Hệ thống</h3>
            <a href="{{ route('services.index') }}" @class(['active' => request()->routeIs('services.index')])><span data-icon="layers"></span>Kiến trúc SOA</a>
        </nav>
        <div class="profile">
            <div class="avatar" id="avatar">{{ mb_strtoupper(mb_substr($currentUser['UserName'], 0, 1)) }}</div>
            <div><strong id="account">{{ $currentUser['UserName'] }}</strong><small>Bài thực hành 6</small></div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="icon-button" id="logout" title="Đăng xuất" aria-label="Đăng xuất" data-icon="exit"></button>
            </form>
        </div>
    </aside>
    <button class="overlay" id="hide-menu" aria-label="Đóng trình đơn"></button>
    <main class="main">
        <header class="bar">
            <button class="icon-button" id="menu" data-icon="menu" aria-label="Mở trình đơn" aria-controls="sidebar"></button>
            <span class="bar-name">PIMS</span><span class="divider">/</span><span id="crumb">@yield('title')</span>
            <time id="date"><span data-icon="calendar"></span>{{ now('Asia/Ho_Chi_Minh')->locale('vi')->isoFormat('dddd, DD/MM/YYYY') }}</time>
        </header>
        <div id="page" aria-live="polite">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>
</div>
<dialog id="modal"></dialog>
<div id="toast" role="status" hidden></div>
<noscript>Hãy bật JavaScript để sử dụng PIMS.</noscript>
</body>
</html>
