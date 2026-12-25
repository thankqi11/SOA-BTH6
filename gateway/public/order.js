import { $, all, api, code, escape as esc, money, action, submitForm, modal, toast } from './ui.js';

// Theo mẫu kê đơn PIMS, mỗi lần chọn thuốc cập nhật giới hạn và các dòng còn lại.
function rowsEditor(form, products, existing = [], current = null, preselect = null) {
    const container = $('.lines', form);
    const add = $('#add', form);
    const blocked = new Set(existing.filter(i => i.id !== current?.id).map(i => i.product_id));
    const available = products.filter(p => !blocked.has(p.id)).map(p => {
        if (current?.product_id !== p.id) return p;
        return {...p, price: current.unit_price, name: current.product_name,
            available: Math.max(0, p.quantity - p.reserved + current.quantity)};
    });
    const selections = () => all('.drug-line', container).map(row => ({
        product_id: Number($('select', row).value),
        quantity: $('.quantity', row).valueAsNumber,
        unit_price: available.find(p => p.id === Number($('select', row).value))?.price
    }));

    function update() {
        const values = selections();
        let total = 0, ready = true;
        all('.drug-line', container).forEach((row, index) => {
            const line = values[index];
            const product = available.find(p => p.id === line.product_id);
            all('option', row).forEach(opt => {
                const id = Number(opt.value);
                if (id) opt.disabled = !available.find(p => p.id === id)?.available ||
                    values.some((v, j) => j !== index && v.product_id === id);
            });
            const qty = $('.quantity', row);
            const limit = product?.available ?? 0;
            qty.max = String(limit);
            qty.disabled = !product;
            const invalid = product && (!Number.isInteger(line.quantity) || line.quantity < 1 || line.quantity > limit);
            qty.setCustomValidity(invalid ? `Nhập số nguyên từ 1 đến ${limit}.` : '');
            qty.setAttribute('aria-invalid', String(Boolean(invalid)));
            const stock = $('.stock', row);
            stock.classList.toggle('bad', Boolean(invalid));
            stock.textContent = !product ? 'Chọn thuốc để xem tồn kho' :
                `${invalid ? 'Số lượng không hợp lệ. ' : ''}Có thể đặt ${limit} · ${money(product.price)} / ${product.unit || 'đơn vị'}`;
            const cents = product && !invalid ? Math.round(Number(product.price) * 100) * line.quantity : 0;
            $('.line-sum', row).textContent = product && !invalid ? money(cents / 100) : '—';
            total += cents;
            if (!product || invalid) ready = false;
            $('.trash', row).disabled = values.length === 1;
        });
        if (add) add.disabled = !ready || values.length >= available.filter(p => p.available > 0).length;
        $('.sum', form).textContent = ready ? money(total / 100) : '—';
        $('button[type="submit"]', form).disabled = !ready;
    }
    function append(id, quantity = 1) {
        const row = document.createElement('div');
        row.className = 'drug-line';
        row.innerHTML = `<div><label>Thuốc<select aria-label="Thuốc" required>
            <option value="">Chọn thuốc</option>${available.map(p => `<option value="${p.id}">${esc(p.name)}${p.available ? '' : ' · Hết hàng'}</option>`).join('')}
            </select></label><small class="stock"></small></div>
            <label>Số lượng<input aria-label="Số lượng" class="quantity" type="number" min="1" step="1" value="${quantity}" required></label>
            <div><label>Thành tiền</label><strong class="line-sum"></strong></div>
            ${action('trash','Bỏ dòng thuốc','')}`;
        if (available.some(p => p.id === id && p.available)) $('select', row).value = id;
        $('.trash',row).onclick = () => { row.remove(); update(); };
        container.append(row);
        update();
    }
    if (add) add.onclick = () => append();
    container.oninput = container.onchange = update;
    append(current?.product_id || preselect, current?.quantity);
    return selections;
}

const total = `<div class="total">Tổng tiền <strong class="sum">—</strong></div>`;
function visit(message, url) {
    sessionStorage.setItem('pims_notice', message);
    location.assign(url);
}

