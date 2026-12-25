// Node.js 18+ • Kiểm thử qua HTTP thật. Không phụ thuộc vào ID của dữ liệu mẫu.
import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';

const auth = process.env.AUTH_SERVICE_URL ?? 'http://127.0.0.1:8600';
const products = process.env.PRODUCT_SERVICE_URL ?? 'http://127.0.0.1:8601';
const orders = process.env.ORDER_SERVICE_URL ?? 'http://127.0.0.1:8602';
const reports = process.env.REPORT_SERVICE_URL ?? 'http://127.0.0.1:8603';
const email = 'bth6-' + randomUUID() + '@example.org';

let token;
let checks = 0;

async function request(base, method, path, body, expected, bearer = token) {
    const headers = { Accept: 'application/json', 'Content-Type': 'application/json' };
    if (bearer) headers.Authorization = 'Bearer ' + bearer;
    const res = await fetch(base + path, {
        method, headers, body: JSON.stringify(body), signal: AbortSignal.timeout(12000)
    });
    const raw = await res.text();
    const value = raw ? JSON.parse(raw) : null;
    assert.ok([expected].flat().includes(res.status),
        method + ' ' + path + ' → ' + res.status + ' (cần ' + expected + '): ' + raw.slice(0, 400));
    checks++;
    return value;
}

const api = (...args) => request(orders, ...args);
const get = (path, code = 200) => api('GET', path, undefined, code);
const post = (path, body, code = 201) => api('POST', path, body, code);
const put = (path, body, code = 200) => api('PUT', path, body, code);
const del = (path, code = 204) => api('DELETE', path, undefined, code);
const product = (name, price, quantity, cost = "1.25") =>
    request(products, 'POST', '/products', { name, price, quantity, cost }, 201);
const editProduct = (id, body) => request(products, 'PUT', '/products/' + id, body, 200);
const line = (p, quantity) => ({ product_id: p.id, quantity });
const order = (...items) => ({ customer_name: 'Nguyễn Minh Anh', customer_email: email, items });
const login = async () => (await request(auth, 'POST', '/login', {
    userName: 'student', password: Buffer.from('123456').toString('base64')
}, 200, null)).access_token;

const available = async p => (await request(products, 'GET', '/products/' + p.id, undefined, 200)).quantity;
const report = (path, status = 200) => request(reports, 'GET', '/reports/' + path, undefined, status);
const publish = (type, data, status = 201) => request(reports, 'POST', '/reports/' + type, data, status);

