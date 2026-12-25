// Kiểm thử liên dịch vụ qua API của gateway. Không truy cập bất kỳ CSDL nào.
import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';

const base = process.env.GATEWAY_URL ?? 'http://127.0.0.1:8086';
let cookie, count = 0, orderId;

async function call(method, path, data, expected = 200) {
    const headers = {'Content-Type':'application/json', 'X-PIMS':'1'};
    if (cookie) headers.Cookie = cookie;
    const response = await fetch(base + '/api/' + path, {
        method, headers, body: JSON.stringify(data), signal: AbortSignal.timeout(20000)
    });
    const updated = response.headers.get('set-cookie');
    if (updated) {
        assert.match(updated, /HttpOnly/i);
        assert.match(updated, /SameSite=Strict/i);
        cookie = updated.split(';')[0];
    }
    const text = await response.text();
    assert.equal(response.status, expected, method + ' ' + path + ' → ' + response.status);
    assert.ok(!text.includes('access_token'), 'Không trả JWT cho trình duyệt');
    count++;
    return text ? JSON.parse(text) : null;
}

const get = (path, expected) => call('GET', path, undefined, expected);
const remove = path => call('DELETE', path, undefined, 204);
const catalogEntry = async id => (await get('catalog')).find(p => p.id === id);

await get('orders', 401);
await call('POST', 'login', {userName: 'student', password: '123456'});
assert.deepEqual(await get('session'), {name:'student'});
try {
    const services = await get('services');
    assert.deepEqual(services.map(s => [s.service, s.status]), [
        ['AUTH',200], ['PRODUCT',200], ['ORDER',200], ['REPORT',200]
    ]);
    await get('products', 404);
    await call('DELETE','orders', undefined, 405);
    const [a, b] = (await get('catalog')).filter(p => p.available >= 2 && Number(p.price) < 1000000);
    assert.ok(a && b, 'Cần hai sản phẩm còn ít nhất 2 đơn vị mỗi loại.');
    const input = {
        customer_name: 'Kiểm Thử Gateway', customer_email: randomUUID() + '@example.org',
        items: [{product_id: a.id, quantity: 1}]
    };
    await call('POST', 'orders', {...input, items: [...input.items,
        {product_id:b.id, quantity:b.available + 1}]}, 409);
    assert.equal((await catalogEntry(a.id)).available, a.available);
    assert.equal((await get('orders')).filter(o => o.customer_email === input.customer_email).length, 0);
    const created = await call('POST','orders',input,201);
    orderId = created.id;
    const path = 'orders/' + orderId;
    assert.equal((await catalogEntry(a.id)).available, a.available - 1);
    const item = await call('POST','order_items',{order_id:orderId, product_id:b.id, quantity:1},201);
    const line = 'order_items/' + item.id;
    assert.equal((await get('order_items?order_id=' + orderId)).length, 2);
    assert.equal((await get(line)).order_id, orderId);
    await call('PUT',line,{quantity:2});
    assert.equal((await catalogEntry(b.id)).available, b.available - 2);
    assert.equal((await get(path)).items.length, 2);
    await remove(line);
    assert.equal((await catalogEntry(b.id)).available, b.available);
    await call('PUT',path,{status:'cancelled'});
    assert.equal((await catalogEntry(a.id)).available, a.available);
    await call('PUT',path,{status:'completed'},409);
    assert.ok((await get('orders')).some(o => o.id === orderId && o.status === 'cancelled'));
} finally {
    if (orderId) await remove('orders/' + orderId);
    await call('POST','logout',undefined,204);
}
await get('session',401);
console.log('Đạt ' + count + ' kiểm tra HTTP qua gateway. Đã dọn đơn thử và đăng xuất.');
