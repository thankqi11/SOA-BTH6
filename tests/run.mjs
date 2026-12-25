// Chạy trên project Docker tạm. Cổng và các volume do Compose cấp riêng cho mỗi lượt.
import { execFileSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { fileURLToPath } from 'node:url';
import assert from 'node:assert/strict';

const root = fileURLToPath(new URL('../', import.meta.url));
const name = 'bth6-test-' + randomUUID().slice(0, 12);
function compose(args, input, capture = false) {
    return execFileSync('docker', ['compose', ...args], {
        cwd: root, encoding: 'utf8', input,
        stdio: ['pipe', capture ? 'pipe' : 'inherit', 'inherit']
    });
}
const services = {gateway:'GATEWAY_URL', auth:'AUTH_SERVICE_URL', products:'PRODUCT_SERVICE_URL',
    orders:'ORDER_SERVICE_URL', reports:'REPORT_SERVICE_URL'};
const options = ['-p', name];
const config = JSON.parse(compose([...options, 'config', '--format', 'json'], undefined, true));
assert.equal(config.name, name);
for (const volume of Object.values(config.volumes)) {
    assert.ok(volume.name.startsWith(name + '_') && !volume.external, 'Chỉ dùng volume kiểm thử');
}
for (const service of Object.keys(services)) {
    const spec = config.services[service];
    delete spec.ports[0].published;
    delete spec.build;
    spec.image = 'soa-bth6-' + service + ':latest';
}
const project = JSON.stringify(config);
const run = (...args) => compose([...options, '-f', '-', ...args], project);
const env = {...process.env};
const url = service => {
    const host = compose([...options, '-f', '-', 'port', service, '8000'], project, true).trim();
    assert.match(host, /^127\.0\.0\.1:\d+$/);
    return 'http://' + host;
};

async function testRecovery() {
    let cookie = '';
    async function api(method, path, body) {
        const response = await fetch(env.GATEWAY_URL + '/api/' + path, {
            method, headers:{'Content-Type':'application/json', 'X-PIMS':'1', Cookie:cookie},
            body: JSON.stringify(body), signal:AbortSignal.timeout(30000)
        });
        cookie = response.headers.get('set-cookie')?.split(';')[0] || cookie;
        assert.ok(response.ok, method + ' ' + path + ' → ' + response.status);
        return response.json();
    }
    await api('POST', 'login', {userName:'student', password:'123456'});
    const catalog = () => api('GET', 'catalog');
    const product = (await catalog()).find(p => p.available > 0);
    const input = {customer_name:'Kiểm Thử Đồng Bộ', customer_email:'retry@example.org',
        items:[{product_id:product.id, quantity:1, unit_price:product.price}]};
    const order = await api('POST', 'orders', input);
    const complete = () => api('PUT', 'orders/' + order.id, {status:'completed'});
    run('stop', '-t', '2', 'reports');
    const first = await complete();
    assert.equal(first.status, 'completed');
    assert.equal(first.report_status, 'retry');
    run('up', '--no-deps', '--no-build', '--wait', '-d', 'reports');
    // Docker có thể cấp lại cổng khi khởi động container đã dừng.
    env.REPORT_SERVICE_URL = url('reports');
    const retry = await complete();
    assert.equal(retry.report_status, 'synced');
    assert.equal(retry.completed_at, first.completed_at);
    assert.equal((await catalog()).find(p => p.id === product.id).available, product.available - 1);
    console.log('✓ Đồng bộ lại sau khi dịch vụ báo cáo hoạt động trở lại, kho chỉ trừ một lần.');
}

compose(['-p','soa-bth6','build']);
try {
    run('up','-d','--no-build','--wait');
    for (const [service, key] of Object.entries(services)) env[key] = url(service);
    for (const script of ['integration','gateway','web']) {
        execFileSync(process.execPath, ['tests/' + script + '.mjs'], {cwd:root, env, stdio:'inherit'});
    }
    await testRecovery();
    if (process.argv.includes('--postman')) {
        const args = ['--yes','newman@6','run','postman/SOA-BTH6.postman_collection.json','--color','off'];
        for (const service of ['auth','product','order','report']) {
            args.push('--env-var', service + 'Url=' + env[service.toUpperCase() + '_SERVICE_URL']);
        }
        if (process.platform === 'win32') {
            execFileSync('cmd.exe', ['/d', '/c', 'npx.cmd', ...args], {cwd:root, stdio:'inherit'});
        } else {
            execFileSync('npx', args, {cwd:root, stdio:'inherit'});
        }
    }
} finally {
    run('down','-v','--timeout','3');
}
