(function () {

// ===== CHEMICAL DETAILS SCRIPT =====
// Batch cards (copy code / issue / print label) + one activity timeline.

const INVENTORY_PATH = '/apps/inventory/Controllers/InventoryController.php';
const USAGE_PATH = '/apps/inventory/Controllers/UsageController.php';
const { sendAjax, showToast, expiryBadge, showErrors, clearErrors } = window.InvUI;
const esc = window.escapeHtml;

const hero = document.getElementById('detailHero');
const chemicalId = parseInt(hero.dataset.chemicalId, 10) || 0;
const canWrite = hero.dataset.canWrite === '1';
const institution = hero.dataset.institution || '';

let data = null;                 // last getDetails response
let timelineFilter = 'all';

function showError(message) {
    const box = document.getElementById('detailError');
    box.textContent = message;
    box.classList.remove('d-none');
    hero.classList.add('d-none');
}

// ---------- hero ----------
function renderHero() {
    const c = data.chemical;
    const unit = c.unit || '';
    const title = c.chemical_name + (c.concentration ? ' (' + c.concentration + ')' : '');

    document.getElementById('crumbName').textContent = c.chemical_name;
    document.getElementById('chemTitle').textContent = title;

    let badges = `<span class="inv-badge inv-badge-cat">${esc(c.category_name)}</span>`;
    if (c.stock_state === 'low') badges += '<span class="inv-badge inv-badge-low">Low stock</span>';
    if (c.expiry_state === 'expired') badges += '<span class="inv-badge inv-badge-low"><i class="fas fa-triangle-exclamation"></i> Expired</span>';
    else if (c.expiry_state === 'soon') badges += '<span class="inv-badge inv-badge-soon"><i class="fas fa-hourglass-half"></i> Expiring soon</span>';
    document.getElementById('chemBadges').innerHTML = badges;

    document.getElementById('chemSub').textContent =
        (c.cas_number ? 'CAS ' + c.cas_number + ' · ' : '') + (c.brand_name || 'No brand recorded')
        + (c.abbreviation ? ' · Code prefix ' + c.abbreviation : '');

    document.getElementById('statBalance').textContent = (c.balance_fmt + ' ' + unit).trim();
    document.getElementById('statReceived').textContent = (c.total_received_fmt + ' ' + unit).trim();
    document.getElementById('statUsed').textContent = (c.total_used_fmt + ' ' + unit).trim();
    const exp = document.getElementById('statExpiry');
    exp.textContent = c.nearest_expiry_fmt;
    exp.style.color = (c.expiry_state === 'soon' || c.expiry_state === 'expired') ? 'var(--warning)' : '';

    document.getElementById('statThreshold').textContent = c.threshold_fmt ? (c.threshold_fmt + ' ' + unit).trim() : 'Not set';
    if (c.general_remarks) {
        document.getElementById('remarksBlock').classList.remove('d-none');
        document.getElementById('statRemarks').textContent = c.general_remarks;
    }
}

// ---------- batch cards ----------
function batchCard(r) {
    const received = parseFloat(r.total_received_quantity) || 0;
    const left = parseFloat(r.balance) || 0;
    const pct = received > 0 ? Math.max(0, Math.min(100, (left / received) * 100)) : 0;
    const state = r.is_empty ? 'is-empty' : (r.expiry_state === 'expired' ? 'is-expired' : (r.expiry_state === 'soon' ? 'is-soon' : ''));
    const expiry = r.expiry_state === 'none' ? '<span class="inv-dash">No expiry</span>'
        : (r.is_empty ? `<span class="text-muted">${esc(r.expiry_fmt)}</span>` : expiryBadge(r.expiry_state, r.expiry_fmt));
    const code = r.chemical_code || '—';

    return `
    <div class="col-md-6 col-xl-4">
      <div class="inv-batch-card ${r.is_empty ? 'is-empty' : ''}" data-receipt="${r.receipt_id}">
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div><span class="inv-code">${esc(code)}</span>${r.chemical_code ? `<button type="button" class="inv-copy btn-copy" data-code="${esc(r.chemical_code)}" title="Copy code"><i class="far fa-copy"></i></button>` : ''}
               <div class="inv-batch-meta"><b>Lot</b> ${esc(r.lot_batch_no)}</div></div>
          <div>${expiry}</div>
        </div>

        <div>
          <div class="d-flex justify-content-between align-items-baseline">
            <span class="inv-batch-qty">${r.is_empty ? 'Empty' : esc(r.balance_fmt + ' ' + r.unit)}</span>
            <span class="inv-batch-meta">${esc(r.used_fmt)} used of ${esc(r.received_fmt + ' ' + r.unit)}</span>
          </div>
          <div class="inv-progress ${state === 'is-expired' ? 'is-expired' : state === 'is-soon' ? 'is-soon' : r.is_empty ? 'is-empty' : ''}"><span style="width:${pct.toFixed(1)}%"></span></div>
        </div>

        <div class="inv-batch-meta">
          <div><b>Supplier</b> ${esc(r.supplier_name || '—')}</div>
          <div><b>Received</b> ${esc(r.received_date_fmt)} by ${esc(r.received_by || '—')} · ${esc(r.package_integrity)}</div>
          <div><b>Pack</b> ${esc(r.pack_fmt)}${r.reference_code ? ' · <b>Ref</b> ' + esc(r.reference_code) : ''}</div>
        </div>

        <div class="inv-batch-actions">
          ${canWrite && !r.is_empty ? `<button type="button" class="btn btn-sm btn-primary btn-issue"><i class="fas fa-vial me-1"></i> Issue</button>` : ''}
          ${r.chemical_code ? `<button type="button" class="btn btn-sm btn-outline-secondary btn-label"><i class="fas fa-barcode me-1"></i> Print label</button>` : ''}
        </div>
      </div>
    </div>`;
}

function renderBatches() {
    const showEmpty = document.getElementById('showEmpty').checked;
    const all = data.receipts;
    const active = all.filter(r => !r.is_empty);
    const empty = all.filter(r => r.is_empty);
    // earliest expiry first among batches that still hold stock (the one to use next), then empties by date
    active.sort((a, b) => (a.expiry_date || '9999-12-31').localeCompare(b.expiry_date || '9999-12-31') || a.receipt_id - b.receipt_id);

    const shown = showEmpty ? active.concat(empty) : active;
    document.getElementById('countBatches').textContent = `(${active.length} in stock${empty.length ? ', ' + empty.length + ' empty' : ''})`;
    document.getElementById('emptyCount').textContent = empty.length ? `(${empty.length})` : '';
    document.getElementById('showEmpty').disabled = empty.length === 0;

    const wrap = document.getElementById('batchCards');
    if (!all.length) {
        wrap.innerHTML = '<div class="col-12"><div class="inv-empty-state"><i class="fas fa-inbox"></i>No batches yet.</div></div>';
        return;
    }
    wrap.innerHTML = shown.length ? shown.map(batchCard).join('')
        : '<div class="col-12"><div class="inv-empty-state"><i class="fas fa-box-open"></i>All batches are empty. Switch on “Show empty batches” to see them.</div></div>';
}

// ---------- activity timeline ----------
function timelineEvents() {
    const ev = [];
    data.receipts.forEach(r => ev.push({
        type: 'received', date: r.received_date, id: r.receipt_id, when: r.received_date_fmt,
        title: `<b class="text-success">+${esc(r.received_fmt + ' ' + r.unit)}</b> received`,
        code: r.chemical_code,
        sub: `Batch ${esc(r.lot_batch_no)} · ${esc(r.supplier_name || 'No supplier')} · by ${esc(r.received_by || '—')}`,
        note: r.remarks || ''
    }));
    data.usage.forEach(u => ev.push({
        type: 'issued', date: u.usage_date, id: u.usage_id, when: u.usage_date_fmt,
        title: `<b class="text-danger">−${esc(u.quantity_fmt + ' ' + u.unit)}</b> issued to <b>${esc(u.issued_to || '—')}</b>`,
        code: u.chemical_code,
        sub: `Batch ${esc(u.lot_batch_no)} · issued by ${esc(u.issued_by || '—')}${u.reference_code ? ' · ' + esc(u.reference_code) : ''}`,
        note: u.purpose_remarks || ''
    }));
    ev.sort((a, b) => b.date.localeCompare(a.date) || (a.type === b.type ? b.id - a.id : (a.type === 'issued' ? -1 : 1)));
    return ev;
}

function renderTimeline() {
    const list = document.getElementById('timeline');
    const events = timelineEvents().filter(e => timelineFilter === 'all' || e.type === timelineFilter);
    list.innerHTML = events.length ? '' : '<li><div class="inv-empty-state"><i class="fas fa-clock-rotate-left"></i>Nothing here yet.</div></li>';
    events.forEach(e => list.insertAdjacentHTML('beforeend', `
        <li class="inv-tl-item inv-tl-${e.type}" data-type="${e.type}">
          <span class="inv-tl-icon"><i class="fas ${e.type === 'received' ? 'fa-truck-loading' : 'fa-vial'}"></i></span>
          <div class="inv-tl-body">
            <div class="inv-tl-title">${e.title}${e.code ? ` <span class="inv-code-sm">${esc(e.code)}</span>` : ''}</div>
            <div class="inv-tl-sub">${e.sub}</div>
            ${e.note ? `<div class="inv-tl-note">${esc(e.note)}</div>` : ''}
          </div>
          <div class="inv-tl-date">${esc(e.when)}</div>
        </li>`));
}

function renderAll() {
    renderHero();
    renderBatches();
    renderTimeline();
}

function load() {
    return sendAjax(INVENTORY_PATH, 'getDetails', { chemical_id: chemicalId }).then(res => {
        if (res.status === 'success') {
            data = res.data;
            renderAll();
        } else {
            showError(res.message || 'Could not load this chemical.');
        }
    });
}

// ---------- copy code ----------
function copyCode(code) {
    const done = () => showToast('Copied ' + code, 'success');
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(done, () => showToast('Could not copy the code', 'warning'));
    } else {
        const t = document.createElement('textarea');
        t.value = code; document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); done(); } catch (e) { showToast('Could not copy the code', 'warning'); }
        t.remove();
    }
}

