<?php
$selected = (int) old('existing_chemical_id', $preselect);
$unitByChem = [];
foreach ($chemicals as $c) $unitByChem[$c['chemical_id']] = $c['unit_id'] ? (int)$c['unit_id'] : null;
?>
<div class="co-page-header">
  <div class="co-page-title">Add / Receive Chemical</div>
  <p class="co-page-subtitle">Create a new chemical record, or log a new batch against an existing one.</p>
</div>

<form method="post" action="<?= e(url('receive')) ?>" class="row g-4" autocomplete="off">
  <?= csrf_field() ?>
  <div class="col-lg-8">

    <div class="co-form-card mb-4">
      <div class="card-header">
        <h5><i class="fas fa-flask me-2 text-primary"></i>1. Choose the Chemical</h5>
        <p>Link this receipt to an existing chemical, or register a new one below.</p>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label">Existing chemical</label>
            <select class="form-select" id="existingChemical" name="existing_chemical_id">
              <option value="">— New chemical (register below) —</option>
              <?php foreach ($chemicals as $c): ?>
                <option value="<?= (int)$c['chemical_id'] ?>" <?= $selected === (int)$c['chemical_id'] ? 'selected' : '' ?>>
                  <?= e($c['chemical_name'] . ($c['concentration'] ? ' (' . $c['concentration'] . ')' : '') . ($c['brand_name'] ? ' – ' . $c['brand_name'] : '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Selecting an existing chemical skips the master-record fields — you'll only fill in the receipt.</div>
          </div>
          <div class="col-md-5 d-flex align-items-end">
            <span class="text-muted small"><i class="fas fa-circle-info me-1"></i> Multiple receipts of the same chemical are linked, not duplicated.</span>
          </div>
        </div>
      </div>
    </div>

    <div class="co-form-card mb-4" id="masterRecordSection">
      <div class="card-header">
        <h5><i class="fas fa-id-card me-2 text-primary"></i>2. Chemical Master Record</h5>
        <p>Only required when registering a chemical for the first time.</p>
      </div>
      <div class="card-body"><?php $m = []; require APP_ROOT . '/Views/partials/master-fields.php'; ?></div>
    </div>

    <div class="co-form-card mb-4">
      <div class="card-header">
        <h5><i class="fas fa-truck-loading me-2 text-primary"></i>3. Receiving Details</h5>
        <p>Captured directly from the manual receiving register.</p>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Batch / Lot Number <span class="text-danger">*</span></label>
            <input type="text" name="lot_batch_no" maxlength="100" required class="form-control" placeholder="e.g. ACE-002" value="<?= e(old('lot_batch_no')) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Date Received <span class="text-danger">*</span></label>
            <input type="date" name="received_date" required max="<?= e(today()) ?>" class="form-control" value="<?= e(old('received_date', today())) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Package Integrity</label>
            <select name="package_integrity" class="form-select">
              <?php foreach ($integrity as $i): ?><option <?= old('package_integrity', 'Good') === $i ? 'selected' : '' ?>><?= e($i) ?></option><?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Unit Pack Size <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0.01" name="unit_pack_size" id="packSize" required class="form-control" placeholder="e.g. 2.5" value="<?= e(old('unit_pack_size')) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Unit <span class="text-danger">*</span></label>
            <select name="unit_id" id="unitSelect" class="form-select" required>
              <option value="">Select unit</option>
              <?php $selUnit = (int) old('unit_id'); foreach ($units as $u): ?>
                <option value="<?= (int)$u['unit_id'] ?>" <?= $selUnit === (int)$u['unit_id'] ? 'selected' : '' ?>><?= e($u['abbreviation']) ?> — <?= e($u['unit_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text" id="unitNote"></div>
          </div>
          <div class="col-md-4">
            <label class="form-label">Number of Packs <span class="text-danger">*</span></label>
            <input type="number" step="1" min="1" name="number_of_packs" id="packCount" required class="form-control" placeholder="e.g. 2" value="<?= e(old('number_of_packs', '1')) ?>">
          </div>
          <div class="col-12">
            <div class="co-balance-strip d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-bold text-uppercase" style="letter-spacing:0.4px;">Total Received Quantity</div>
                <div class="co-balance-value" id="totalPreview">—</div>
              </div>
              <i class="fas fa-calculator text-primary" style="font-size:1.4rem;opacity:0.4;"></i>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control" value="<?= e(old('expiry_date')) ?>">
            <div class="form-text">Leave blank if the chemical does not expire.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Supplier</label>
            <select name="supplier_id" class="form-select">
              <option value="">— Not specified —</option>
              <?php foreach ($suppliers as $s): ?>
                <option value="<?= (int)$s['supplier_id'] ?>" <?= (int) old('supplier_id') === (int)$s['supplier_id'] ? 'selected' : '' ?>><?= e($s['supplier_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (Auth::can('manage')): ?><div class="form-text"><a href="<?= e(url('suppliers')) ?>">Manage suppliers</a></div><?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Laboratory Code / Reference</label>
            <input type="text" name="reference_code" maxlength="50" list="refList" class="form-control" placeholder="e.g. LAB-001" value="<?= e(old('reference_code')) ?>">
            <datalist id="refList"><?php foreach ($refCodes as $rc): ?><option value="<?= e($rc) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="col-md-6">
            <label class="form-label">Received By</label>
            <?php if ($users): $selBy = (int) old('received_by_user_id', $user['id']); ?>
              <select name="received_by_user_id" class="form-select">
                <?php foreach ($users as $uid => $uname): ?><option value="<?= (int)$uid ?>" <?= $selBy === (int)$uid ? 'selected' : '' ?>><?= e($uname) ?></option><?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="text" class="form-control" value="<?= e($user['name']) ?>" disabled>
              <div class="form-text">Recorded as the signed-in user.</div>
            <?php endif; ?>
          </div>
          <div class="col-12">
            <label class="form-label">Remarks</label>
            <input type="text" name="remarks" class="form-control" placeholder="e.g. Package intact" value="<?= e(old('remarks')) ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
      <a href="<?= e(url('/')) ?>" class="btn btn-outline-secondary px-4">Cancel</a>
      <button type="submit" class="btn btn-primary px-4"><i class="fas fa-check me-1"></i> Save Receipt</button>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card shadow-sm border-0 rounded-3">
      <div class="card-header bg-white border-bottom py-3">
        <h5 class="mb-0 fw-bold" style="font-size: 1.05rem;"><i class="fas fa-clock-rotate-left me-2 text-primary"></i>Recent Receipts</h5>
      </div>
      <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-borderless align-middle mb-0" style="font-size: 0.85rem;"><tbody>
          <?php if (!$recent): ?><tr><td class="ps-3 text-muted py-3">Nothing received yet.</td></tr><?php endif; ?>
          <?php foreach ($recent as $r): ?>
            <tr>
              <td class="ps-3">
                <div class="fw-bold"><?= e($r['chemical_name']) ?></div>
                <div class="text-muted" style="font-size:0.78rem;">Batch <?= e($r['lot_batch_no']) ?> · <?= e(fmt_date($r['received_date'], 'd M')) ?></div>
              </td>
              <td class="text-end pe-3 fw-bold text-success"><?= e(fmt_qty($r['total_received_quantity']) . ' ' . $r['unit']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody></table>
      </div></div>
    </div>

    <div class="mt-4 co-balance-strip">
      <div class="d-flex align-items-center gap-2 mb-1">
        <i class="fas fa-circle-info text-primary"></i>
        <span class="fw-bold text-primary" style="font-size:0.85rem;">How receiving works</span>
      </div>
      <p class="mb-0 small text-muted">Each receipt is stored against its chemical as a separate batch. The current balance is calculated automatically — it is never typed in. A chemical is always tracked in one unit.</p>
    </div>
  </div>
</form>

<script>
const unitByChemical = <?= json_encode($unitByChem) ?>;
const existing = document.getElementById('existingChemical');
const master   = document.getElementById('masterRecordSection');
const unitSel  = document.getElementById('unitSelect');
const unitNote = document.getElementById('unitNote');
const packSize = document.getElementById('packSize');
const packCnt  = document.getElementById('packCount');
const total    = document.getElementById('totalPreview');

function syncChemical() {
  const id = existing.value;
  master.style.display = id ? 'none' : 'block';
  const locked = id ? unitByChemical[id] : null;
  unitNote.textContent = '';
  Array.from(unitSel.options).forEach(o => { o.disabled = !!locked && o.value && Number(o.value) !== locked; });
  if (locked) { unitSel.value = String(locked); unitNote.textContent = 'Locked to the unit this chemical is already tracked in.'; }
  syncTotal();
}
function syncTotal() {
  const q = parseFloat(packSize.value), n = parseInt(packCnt.value, 10);
  const u = unitSel.selectedOptions[0] && unitSel.value ? unitSel.selectedOptions[0].textContent.split(' ')[0] : '';
  total.textContent = (q > 0 && n > 0) ? (Math.round(q * n * 100) / 100).toLocaleString() + ' ' + u : '—';
}
existing.addEventListener('change', syncChemical);
[packSize, packCnt, unitSel].forEach(el => el.addEventListener('input', syncTotal));
syncChemical();
</script>
