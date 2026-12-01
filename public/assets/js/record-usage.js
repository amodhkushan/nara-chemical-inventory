(function () {

// ===== RECORD USAGE / ISSUE SCRIPT =====

const CONTROLLER_PATH = '/apps/inventory/Controllers/UsageController.php';
const { sendAjax, showToast, showErrors, clearErrors } = window.InvUI;
const esc = window.escapeHtml;

const form = document.getElementById('usageForm');
const errorBox = document.getElementById('formErrors');
const btnSave = document.getElementById('btnSave');
const chemSel = document.getElementById('usageChemical');
const batchSel = document.getElementById('usageBatch');
const codeLookup = document.getElementById('codeLookup');
const codeNote = document.getElementById('codeNote');
const balanceEl = document.getElementById('balancePreview');
const qtyUnit = document.getElementById('qtyUnit');
const qty = document.getElementById('usageQty');
const warn = document.getElementById('qtyWarn');
const issuedTo = document.getElementById('issuedTo');
const issuedToUserId = document.getElementById('issuedToUserId');

let stock = {};          // chemical id -> { name, unit, balance, batches[] }
let codeIndex = {};      // chemical code -> { chemical, batch }
let people = {};         // lower-case name -> user id
let today = '';
const fmt = n => (Math.round(n * 100) / 100).toLocaleString();

function option(value, text) {
    const o = document.createElement('option');
    o.value = value;
    o.textContent = text;
    return o;
}

function indexCodes() {
    codeIndex = {};
    const list = document.getElementById('codeList');
    list.innerHTML = '';
    Object.values(stock).forEach(s => s.batches.forEach(b => {
        if (!b.code) return;
        codeIndex[b.code.toUpperCase()] = { chemical: s.id, batch: b.id };
        list.appendChild(option(b.code, s.name + ' — batch ' + b.lot));
    }));
}

function renderRecent(rows) {
    document.getElementById('recentCount').textContent = rows.length + ' entries';
    const body = document.getElementById('recentBody');
    body.innerHTML = rows.length ? '' : '<tr><td colspan="3" class="ps-3 text-muted py-3">No usage recorded yet.</td></tr>';
    rows.forEach(u => body.insertAdjacentHTML('beforeend', `
        <tr>
            <td class="ps-3">
                <div class="fw-bold">${esc(u.chemical_name)}</div>
                <div class="text-muted" style="font-size:0.76rem;">${esc(u.chemical_code || 'Lot ' + u.lot_batch_no)} · ${esc(u.usage_date_fmt)}</div>
            </td>
            <td>${esc(u.issued_by)} <i class="fas fa-arrow-right text-muted" style="font-size:0.7rem;"></i> ${esc(u.issued_to || '—')}</td>
            <td class="text-end pe-3 fw-bold text-danger">−${esc(u.quantity_fmt + ' ' + u.unit)}</td>
        </tr>`));
}

function syncBatches() {
    const s = stock[chemSel.value];
    batchSel.innerHTML = '';
    batchSel.appendChild(option('', 'Automatic (earliest expiry)'));
    codeLookup.value = '';
    if (!s) { balanceEl.textContent = 'Select a chemical'; qtyUnit.textContent = ''; warn.textContent = ''; return; }
    s.batches.forEach(b => {
        const label = (b.code ? b.code + ' — ' : '') + b.lot + ' — ' + fmt(b.balance) + ' ' + (s.unit || '')
            + (b.expiry ? (b.expiry < today ? ' (EXPIRED)' : ' (exp ' + b.expiry + ')') : '');
        batchSel.appendChild(option(b.id, label));
    });
    balanceEl.textContent = s.unit ? fmt(s.balance) + ' ' + s.unit + ' available' : 'No stock recorded';
    qtyUnit.textContent = s.unit ? '(' + s.unit + ')' : '';
    checkQty();
}

function syncCodeFromBatch() {
    const s = stock[chemSel.value];
    const b = s ? s.batches.find(x => String(x.id) === batchSel.value) : null;
    codeLookup.value = b && b.code ? b.code : '';
    codeNote.textContent = b && b.code ? 'Batch ' + b.lot : 'Type a code to pick the chemical and batch, or choose them below.';
}

function checkQty() {
    const s = stock[chemSel.value];
    if (!s) { warn.textContent = ''; return; }
    const b = s.batches.find(x => String(x.id) === batchSel.value);
    const available = b ? b.balance : s.balance;
    const v = parseFloat(qty.value);
    const over = v > available;
    warn.textContent = over ? 'More than the ' + fmt(available) + ' ' + (s.unit || '') + ' available — the system will reject this.' : '';
    warn.className = 'form-text ' + (over ? 'text-danger' : '');
}

// Typing / scanning a chemical code selects the chemical and batch
codeLookup.addEventListener('input', function () {
    const hit = codeIndex[codeLookup.value.trim().toUpperCase()];
    if (!hit) { codeNote.textContent = codeLookup.value.trim() ? 'No batch with stock has this code.' : 'Type a code to pick the chemical and batch, or choose them below.'; return; }
    chemSel.value = String(hit.chemical);
    const typed = codeLookup.value;
    syncBatches();
    batchSel.value = String(hit.batch);
    codeLookup.value = typed.toUpperCase();
    const s = stock[hit.chemical];
    const b = s.batches.find(x => x.id === hit.batch);
    codeNote.textContent = s.name + ' — batch ' + b.lot;
    checkQty();
});

// Issued To: a staff member picked from the list keeps their user id; a typed name is stored as text
issuedTo.addEventListener('input', () => {
    issuedToUserId.value = people[issuedTo.value.trim().toLowerCase()] || '';
});

function fill(d) {
    today = d.today;
    d.stock.forEach(s => {
        stock[s.id] = s;
        chemSel.appendChild(option(s.id, s.name));
    });
    indexCodes();
    d.refCodes.forEach(r => document.getElementById('refList').appendChild(option(r, '')));

    const date = document.getElementById('usageDate');
    date.value = d.today;
    date.max = d.today;

    // Issued By: staff picker (defaults to the signed-in user); Issued To: names from the same list
    const field = document.getElementById('issuedByField');
    const ids = Object.keys(d.users);
    if (ids.length) {
        const sel = document.createElement('select');
        sel.name = 'issued_by_user_id';
        sel.className = 'form-select';
        ids.forEach(id => sel.appendChild(option(id, d.users[id])));
        sel.value = String(d.me.id);
        field.appendChild(sel);
        ids.forEach(id => { people[d.users[id].toLowerCase()] = id; document.getElementById('peopleList').appendChild(option(d.users[id], '')); });
    } else {
        field.innerHTML = `<input type="text" class="form-control" value="${esc(d.me.name)}" disabled>`;
    }
    renderRecent(d.recent);
}

// === SUBMIT ===
form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors(errorBox);
    const payload = Object.fromEntries(new FormData(form).entries());
    btnSave.disabled = true;

    sendAjax(CONTROLLER_PATH, 'save', payload).then(res => {
        btnSave.disabled = false;
        if (res.status === 'success') {
            showToast(res.message, 'success');
            qty.value = '';
            reload();                                   // refresh balances + recent list
        } else {
            showErrors(errorBox, res.errors || res.message || 'Could not save.');
        }
    });
});

