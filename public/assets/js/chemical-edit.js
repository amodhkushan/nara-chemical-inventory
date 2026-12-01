(function () {

// ===== EDIT CHEMICAL SCRIPT =====

const CONTROLLER_PATH = '/apps/inventory/Controllers/InventoryController.php';
const { sendAjax, showToast, pageUrl, showErrors, clearErrors } = window.InvUI;
const abbr = () => document.getElementById('abbreviationInput');

const form = document.getElementById('editForm');
const errorBox = document.getElementById('formErrors');
const btnSave = document.getElementById('btnSave');
const chemicalId = parseInt(form.dataset.chemicalId, 10) || 0;

function fill(data) {
    const c = data.chemical;
    document.getElementById('crumbName').textContent = c.chemical_name;

    const cat = form.elements['category_id'];
    data.categories.forEach(k => {
        const o = document.createElement('option');
        o.value = k.category_id;
        o.textContent = k.category_name;
        cat.appendChild(o);
    });
    const dl = document.getElementById('brandList');
    data.brands.forEach(b => { const o = document.createElement('option'); o.value = b; dl.appendChild(o); });

    form.elements['chemical_name'].value = c.chemical_name || '';
    cat.value = c.category_id;
    form.elements['abbreviation'].value = c.abbreviation || window.InvUI.suggestAbbreviation(c.chemical_name);
    form.elements['cas_number'].value = c.cas_number || '';
    form.elements['brand_name'].value = c.brand_name || '';
    form.elements['concentration'].value = c.concentration || '';
    form.elements['minimum_stock_threshold'].value = c.threshold_fmt ? c.threshold_fmt.replace(/,/g, '') : '';
    form.elements['general_remarks'].value = c.general_remarks || '';
}

form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors(errorBox);
    const payload = Object.fromEntries(new FormData(form).entries());
    payload.chemical_id = chemicalId;
    btnSave.disabled = true;

    sendAjax(CONTROLLER_PATH, 'update', payload).then(res => {
        btnSave.disabled = false;
        if (res.status === 'success') {
            showToast(res.message, 'success');
            setTimeout(() => { window.location.href = pageUrl('chemical-details', { id: chemicalId }); }, 700);
        } else {
            showErrors(errorBox, res.errors || res.message || 'Could not save.');
        }
    });
});

// === INIT ===
sendAjax(CONTROLLER_PATH, 'getEditData', { chemical_id: chemicalId }).then(res => {
    if (res.status === 'success') fill(res.data);
    else showErrors(errorBox, res.message || 'Could not load this chemical.');
});

})();