// ---------- print label ----------
let labelBatch = null;
function labelData(r) {
    const c = data.chemical;
    return {
        institution, code: r.chemical_code,
        chemical: c.chemical_name + (c.concentration ? ' (' + c.concentration + ')' : ''),
        lot: r.lot_batch_no, supplier: r.supplier_name, received: r.received_date_fmt,
        expiry: r.expiry_state === 'none' ? '' : r.expiry_fmt, pack: r.pack_fmt
    };
}

function openLabel(receiptId) {
    labelBatch = data.receipts.find(r => r.receipt_id == receiptId);
    if (!labelBatch || !labelBatch.chemical_code) return;
    document.getElementById('labelPreviewBox').innerHTML = window.InvLabel.labelHtml(labelData(labelBatch));
    document.getElementById('labelCopies').value = 1;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('labelModal')).show();
}

function printLabels() {
    if (!labelBatch) return;
    const copies = Math.max(1, Math.min(24, parseInt(document.getElementById('labelCopies').value, 10) || 1));
    const html = window.InvLabel.labelHtml(labelData(labelBatch));

    const area = document.createElement('div');
    area.id = 'labelPrintArea';
    area.style.display = 'none';
    area.innerHTML = html.repeat(copies);
    document.body.appendChild(area);

    const page = document.createElement('style');       // label page size only while printing labels
    page.id = 'labelPageStyle';
    page.textContent = '@page { size: 70mm 40mm; margin: 0; }';
    document.head.appendChild(page);
    document.body.classList.add('printing-label');

    const cleanup = () => {
        document.body.classList.remove('printing-label');
        area.remove(); page.remove();
        window.removeEventListener('afterprint', cleanup);
    };
    window.addEventListener('afterprint', cleanup);
    window.print();
}

