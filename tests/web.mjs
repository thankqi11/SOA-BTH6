// Thử các đường dẫn web và phiên Laravel qua HTTP, không cần thư viện trình duyệt.
import assert from 'node:assert/strict';
import { randomUUID } from 'node:crypto';

const base = process.env.GATEWAY_URL ?? 'http://127.0.0.1:8086';
let cookie = '', checks = 0;
async function request(path, expected, init = {}) {
    const response = await fetch(base + path, {
        ...init, redirect: 'manual',
        headers: {Cookie: cookie, 'X-Correlation-ID': 'web-check', ...init.headers},
        signal: AbortSignal.timeout(13000)
    });
    const updated = response.headers.get('set-cookie');
    if (updated) cookie = updated.split(';')[0];
    assert.equal(response.status, expected, path + ' → ' + response.status);
    assert.equal(response.headers.get('x-correlation-id'), 'web-check');
    checks++;
    return response.text();
}
const csrf = html => html.match(/name="_token" value="([^"]+)"/)?.[1];
const json = (method, body) => ({
    method, headers: {'X-PIMS':'1', 'Content-Type':'application/json'},
    body: JSON.stringify(body)
});
const post = data => ({method:'POST', body: new URLSearchParams(data)});

await request('/don-hang', 302);
const login = await request('/login', 200);
assert.ok(csrf(login));
assert.match(login, /Đăng nhập/);
await request('/login', 302, post({_token:csrf(login),userName:'student',password:'123456'}));
const dashboard = await request('/dashboard', 200);
assert.match(dashboard, /id="order-list"/);
assert.ok(csrf(dashboard));
assert.match(await request('/don-hang/tao', 200), /id="products"/);
assert.match(await request('/thuoc', 200), /id="medicines"/);
const servicePage = await request('/kien-truc-soa', 200);
assert.equal(servicePage.match(/HTTP 200/g)?.length, 4);
assert.match(await request('/bao-cao', 200), /Doanh thu/);
assert.match(await request('/bao-cao?view=products', 200), /Theo sản phẩm/);
const products = JSON.parse(await request('/api/catalog', 200, json('GET')));
const product = products.find(p => p.available);
assert.ok(product, 'Cần một thuốc còn hàng để thử giao diện.');
const input = {
    customer_name:'Kiểm Thử Blade', customer_email:randomUUID() + '@example.org',
    items: [{product_id:product.id,quantity:1}]
};
const order = JSON.parse(await request('/api/orders', 201, json('POST', input)));
try {
    const detail = await request('/don-hang/' + order.id, 200);
    assert.ok(detail.includes(input.customer_email));
    assert.match(detail, /id="order"/);
    assert.ok((await request('/don-hang', 200)).includes(input.customer_email));
    const complete = () => request('/api/orders/' + order.id, 200, json('PUT', {status:'completed'}));
    for (let n = 0; n < 2; n++) {
        assert.equal(JSON.parse(await complete()).report_status, 'synced');
    }
    assert.ok((await request('/bao-cao/orders/' + order.id, 200)).includes(product.name));
    assert.ok((await request('/bao-cao/products/' + product.id, 200)).includes(input.customer_name));
    assert.ok((await request('/bao-cao/orders/csv', 200)).includes(input.customer_name));
    assert.ok((await request('/bao-cao/products/csv', 200)).includes(product.name));
    assert.ok((await request('/bao-cao?view=products', 200)).includes(product.name));
    const after = JSON.parse(await request('/api/catalog', 200, json('GET')));
    assert.equal(after.find(p => p.id === product.id).available, product.available - 1);
} finally {
    await request('/logout', 302, post({_token:csrf(dashboard)}));
}
await request('/dashboard', 302);
console.log('Đạt ' + checks + ' kiểm tra HTTP cho Blade, CSRF, phiên web và mã theo dõi yêu cầu.');
