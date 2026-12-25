@include('partials.head')
<main id="login">
    <div class="login-box">
        <section class="cover">
            <div class="brand"><img src="/brand.svg" alt="">PIMS</div>
            <svg viewBox="0 0 400 270" role="img" aria-label="Hộp thuốc, lọ thuốc và viên nang" class="illustration">
                <defs>
                    <linearGradient id="jar"><stop stop-color="#d5ebfe"/><stop offset=".4" stop-color="#fff"/><stop offset="1" stop-color="#b2d2ea"/></linearGradient>
                    <linearGradient id="label"><stop stop-color="#26b6bc"/><stop offset="1" stop-color="#078690"/></linearGradient>
                    <linearGradient id="box" x2=".4" y2="1"><stop stop-color="#f8fdff"/><stop offset="1" stop-color="#c5e5fa"/></linearGradient>
                    <pattern id="ribs" width="6" height="4" patternUnits="userSpaceOnUse"><path d="M1 0v4" stroke="#fff" stroke-opacity=".45" stroke-width="2"/></pattern>
                </defs>
                <circle cx="205" cy="133" r="121" fill="#c0efff" opacity=".08"/>
                <circle cx="205" cy="133" r="105" stroke="#b5eaff" stroke-dasharray="3 6" fill="none" opacity=".4"/>
                <ellipse cx="202" cy="231" rx="151" ry="16" fill="#092944" opacity=".46"/>
                <path d="M52 138h21m-10-10v21M292 32h20m-10-10v20" stroke="#54dcca" stroke-width="6" stroke-linecap="round"/>
                <path d="M339 145h13m-6-6v13M107 24h13m-6-6v13" stroke="#e4f5fc" stroke-width="4" stroke-linecap="round"/>
                <g transform="translate(87 57) rotate(-9 70 94)">
                    <path fill="#a5d4eb" d="M112 13 143 1v161l-31 15Z"/>
                    <path fill="#fff" d="M0 13 31 1h112l-31 12Z"/>
                    <rect y="13" width="112" height="164" rx="2" fill="url(#box)"/>
                    <path d="M0 116q46-32 112-8v69H0Z" fill="#3c9ee2"/>
                    <path d="M0 138q60-36 112-14v53H0Z" fill="#1670bd"/>
                    <path d="M112 108l31-14v68l-31 15Z" fill="#155390"/>
                    <path d="M24 51h38m-19-19v38" stroke="#278bd1" stroke-width="15"/>
                    <path d="M22 85h61M22 151h47M22 161h34" stroke="#8ecff8" stroke-width="5" stroke-linecap="round"/>
                </g>
                <g transform="translate(177 63)">
                    <path d="M37 25h68v16c0 10 23 8 23 33v75q0 21-23 21H37q-23 0-23-21V74c0-25 23-23 23-33Z" fill="url(#jar)"/>
                    <rect x="25" y="4" width="92" height="31" rx="8" fill="#52c5c4"/>
                    <rect x="26" y="7" width="90" height="25" rx="7" fill="url(#ribs)"/>
                    <path d="M14 80q57 8 114 0v61q-57 9-114 0Z" fill="url(#label)"/>
                    <path d="M51 112h40m-20-20v40" stroke="#fff" stroke-width="13"/>
                </g>
                <g transform="translate(264 226) rotate(-37)">
                    <rect x="-5" y="-16" width="82" height="32" rx="16" fill="#fff3dc"/>
                    <path fill="#ff9363" d="M34-16h26a16 16 0 1 1 0 32H34Z"/>
                    <path d="M41-9h19" stroke="#ffc4a8" stroke-width="4" stroke-linecap="round"/>
                </g>
                <ellipse cx="151" cy="236" rx="25" ry="10" fill="#c6dff3"/>
                <ellipse cx="151" cy="230" rx="25" ry="10" fill="#fff"/>
                <path d="M138 222l25 16" stroke="#bed9f6" stroke-width="3"/>
            </svg>
            <h1>Bán hàng tại nhà thuốc</h1>
            <p>Lập đơn, xác nhận thanh toán và giao hàng, theo dõi doanh thu theo từng sản phẩm.</p>
        </section>
        <section class="login-form">
            <h2>Đăng nhập</h2>
            <p class="muted">Sử dụng tài khoản của dịch vụ xác thực BTH2.</p>
            <form id="sign-in" method="post" action="{{ route('login.store') }}">
                @csrf
                <label for="username">Tên đăng nhập</label>
                <input id="username" name="userName" value="{{ old('userName') }}" autocomplete="username" placeholder="Nhập tên đăng nhập" maxlength="255" required>
                <label for="password">Mật khẩu</label>
                <div class="password"><input id="password" name="password" type="password" autocomplete="current-password" maxlength="255" placeholder="Nhập mật khẩu" required><button type="button" class="icon-button" id="reveal" aria-label="Hiện mật khẩu"></button></div>
                @include('partials.flash')
                <button class="btn primary wide" type="submit">Đăng nhập <span data-icon="arrow"></span></button>
            </form>
            @if(app()->environment('local'))
            <div class="demo-box">
                <div><strong>Tài khoản dùng thử</strong><button class="link" id="demo">Điền nhanh</button></div>
                <p>student <span> / </span> 123456</p>
            </div>
            @endif
        </section>
    </div>
</main>
</body>
</html>