// ---------- quick issue ----------
let issueContext = null;
let issueBatch = null;
let issuePeople = {};
const el = id => document.getElementById(id);
const fmt = n => (Math.round(n * 100) / 100).toLocaleString();
function opt(value, text) { const o = document.createElement('option'); o.value = value; o.textContent = text; return o; }

function fillIssueContext(ctx) {
    issueContext = ctx;
    ctx.refCodes.forEach(r => el('issueRefs').appendChild(opt(r, '')));
    const field = el('issueByField');
    field.innerHTML = '';
    const ids = Object.keys(ctx.users);
    if (ids.length) {
        const sel = document.createElement('select');
        sel.id = 'issueBy'; sel.className = 'form-select';
        ids.forEach(id => sel.appendChild(opt(id, ctx.users[id])));
        sel.value = String(ctx.me.id);
        field.appendChild(sel);
        ids.forEach(id => { issuePeople[ctx.users[id].toLowerCase()] = id; el('issuePeople').appendChild(opt(ctx.users[id], '')); });
    } else {
        field.innerHTML = `<input type="text" class="form-control" value="${esc(ctx.me.name)}" disabled>`;
    }
}

function openIssue(receiptId) {
    issueBatch = data.receipts.find(r => r.receipt_id == receiptId);
    if (!issueBatch) return;
    const show = () => {
        const b = issueBatch, unit = b.unit;
        clearErrors(el('issueErrors'));
        el('issueCode').textContent = b.chemical_code || ('Lot ' + b.lot_batch_no);
        el('issueBatchInfo').textContent = `Lot ${b.lot_batch_no} · ${b.balance_fmt} ${unit} remaining`;
        el('issueUnit').textContent = '(' + unit + ')';
        ['issueQty', 'issueTo', 'issueToUserId', 'issueRef', 'issuePurpose'].forEach(id => { el(id).value = ''; });
        el('issueDate').value = issueContext.today; el('issueDate').max = issueContext.today;
        el('issueWarn').textContent = '';
        bootstrap.Modal.getOrCreateInstance(el('issueModal')).show();
    };
    if (issueContext) show();
    else sendAjax(USAGE_PATH, 'getIssueContext').then(res => {
        if (res.status !== 'success') { showToast(res.message || 'Could not open the issue form.', 'danger'); return; }
        fillIssueContext(res.data); show();
    });
}

