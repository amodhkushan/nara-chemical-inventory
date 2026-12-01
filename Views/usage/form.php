<?php $selected = (int) old('chemical_id', $preselect); ?>
<div class="co-page-header">
  <div class="co-page-title">Record Chemical Usage</div>
  <p class="co-page-subtitle">Log chemical taken from inventory for laboratory work.</p>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <form method="post" action="<?= e(url('usage')) ?>" class="co-form-card" autocomplete="off">
      <?= csrf_field() ?>
      <div class="card-header">
        <h5><i class="fas fa-vial me-2 text-primary"></i>Usage Details</h5>
        <p>The current balance updates automatically once this is saved.</p>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">Chemical <span class="text-danger">*</span></label>
            <select class="form-select" id="usageChemical" name="chemical_id" required>
              <option value="">Select chemical</option>
              <?php foreach ($chemicals as $c): ?>
                <option value="<?= (int)$c['chemical_id'] ?>" <?= $selected === (int)$c['chemical_id'] ? 'selected' : '' ?>>
                  <?= e($c['chemical_name'] . ($c['concentration'] ? ' (' . $c['concentration'] . ')' : '')) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Batch / Lot No.</label>
            <select class="form-select" id="usageBatch" name="receipt_id">
              <option value="">Automatic (earliest expiry)</option>
            </select>
          </div>

          <div class="col-12">
            <div class="co-balance-strip d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-bold text-uppercase" style="letter-spacing:0.4px;">Current Balance</div>
                <div class="co-balance-value" id="balancePreview">Select a chemical</div>
              </div>
              <i class="fas fa-database text-primary" style="font-size:1.4rem;opacity:0.4;"></i>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Quantity Used <span class="text-danger">*</span> <span class="text-muted fw-normal" id="qtyUnit"></span></label>
            <input type="number" step="0.01" min="0.01" name="quantity_used" id="usageQty" required class="form-control" placeholder="0.00" value="<?= e(old('quantity_used')) ?>">
            <div class="form-text" id="qtyWarn"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Date of Use <span class="text-danger">*</span></label>
            <input type="date" name="usage_date" required max="<?= e(today()) ?>" class="form-control" value="<?= e(old('usage_date', today())) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Used By <span class="text-danger">*</span></label>
            <?php if ($users): $selBy = (int) old('used_by_user_id', $user['id']); ?>
              <select name="used_by_user_id" class="form-select">
                <?php foreach ($users as $uid => $uname): ?><option value="<?= (int)$uid ?>" <?= $selBy === (int)$uid ? 'selected' : '' ?>><?= e($uname) ?></option><?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="text" class="form-control" value="<?= e($user['name']) ?>" disabled>
              <div class="form-text">Recorded as the signed-in user.</div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label class="form-label">Lab Code / Reference</label>
            <input type="text" name="reference_code" maxlength="50" list="refList" class="form-control" placeholder="e.g. LR-3301" value="<?= e(old('reference_code')) ?>">
            <datalist id="refList"><?php foreach ($refCodes as $rc): ?><option value="<?= e($rc) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="col-12">
            <label class="form-label">Purpose / Remarks</label>
            <textarea name="purpose_remarks" class="form-control" rows="2" placeholder="e.g. Titration standardisation"><?= e(old('purpose_remarks')) ?></textarea>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
          <a href="<?= e(url('/')) ?>" class="btn btn-outline-secondary px-4">Cancel</a>
          <button type="submit" class="btn btn-primary px-4"><i class="fas fa-check me-1"></i> Save Usage Record</button>
        </div>
      </div>
    </form>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm border-0 rounded-3">
      <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold" style="font-size: 1.05rem;"><i class="fas fa-clipboard-list me-2 text-primary"></i>Recent Usage</h5>
        <span class="badge co-badge co-badge-cat"><?= count($recent) ?> entries</span>
      </div>
      <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover table-borderless align-middle mb-0" style="font-size: 0.85rem;">
          <thead class="bg-light text-muted"><tr>
            <th class="ps-3 fw-semibold">Chemical</th><th class="fw-semibold">Used By</th><th class="pe-3 text-end fw-semibold">Qty</th>
          </tr></thead>
          <tbody>
          <?php if (!$recent): ?><tr><td colspan="3" class="ps-3 text-muted py-3">No usage recorded yet.</td></tr><?php endif; ?>
          <?php foreach ($recent as $u): ?>
            <tr>
              <td class="ps-3">
                <div class="fw-bold"><?= e($u['chemical_name']) ?></div>
                <div class="text-muted" style="font-size:0.76rem;"><?= e(fmt_date($u['usage_date'])) ?> · <?= e($u['reference_code'] ?? 'Lot ' . $u['lot_batch_no']) ?></div>
              </td>
              <td><?= e($names[(int)$u['used_by_user_id']] ?? '') ?></td>
              <td class="text-end pe-3 fw-bold text-danger">−<?= e(fmt_qty($u['quantity_used']) . ' ' . $u['unit']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div></div>
    </div>
  </div>
</div>

<script>
const stock = <?= json_encode($stock) ?>;
const wantedBatch = <?= (int) old('receipt_id', 0) ?>;
const chemSel = document.getElementById('usageChemical');
const batchSel = document.getElementById('usageBatch');
const balanceEl = document.getElementById('balancePreview');
const qtyUnit = document.getElementById('qtyUnit');
const qty = document.getElementById('usageQty');
const warn = document.getElementById('qtyWarn');
const fmt = n => (Math.round(n * 100) / 100).toLocaleString();
let available = null;

function sync() {
  const s = stock[chemSel.value];
  batchSel.innerHTML = '<option value="">Automatic (earliest expiry)</option>';
  if (!s) { balanceEl.textContent = 'Select a chemical'; qtyUnit.textContent = ''; available = null; return; }
  const today = new Date().toISOString().slice(0, 10);
  s.batches.forEach(b => {
    const o = document.createElement('option');
    o.value = b.id;
    o.textContent = b.lot + ' — ' + fmt(b.balance) + ' ' + (s.unit || '') + (b.expiry ? (b.expiry < today ? ' (EXPIRED)' : ' (exp ' + b.expiry + ')') : '');
    if (b.id === wantedBatch) o.selected = true;
    batchSel.appendChild(o);
  });
  balanceEl.textContent = s.unit ? fmt(s.balance) + ' ' + s.unit + ' available' : 'No stock recorded';
  qtyUnit.textContent = s.unit ? '(' + s.unit + ')' : '';
  checkQty();
}
function checkQty() {
  const s = stock[chemSel.value]; if (!s) { warn.textContent = ''; return; }
  const b = s.batches.find(x => String(x.id) === batchSel.value);
  available = b ? b.balance : s.balance;
  const v = parseFloat(qty.value);
  warn.textContent = (v > available) ? 'More than the ' + fmt(available) + ' ' + (s.unit || '') + ' available — the system will reject this.' : '';
  warn.className = 'form-text ' + (v > available ? 'text-danger' : '');
}
chemSel.addEventListener('change', sync);
batchSel.addEventListener('change', checkQty);
qty.addEventListener('input', checkQty);
sync();
</script>
