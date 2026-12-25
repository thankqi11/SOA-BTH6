import { $, all, icon, searchKey, toast } from './ui.js';

all('[data-icon]').forEach(el => el.innerHTML = icon(el.dataset.icon));
window.addEventListener('expired', () => location.replace('/login'));

if ($('#sign-in')) {
    $('#reveal').innerHTML = icon('eye');
    if ($('#demo')) $('#demo').onclick = () => {
        $('#username').value = 'student';
        $('#password').value = '123456';
        $('#sign-in button[type="submit"]').focus();
    };
    $('#reveal').onclick = () => {
        const visible = $('#password').type === 'password';
        $('#password').type = visible ? 'text' : 'password';
        $('#reveal').innerHTML = icon(visible ? 'blind' : 'eye');
        $('#reveal').setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    };
} else {
    $('#menu').onclick = () => $('#workspace').classList.add('open');
    $('#hide-menu').onclick = () => $('#workspace').classList.remove('open');
    $('nav').onclick = $('#hide-menu').onclick;
    const message = sessionStorage.getItem('pims_notice');
    if (message) {
        sessionStorage.removeItem('pims_notice');
        toast(message);
    }
}

if ($('#order-list')) {
    const rows = all('[data-status]');
    let status = 'all', index = 0;
    const size = 10;

    function render() {
        const q = searchKey($('#search').value);
        const matches = rows.filter(row => (status === 'all' || row.dataset.status === status)
            && searchKey(row.textContent).includes(q));
        const start = index * size, end = Math.min(start + size, matches.length);
        all('[data-filter]').forEach(btn => btn.setAttribute('aria-pressed', btn.dataset.filter === status));
        rows.forEach(row => row.hidden = true);
        matches.slice(start, end).forEach(row => row.hidden = false);
        $('#empty').hidden = matches.length > 0;
        $('#pages').hidden = !matches.length;
        $('#range').textContent = (start + 1) + '–' + end + ' trong ' + matches.length + ' đơn hàng';
        $('#prev').disabled = !index;
        $('#next').disabled = end >= matches.length;
    }
    all('[data-filter]').forEach(btn => btn.onclick = () => { status = btn.dataset.filter; index = 0; render(); });
    $('#search').oninput = () => { index = 0; render(); };
    $('#prev').onclick = () => { index--; render(); };
    $('#next').onclick = () => { index++; render(); };
    render();
}

if ($('#medicines')) {
    function filter() {
        const q = searchKey($('#search').value);
        const rows = all('[data-available]');
        rows.forEach(row => {
            row.hidden = !searchKey($('.medicine', row).textContent).includes(q) ||
                ($('#in-stock').checked && !Number(row.dataset.available));
        });
        $('#empty').hidden = rows.some(row => !row.hidden);
    }
    $('#search').oninput = $('#in-stock').onchange = filter;
    filter();
}