const page = $('#page');
if ($('#create')) {
    const products = JSON.parse($('#products').textContent);
    const id = $('#create').dataset.selected;
    const form = $('#create',page);
    const selections = rowsEditor(form, products, [], null, Number(id));
    if (!products.some(p => p.available)) {
        $('.error',form).hidden = false;
        $('.error',form).textContent = 'Tất cả thuốc đều hết hàng hoặc đã được giữ chỗ.';
    }
    submitForm(form, async data => {
        const result = await api('orders', 'POST', {
            customer_name: data.get('name'), customer_email: data.get('email'), items: selections()
        });
        visit('Đã tạo đơn ' + code(result.id), '/don-hang/' + result.id);
    });
}

function bindDetail(order) {
    const id = order.id, editable = order.status === 'pending';
    function changed(message) {
        visit(message, '/don-hang/' + id);
    }
    function confirm(title, question, label, path, method, data) {
        modal(title, `<p>${question}</p>`, label, async () => {
            const result = await api(path, method, data);
            if (result?.status === 'completed') {
                visit(result.report_status === 'synced' ? 'Đã ghi nhận bán hàng và báo cáo' : 'Đã bán hàng. Cần đồng bộ lại báo cáo.', '/don-hang/' + id);
                return;
            }
            if (method === 'DELETE' && path.startsWith('orders/')) {
                visit('Đã xóa đơn ' + code(id), '/don-hang');
            } else {
                changed('Đã cập nhật đơn ' + code(id));
            }
        }, data?.status !== 'completed');
    }

    const retry = $('#resync',page);
    if (retry) retry.onclick = async () => {
        retry.disabled = true;
        try {
            const result = await api('orders/' + id, 'PUT', {status:'completed'});
            if (result.report_status !== 'synced') throw new Error('Chưa thể đồng bộ. Hãy kiểm tra dịch vụ báo cáo.');
            changed('Đã đồng bộ báo cáo');
        } catch (e) { toast(e.message); retry.disabled = false; }
    };
    if (order.status === 'completed') return;
    $('#delete',page).onclick = () => confirm('Xóa đơn hàng?', `Đơn ${code(id)} và mọi dòng thuốc sẽ bị xóa vĩnh viễn.`,
        'Xóa đơn', 'orders/' + id, 'DELETE');
    if (!editable) return;
    $('#cancel',page).onclick = () => confirm('Hủy đơn hàng?', 'Số lượng đang giữ sẽ được trả lại. Đơn đã hủy không thể sửa.',
        'Hủy đơn', 'orders/' + id, 'PUT', {status: 'cancelled'});
    $('#complete',page).onclick = () => confirm('Xác nhận thanh toán và giao hàng?', 'Mô phỏng khách đã trả ' + money(order.total_amount) + ' và nhận đủ hàng. Đơn sẽ được khóa và ghi vào báo cáo. Không phát sinh giao dịch thanh toán thật.',
        'Đã thanh toán và giao hàng', 'orders/' + id, 'PUT', {status: 'completed'});

    async function edit(item) {
        try {
            const products = await api('catalog');
            if (!page.isConnected) return;
            const el = modal(item ? 'Sửa dòng thuốc' : 'Thêm thuốc', `<div class="lines"></div>${total}`,
                item ? 'Lưu thay đổi' : 'Thêm vào đơn', async () => {
                    const [line] = selections();
                    if (item) await api('order_items/' + item.id, 'PUT', line);
                    else await api('order_items', 'POST', {order_id:order.id, ...line});
                    changed('Đã cập nhật thuốc trong đơn');
                });
            const selections = rowsEditor($('form', el), products, order.items, item);
            if (!products.some(p => p.available && !order.items.some(i => i.product_id === p.id && i.id !== item?.id)) && !item) {
                $('.error',el).hidden = false;
                $('.error',el).textContent = 'Không còn thuốc khác có thể thêm. Hãy sửa số lượng trên dòng đã có.';
            }
        } catch (e) { toast(e.message); }
    }
    $('#add-line',page).onclick = () => edit(null);
    all('[data-edit]',page).forEach(b => b.onclick = () => edit(order.items.find(i => i.id === Number(b.dataset.edit))));
    all('[data-remove]',page).forEach(b => b.onclick = () => {
        const line = order.items.find(i => i.id === Number(b.dataset.remove));
        confirm('Xóa dòng thuốc?', `Bỏ ${esc(line.product_name)} khỏi đơn ${code(id)}?`, 'Xóa dòng', 'order_items/' + line.id, 'DELETE');
    });
}

if ($('#order')) bindDetail(JSON.parse($('#order').textContent));
