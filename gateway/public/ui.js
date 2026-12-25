export const $ = (selector, root = document) => root.querySelector(selector);
export const all = (selector, root = document) => [...root.querySelectorAll(selector)];
export const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[char]);
export const money = value => Number(value).toLocaleString('vi-VN', {maximumFractionDigits: 2}) + ' ₫';
export const code = id => 'ĐH-' + String(id).padStart(4, '0');
export const searchKey = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').trim();

const paths = {
    chart: 'M3 3v18h18M8 16v-5m5 5V6m5 10v-8',
    arrow: 'M4 12h16m-6-6 6 6-6 6', back: 'M20 12H4m6-6-6 6 6 6',
    orders: 'M8 5H5v16h14V5h-3M8 3h8v4H8zM8 12h8m-8 4h6',
    plusBox: 'M5 3h14q2 0 2 2v14q0 2-2 2H5q-2 0-2-2V5q0-2 2-2ZM7 12h10m-5-5v10',
    plus: 'M5 12h14m-7-7v14', clock: 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2',
    done: 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0m-13 0 3 3 5-6',
    cancel: 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M9 9l6 6m0-6-6 6',
    close: 'M6 6l12 12M6 18 18 6', layers: 'm12 3 10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5',
    pill: 'M4 12.5 12.5 4a5.3 5.3 0 1 1 7.5 7.5L11.5 20A5.3 5.3 0 0 1 4 12.5Zm4.2-4.2 7.5 7.5',
    search: 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
    eye: 'M2 12Q12-3 22 12 12 27 2 12Zm13 0a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
    blind: 'M3 3l18 18M5 6q-2 2-3 6 7 10 15 6M9 5q7-2 13 7l-2 3',
    menu: 'M3 6h18M3 12h18M3 18h18', exit: 'M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5',
    edit: 'M13 6 18 11M3 21l6-1L21 8q1-1 0-2l-3-3q-1-1-2 0L4 15Z',
    trash: 'M3 6H21M9 6V3h6v3M6 6l1 15h10l1-15m-8 4v7m4-7v7',
    refresh: 'M20 10A8 8 0 1 0 19 16M20 4v6h-6', calendar: 'M4 5h16v16H4zM4 10h16M8 3v4m8-4v4',
    user: 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21v-2a8 5 0 0 1 16 0v2',
    server: 'M3 3h18v7H3zM3 14h18v7H3zM7 6.5h1m-1 11h1',
};
export const icon = name => `<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="${paths[name]}"/></svg>`;
export const action = (name, title, data) => `<button class="icon-button ${name}" type="button" title="${title}" aria-label="${title}" ${data}>${icon(name)}</button>`;

let timer;
export function toast(message) {
    clearTimeout(timer);
    $('#toast').textContent = message;
    $('#toast').hidden = false;
    timer = setTimeout(() => $('#toast').hidden = true, 3500);
}

export async function api(path, method = 'GET', data) {
    let response;
    try {
        response = await fetch('/api/' + path, {
            method, headers: {'Content-Type': 'application/json', 'X-PIMS': '1'},
            body: data === undefined ? undefined : JSON.stringify(data)
        });
    } catch {
        throw new Error('Mất kết nối tới cổng PIMS. Hãy kiểm tra lại kết nối.');
    }
    if (response.status === 204) return;
    const result = await response.json();
    if (response.status === 401 && path !== 'login' && path !== 'session') {
        window.dispatchEvent(new Event('expired'));
    }
    if (!response.ok) {
        throw Object.assign(new Error(Object.values(result.errors || {}).flat()[0] || result.message), {status: response.status});
    }
    return result;
}

export function submitForm(form, callback) {
    const error = $('.error', form);
    const button = $('button[type="submit"]', form);
    form.onsubmit = async event => {
        event.preventDefault();
        if (button.disabled) return;
        error.hidden = true;
        button.disabled = true;
        try {
            await callback(new FormData(form));
        } catch (e) {
            error.textContent = e.message;
            error.hidden = false;
        } finally {
            button.disabled = false;
        }
    };
}

export function modal(title, content, button, callback, danger = false) {
    const el = $('#modal');
    el.innerHTML = `<form><div class="heading"><h2>${title}</h2>${action('close','Đóng','data-close')}</div>
        ${content}<p class="error" role="alert" hidden></p>
        <div class="actions end"><button type="button" class="btn" data-close>Quay lại</button>
        <button type="submit" class="btn ${danger ? 'red' : 'primary'}">${button}</button></div></form>`;
    all('[data-close]', el).forEach(b => b.onclick = () => el.close());
    submitForm($('form', el), async data => {
        await callback(data);
        el.close();
    });
    el.showModal();
    return el;
}
