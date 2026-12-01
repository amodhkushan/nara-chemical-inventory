/**
 * Shared helpers for the Chemical Inventory pages (the LIMS repeats these in every page script;
 * kept here once so the page scripts stay short).
 *
 *   InvUI.sendAjax('/apps/inventory/Controllers/XController.php', 'fetchAll', {search: 'x'}) -> Promise<json>
 *   InvUI.showToast('Saved', 'success')
 *   InvUI.stockBadge(chemical) / InvUI.expiryBadge(state, text)
 */
window.InvUI = (function () {
    const esc = (v) => window.escapeHtml(v);

    function csrf() {
        const el = document.getElementById('csrf_token');
        return el ? el.value : '';
    }

    function sendAjax(controllerPath, action, data) {
        return fetch(controllerPath, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            credentials: 'same-origin',
            body: new URLSearchParams({ action, csrf_token: csrf(), ...(data || {}) })
        })
            .then((res) => res.json())
            .then((res) => {
                // checkSessionTimeout() answers {success:false, timeout:true} when the session expired
                if (res && res.timeout) { window.location.href = '/login?timeout=1'; }
                return res;
            })
            .catch(() => ({ status: 'error', message: 'Network error!' }));
    }

    function showToast(message, type = 'success') {
        let container = document.getElementById('toastContainer');
        if (!container) {
            const wrap = document.createElement('div');
            wrap.className = 'position-fixed bottom-0 end-0 p-3';
            wrap.style.zIndex = 9999;
            container = document.createElement('div');
            container.id = 'toastContainer';
            wrap.appendChild(container);
            document.body.appendChild(wrap);
        }
        const colors = { success: 'bg-success text-white', warning: 'bg-warning text-dark', danger: 'bg-danger text-white', error: 'bg-danger text-white' };
        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center ${colors[type] || colors.success} border-0 mb-2`;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');
        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${esc(message)}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
        container.appendChild(toastEl);
        const toast = new bootstrap.Toast(toastEl, { delay: type === 'success' ? 3000 : 6000 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    }

    /** Stock badge (LIMS-style outlined badge); the text is the server-formatted balance. */
    function stockBadge(c) {
        if (!c.unit) return '<span class="inv-badge inv-badge-muted">No stock</span>';
        const low = c.stock_state === 'low' || c.stock_state === 'out';
        return `<span class="inv-badge ${low ? 'inv-badge-low' : 'inv-badge-ok'}">${esc(c.balance_fmt)} ${esc(c.unit)}</span>`;
    }

    function expiryBadge(state, text) {
        switch (state) {
            case 'none':    return '<span class="inv-dash">—</span>';
            case 'expired': return `<span class="inv-badge inv-badge-low"><i class="fas fa-triangle-exclamation"></i> Expired ${esc(text)}</span>`;
            case 'soon':    return `<span class="inv-badge inv-badge-soon"><i class="fas fa-hourglass-half"></i> ${esc(text)}</span>`;
            default:        return `<span>${esc(text)}</span>`;
        }
    }

    function pageUrl(page, params) {
        const q = new URLSearchParams({ page, ...(params || {}) });
        return '/inventory?' + q.toString();
    }

    /** Same rule as StockHelper::suggestAbbreviation(): Acetone -> ACT, Ethanol -> ETH. */
    function suggestAbbreviation(name) {
        const words = (name || '').trim().split(/[^A-Za-z0-9]+/).filter(Boolean);
        if (!words.length) return '';
        const first = words[0].toUpperCase();
        let out = first[0];
        const rest = first.slice(1).split('');
        rest.forEach((ch) => { if (out.length < 3 && 'AEIOU'.indexOf(ch) === -1) out += ch; });
        for (let w = 1; w < words.length && out.length < 3; w++) out += words[w][0].toUpperCase();
        rest.forEach((ch) => { if (out.length < 3 && 'AEIOU'.indexOf(ch) !== -1) out += ch; });
        return out.length >= 2 ? out : out.padEnd(2, 'X');
    }

    function debounce(fn, ms) {
        let t;
        return function (...a) { clearTimeout(t); t = setTimeout(() => fn.apply(this, a), ms); };
    }

    /** Show server/validation messages inside a .inv-form-errors box. */
    function showErrors(box, messages) {
        if (!box) return;
        const list = Array.isArray(messages) ? messages : [messages];
        box.innerHTML = '<ul class="mb-0 ps-3">' + list.map((m) => `<li>${esc(m)}</li>`).join('') + '</ul>';
        box.style.display = 'block';
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    function clearErrors(box) { if (box) { box.style.display = 'none'; box.innerHTML = ''; } }

    return { sendAjax, showToast, stockBadge, expiryBadge, pageUrl, debounce, showErrors, clearErrors, suggestAbbreviation, esc };
})();
