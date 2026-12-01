(function () {

// ===== RECEIVE CHEMICAL SCRIPT =====

const CONTROLLER_PATH = '/apps/inventory/Controllers/ReceiveController.php';
const { sendAjax, showToast, pageUrl, showErrors, clearErrors, suggestAbbreviation, debounce } = window.InvUI;
const esc = window.escapeHtml;

const form = document.getElementById('receiveForm');
const errorBox = document.getElementById('formErrors');
const btnSave = document.getElementById('btnSave');
const existing = document.getElementById('existingChemical');
const master = document.getElementById('masterRecordSection');
const unitSel = document.getElementById('unitSelect');
const unitNote = document.getElementById('unitNote');
const measureType = document.getElementById('measureType');
const packSize = document.getElementById('packSize');
const packCnt = document.getElementById('packCount');
const total = document.getElementById('totalPreview');
const nameInput = form.elements['chemical_name'];
const abbrInput = document.getElementById('abbreviationInput');
const sectionSel = document.getElementById('sectionSelect');
const codePreview = document.getElementById('codePreview');

let unitByChemical = {};          // chemical id -> unit id it is tracked in
let abbrByChemical = {};          // chemical id -> abbreviation used in its codes
let unitInfo = {};                // unit id -> {abbr, type}
let abbrTouched = false;          // true once staff typed their own abbreviation
let lockedUnit = null;            // unit id an existing chemical is already tracked in

function option(value, text) {
    const o = document.createElement('option');
    o.value = value;
    o.textContent = text;
    return o;
}

function fillLists(d) {
    d.chemicals.forEach(c => {
        const label = c.name + (c.conc ? ' (' + c.conc + ')' : '') + (c.brand ? ' – ' + c.brand : '');
        existing.appendChild(option(c.id, label));
        unitByChemical[c.id] = c.unit_id;
        abbrByChemical[c.id] = c.abbr;
    });
    d.categories.forEach(k => document.getElementById('categorySelect').appendChild(option(k.category_id, k.category_name)));
    d.brands.forEach(b => document.getElementById('brandList').appendChild(option(b, '')));
    d.units.forEach(u => {
        const o = option(u.unit_id, u.abbreviation + ' — ' + u.unit_name);
        o.dataset.type = u.unit_type;
        unitSel.appendChild(o);
        unitInfo[u.unit_id] = { abbr: u.abbreviation, type: u.unit_type };
    });
    d.integrity.forEach(i => document.getElementById('integritySelect').appendChild(option(i, i)));
    d.suppliers.forEach(s => document.getElementById('supplierSelect').appendChild(option(s.supplier_id, s.supplier_name)));
    d.refCodes.forEach(r => document.getElementById('refList').appendChild(option(r, '')));

    Object.keys(d.sections).forEach(code => sectionSel.appendChild(option(code, code + ' — ' + d.sections[code])));
    sectionSel.value = d.defaultSection;
    if (Object.keys(d.sections).length > 1) document.getElementById('sectionWrap').classList.remove('d-none');

    const date = document.getElementById('receivedDate');
    date.value = d.today;
    date.max = d.today;

    // Received by: a picker when identity users are available, otherwise the signed-in user
    const field = document.getElementById('receivedByField');
    const ids = Object.keys(d.users);
    if (ids.length) {
        const sel = document.createElement('select');
        sel.name = 'received_by_user_id';
        sel.className = 'form-select';
        ids.forEach(id => sel.appendChild(option(id, d.users[id])));
        sel.value = String(d.me.id);
        field.appendChild(sel);
    } else {
        field.innerHTML = `<input type="text" class="form-control" value="${esc(d.me.name)}" disabled>
                           <div class="form-text">Recorded as the signed-in user.</div>`;
    }

    renderRecent(d.recent);
    filterUnits();
}

function renderRecent(rows) {
    const body = document.getElementById('recentBody');
    body.innerHTML = rows.length ? '' : '<tr><td class="ps-3 text-muted py-3">Nothing received yet.</td></tr>';
    rows.forEach(r => body.insertAdjacentHTML('beforeend', `
        <tr>
            <td class="ps-3">
                <div class="fw-bold">${esc(r.chemical_name)}</div>
                <div class="text-muted" style="font-size:0.78rem;">${esc(r.chemical_code || '')} · Batch ${esc(r.lot_batch_no)} · ${esc(r.received_date_fmt)}</div>
            </td>
            <td class="text-end pe-3 fw-bold text-success">${esc(r.quantity_fmt + ' ' + r.unit)}</td>
        </tr>`));
}

// Only the units of the chosen measure (volume or weight) can be picked
function filterUnits() {
    const type = measureType.value;
    Array.from(unitSel.options).forEach(o => {
        if (!o.value) return;
        const wrongType = o.dataset.type !== type;
        o.hidden = wrongType;
        o.disabled = wrongType || (lockedUnit !== null && Number(o.value) !== lockedUnit);
        if (o.disabled && o.selected) unitSel.value = '';
    });
}

function syncChemical() {
    const id = existing.value;
    master.style.display = id ? 'none' : 'block';
    lockedUnit = id && unitByChemical[id] ? unitByChemical[id] : null;
    unitNote.textContent = '';
    if (lockedUnit !== null) {
        measureType.value = unitInfo[lockedUnit].type;   // same measure + unit the chemical is already tracked in
        unitNote.textContent = 'Locked to the unit this chemical is already tracked in (' + unitInfo[lockedUnit].abbr + ').';
    }
    measureType.disabled = lockedUnit !== null;
    filterUnits();
    if (lockedUnit !== null) unitSel.value = String(lockedUnit);
    syncTotal();
    refreshCode();
}

function syncTotal() {
    const s = parseFloat(packSize.value), n = parseInt(packCnt.value, 10);
    const abbr = unitInfo[unitSel.value] ? unitInfo[unitSel.value].abbr : '';
    total.textContent = (s > 0 && n > 0)
        ? (Math.round(s * n * 100) / 100).toLocaleString() + ' ' + abbr
        : '—';
}

// === CHEMICAL CODE PREVIEW (not reserved - the number is taken when the receipt is saved) ===
let codeRequest = 0;
const refreshCode = debounce(function () {
    const ticket = ++codeRequest;
    sendAjax(CONTROLLER_PATH, 'previewCode', {
        existing_chemical_id: existing.value,
        abbreviation: abbrInput.value.trim(),
        chemical_name: nameInput.value.trim(),
        lab_section: sectionSel.value
    }).then(res => {
        if (ticket !== codeRequest) return;                  // a newer request is already on its way
        codePreview.textContent = (res.status === 'success' && res.data.code) ? res.data.code : '—';
    });
}, 350);

nameInput.addEventListener('input', () => {
    if (!abbrTouched) abbrInput.value = suggestAbbreviation(nameInput.value);
    refreshCode();
});
abbrInput.addEventListener('input', () => { abbrTouched = abbrInput.value.trim() !== ''; abbrInput.value = abbrInput.value.toUpperCase(); refreshCode(); });
sectionSel.addEventListener('change', refreshCode);

// === SUBMIT ===
form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors(errorBox);
    measureType.disabled = false;                            // (not sent anyway - it has no name)
    const payload = Object.fromEntries(new FormData(form).entries());
    btnSave.disabled = true;

    sendAjax(CONTROLLER_PATH, 'save', payload).then(res => {
        btnSave.disabled = false;
        if (res.status === 'success') {
            showToast(res.message, 'success');
            setTimeout(() => { window.location.href = pageUrl('chemical-details', { id: res.chemical_id }); }, 1200);
        } else {
            showErrors(errorBox, res.errors || res.message || 'Could not save.');
        }
    });
});

existing.addEventListener('change', syncChemical);
measureType.addEventListener('change', filterUnits);
unitSel.addEventListener('change', syncTotal);
packSize.addEventListener('input', syncTotal);
packCnt.addEventListener('input', syncTotal);

// === INIT ===
sendAjax(CONTROLLER_PATH, 'getFormData').then(res => {
    if (res.status !== 'success') { showErrors(errorBox, res.message || 'Could not load the form.'); return; }
    fillLists(res.data);
    const pre = parseInt(form.dataset.preselect, 10) || 0;
    if (pre && unitByChemical.hasOwnProperty(pre)) existing.value = String(pre);
    syncChemical();
});

})();