chemSel.addEventListener('change', syncBatches);
batchSel.addEventListener('change', () => { syncCodeFromBatch(); checkQty(); });
qty.addEventListener('input', checkQty);

// === LOAD ===
function reload() {
    const keepChem = chemSel.value, keepBatch = batchSel.value;
    return sendAjax(CONTROLLER_PATH, 'getFormData').then(res => {
        if (res.status !== 'success') { showErrors(errorBox, res.message || 'Could not load the form.'); return; }
        const d = res.data;
        stock = {};
        d.stock.forEach(s => { stock[s.id] = s; });
        indexCodes();
        renderRecent(d.recent);
        if (keepChem) {
            chemSel.value = keepChem; syncBatches();
            if (keepBatch && Array.from(batchSel.options).some(o => o.value === keepBatch)) { batchSel.value = keepBatch; syncCodeFromBatch(); }
        }
    });
}

// === INIT ===
sendAjax(CONTROLLER_PATH, 'getFormData').then(res => {
    if (res.status !== 'success') { showErrors(errorBox, res.message || 'Could not load the form.'); return; }
    fill(res.data);
    const pre = parseInt(form.dataset.preselect, 10) || 0;
    if (pre && stock[pre]) chemSel.value = String(pre);
    syncBatches();
});

})();