function wireIssueForm() {
    const form = el('issueForm');
    if (!form) return;

    el('issueQty').addEventListener('input', () => {
        const over = issueBatch && parseFloat(el('issueQty').value) > parseFloat(issueBatch.balance);
        el('issueWarn').textContent = over ? `More than the ${fmt(parseFloat(issueBatch.balance))} ${issueBatch.unit} left in this batch.` : '';
        el('issueWarn').className = 'form-text ' + (over ? 'text-danger' : '');
    });
    el('issueTo').addEventListener('input', () => { el('issueToUserId').value = issuePeople[el('issueTo').value.trim().toLowerCase()] || ''; });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearErrors(el('issueErrors'));
        const by = el('issueBy');
        const payload = {
            chemical_id: chemicalId, receipt_id: issueBatch.receipt_id,
            quantity_used: el('issueQty').value, usage_date: el('issueDate').value,
            issued_to: el('issueTo').value, issued_to_user_id: el('issueToUserId').value,
            reference_code: el('issueRef').value, purpose_remarks: el('issuePurpose').value
        };
        if (by) payload.issued_by_user_id = by.value;
        el('btnIssueSave').disabled = true;

        sendAjax(USAGE_PATH, 'save', payload).then(res => {
            el('btnIssueSave').disabled = false;
            if (res.status === 'success') {
                bootstrap.Modal.getOrCreateInstance(el('issueModal')).hide();
                showToast(res.message, 'success');
                load();                                   // balances, cards and timeline refresh in place
            } else {
                showErrors(el('issueErrors'), res.errors || res.message || 'Could not save.');
            }
        });
    });
}

// ---------- events ----------
document.getElementById('batchCards').addEventListener('click', e => {
    const card = e.target.closest('.inv-batch-card');
    if (!card) return;
    const rid = card.dataset.receipt;
    if (e.target.closest('.btn-copy')) copyCode(e.target.closest('.btn-copy').dataset.code);
    else if (e.target.closest('.btn-issue')) openIssue(rid);
    else if (e.target.closest('.btn-label')) openLabel(rid);
});
document.getElementById('showEmpty').addEventListener('change', () => data && renderBatches());
document.getElementById('timelineFilters').addEventListener('click', e => {
    const b = e.target.closest('button');
    if (!b) return;
    timelineFilter = b.dataset.filter;
    document.querySelectorAll('#timelineFilters button').forEach(x => x.classList.toggle('active', x === b));
    if (data) renderTimeline();
});
document.getElementById('btnPrintLabel').addEventListener('click', printLabels);
wireIssueForm();

// === INIT ===
if (!chemicalId) showError('No chemical selected.');
else load();

})();