async function run() {
    await report('orders', 401);
    await get('/orders', 401);
    await api('GET', '/order_items', undefined, 401, 'invalid');
    const oldToken = await login();
    token = await login();
    assert.ok(token);
    await api('GET', '/orders', undefined, 401, oldToken);
    console.log('✓ BTH2 từ chối token thiếu, sai hoặc bị thay thế sau lần đăng nhập khác');

    const a = await product('Thuốc A thử nghiệm', '10.15', 10);
    const b = await product('Thuốc B thử nghiệm', '4.30', 3);
    const c = await product('Thuốc C thử nghiệm', '0.20', 0);
    const costly = await product('Kiểm tra giới hạn', '99999999.99', 5);
    await request(products, 'PUT', '/products/' + b.id, {quantity:true}, 422);
    assert.equal((await editProduct(b.id, {quantity:4})).quantity, 4);
    assert.equal((await editProduct(b.id, {quantity:3})).quantity, 3);
    const initialCount = async () => (await get('/orders')).filter(o => o.customer_email === email).length;

    for (const q of [0, -1, 1.5, true, '3', 2147483648]) {
        await post('/orders', order(line(a, q)), 422);
    }
    await post('/orders', order(), 422);
    await post('/orders', { ...order(line(a, 1)), customer_name: '123!#' }, 422);
    await post('/orders', { ...order(line(a, 1)), customer_email: 'sai' }, 422);
    await post('/orders', order(line(a, 1), line(a, 2)), 422);
    await post('/orders', order({ product_id: 2147483647, quantity: 1 }), 422);
    await post('/orders', order(line(a, 11)), 409);
    await post('/orders', order(line(a, 3), line(c, 1)), 409);
    await post('/orders', order(line(costly, 2)), 422);
    await post('/orders', order(line(costly, 1), line(a, 1)), 422);
    assert.equal(await initialCount(), 0);
    console.log('✓ Kiểm tra đầu vào, thiếu hàng, tràn DECIMAL và hoàn tác toàn bộ đơn');

    await post('/orders', order({ ...line(a, 2), unit_price: '1.00' }), 409);
    assert.equal(await available(a), 10);
    const created = await post('/orders', {
        ...order({ ...line(a, 2), unit_price: a.price, product_name: 'Giá giả', total_price: 0 }),
        status: 'completed', total_amount: 0
    });
    const path = '/orders/' + created.id;
    const first = '/order_items/' + created.items[0].id;
    assert.equal(await available(a), 8);
    await publish('orders', {order_id: created.id}, 409);
    assert.equal(created.status, 'pending');
    assert.equal(created.total_amount, '20.30');
    assert.match(created.created_at, /\+07:00$/);
    assert.ok(Math.abs(Date.now() - Date.parse(created.created_at)) < 60000);
    assert.equal((await get(path)).created_at, created.created_at);
    assert.equal((await get(first)).product_name, a.name);
    assert.ok((await get('/orders')).some(o => o.id === created.id));
    assert.ok((await get('/order_items')).some(i => i.id === created.items[0].id));
    const withId = p => ({ ...line(p, 2), order_id: created.id });
    await post('/order_items', withId(a), 409);
    await post('/order_items', withId(c), 409);
    const second = await post('/order_items', withId(b));
    assert.equal((await get(path)).total_amount, '28.90');
    assert.equal((await get('/order_items?order_id=' + created.id)).length, 2);
    await put(first, { product_id: b.id }, 409);
    await put(first, { quantity: 0 }, 422);
    await put(first, { quantity: 11 }, 409);
    await put(first, { unit_price: 100 }, 422);
    await editProduct(a.id, { price: '90.00', name: 'Tên đã đổi' });
    const changed = await put(first, { quantity: 3 });
    assert.equal(changed.unit_price, '10.15');
    assert.equal(changed.product_name, a.name);
    assert.equal(changed.total_price, '30.45');
    assert.equal((await get(path)).total_amount, '39.05');
    await del('/order_items/' + second.id);
    await get('/order_items/' + second.id, 404);
    assert.equal((await get(path)).total_amount, '30.45');
    await put(first, { product_id: b.id, unit_price: '1.00' }, 409);
    assert.equal((await put(first, { product_id: b.id })).total_price, '12.90');
    assert.equal(await available(a), 10);
    assert.equal(await available(b), 0);
    await del(first);
    assert.equal(await available(b), 3);
    assert.equal((await get(path)).total_amount, '0.00');
    await put(path, { status: 'completed' }, 409);
    await post('/order_items', withId(a));
    assert.equal((await get(path)).total_amount, '180.00');
    console.log('✓ CRUD chi tiết đơn, giá tại thời điểm đặt, tổng tiền và đơn trống');

    await put(path, { status: 'unknown' }, 422);
    await post('/orders', order(line(a, 9)), 409);
    await del(path);
    await get(path, 404);
    assert.equal(await available(a), 10);
    const pair = await Promise.all([1, 2].map(() => post('/orders', order(line(b, 3)), [201, 409])));
    const accepted = pair.filter(o => o.id);
    assert.equal(accepted.length, 1, 'Hai đơn đồng thời không được giữ quá tồn');
    const cancelled = await put('/orders/' + accepted[0].id, { status: 'cancelled' });
    assert.equal(cancelled.status, 'cancelled');
    await put('/orders/' + accepted[0].id, { status: 'completed' }, 409);
    const retry = await post('/orders', order(line(b, 3), line(a, 1)));
    assert.equal(retry.total_amount, '102.90');
    assert.equal(retry.items.length, 2);
    console.log('✓ Đặt đồng thời, hủy đơn, trả số lượng giữ chỗ và đặt lại');
    await del('/orders/' + retry.id);
    assert.equal(await available(a), 10);
    assert.equal(await available(b), 3);

    const draft = await post('/orders', {customer_name:'Nguyễn Minh Anh', customer_email:email});
    const url = '/orders/' + draft.id;
    await put(url, {status:'completed'}, 409);
    const i = await post('/order_items', {order_id:draft.id, ...line(a, 2), unit_price:'90.00'});
    await post('/order_items', {order_id:draft.id, ...line(b, 3), unit_price:b.price});
    assert.equal(await available(a), 8);
    assert.equal(await available(b), 0);
    await editProduct(a.id, {price:'91.00', cost:'9.00', name:'A sau đổi tên'});
    const done = await put(url, {status:'completed'});
    assert.match(done.completed_at, /\+07:00$/);
    assert.equal(done.total_amount, '192.90');
    assert.equal((await put(url, {status:'completed'})).completed_at, done.completed_at);
    assert.equal(await available(a), 8);
    await put(url, {status:'cancelled'}, 409);
    await put('/order_items/' + i.id, {quantity:3}, 409);
    await del('/order_items/' + i.id, 409);
    await del(url, 409);
    await request(products, 'DELETE', '/products/' + b.id, undefined, 409);
    console.log('✓ Tạo đơn hai bước, xác nhận thanh toán và giao hàng, không trừ kho hai lần');

    const payload = {order_id:draft.id, items:[
        {product_id:a.id, total_sold:2, revenue:'90.00', cost:'1.25'},
        {product_id:b.id, total_sold:3, revenue:'4.30', cost:'1.25'}
    ]};
    const bad = structuredClone(payload);
    bad.items[0].cost = '9.00';
    await publish('products', bad, 422);
    await report('orders/' + draft.id, 404);
    const summary = await publish('orders', payload);
    assert.equal(summary.products_ready, false);
    assert.equal(summary.revenue, '192.90');
    assert.equal(summary.cost, '6.25');
    assert.equal(summary.profit, '186.65');
    await report('products/' + a.id, 404);
    assert.equal((await publish('products', payload)).length, 2);
    await publish('orders', payload, 200);
    await publish('products', payload, 200);
    const detail = await report('orders/' + draft.id);
    assert.equal(detail.products_ready, true);
    assert.equal(detail.total_sold, 5);
    assert.equal(detail.items.length, 2);
    const range = '?from=' + detail.sold_on + '&to=' + detail.sold_on;
    assert.ok((await report('orders' + range)).some(o => o.id === draft.id));
    assert.equal((await report('products' + range)).find(p => p.id === a.id).total_sold, 2);
    const sold = await report('products/' + b.id);
    assert.equal(sold.orders[0].order_id, draft.id);
    assert.equal(sold.profit, '9.15');
    await report('orders/' + draft.id + '?to=2000-01-01', 404);
    await report('orders?from=2025-01-01&to=2024-01-01', 422);
    const next = await post('/orders', order(line(a, 1)));
    await put('/orders/' + next.id, {status:'completed'});
    await publish('products', {order_id:next.id});
    const grouped = await report('products/' + a.id);
    assert.equal(grouped.order_count, 2);
    assert.equal(grouped.product_name, 'A sau đổi tên');
    assert.equal(grouped.total_sold, 3);
    assert.equal(grouped.revenue, '271.00');
    assert.equal(grouped.cost, '11.50');
    assert.equal(grouped.profit, '259.50');
    console.log('✓ Giá lịch sử, hai loại báo cáo, lọc ngày, cộng gộp theo sản phẩm và chống ghi trùng');
}
await run();
console.log('Đạt ' + checks + ' kiểm tra HTTP. Bộ kiểm thử có ghi đơn bán vào cơ sở dữ liệu.');
