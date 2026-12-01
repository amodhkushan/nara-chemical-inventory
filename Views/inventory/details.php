<?php
$stock = stock_state((float)$chem['balance'], (float)$chem['minimum_stock_threshold']);
$exp   = expiry_state($chem['nearest_expiry']);
$unit  = $chem['unit'] ?? '';
$title = $chem['chemical_name'] . ($chem['concentration'] ? ' (' . $chem['concentration'] . ')' : '');
?>
<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb" style="font-size:0.85rem;">
    <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>" class="text-decoration-none">Inventory</a></li>
    <li class="breadcrumb-item active text-muted"><?= e($chem['chemical_name']) ?></li>
  </ol>
</nav>

<div class="co-detail-hero mb-4">
  <div class="d-flex justify-content-between flex-wrap gap-3">
    <div class="d-flex gap-3">
      <div class="co-detail-icon"><i class="fas fa-flask"></i></div>
      <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h4 class="fw-bold mb-0"><?= e($title) ?></h4>
          <span class="co-badge co-badge-cat"><?= e($chem['category_name']) ?></span>
          <?php if ($stock === 'low'): ?><span class="co-badge co-stock-low"><span class="co-dot co-dot-low"></span> Low stock</span><?php endif; ?>
          <?php if ($exp === 'expired'): ?><span class="co-badge co-expiry-expired"><i class="fas fa-triangle-exclamation"></i> Expired</span>
          <?php elseif ($exp === 'soon'): ?><span class="co-badge co-expiry-soon"><i class="fas fa-hourglass-half"></i> Expiring soon</span><?php endif; ?>
        </div>
        <div class="text-muted small mt-1">
          <?= $chem['cas_number'] ? 'CAS ' . e($chem['cas_number']) . ' · ' : '' ?><?= e($chem['brand_name'] ?? 'No brand recorded') ?>
        </div>
      </div>
    </div>
    <div class="d-flex gap-2 align-self-start">
      <?php if (Auth::can('manage')): ?>
        <a href="<?= e(url("chemicals/{$chem['chemical_id']}/edit")) ?>" class="btn btn-outline-secondary btn-sm"><i class="fas fa-pen me-1"></i> Edit</a>
      <?php endif; ?>
      <?php if (Auth::can('write')): ?>
        <a href="<?= e(url('receive?chemical_id=' . $chem['chemical_id'])) ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-truck-loading me-1"></i> Receive More</a>
        <a href="<?= e(url('usage?chemical_id=' . $chem['chemical_id'])) ?>" class="btn btn-primary btn-sm"><i class="fas fa-vial me-1"></i> Record Usage</a>
      <?php endif; ?>
    </div>
  </div>

  <hr class="my-4">

  <div class="row">
    <div class="col-6 col-md-3 co-stat border-end">
      <div class="co-stat-value text-primary"><?= e(fmt_qty($chem['balance']) . ' ' . $unit) ?></div>
      <div class="co-stat-label">Current Balance</div>
    </div>
    <div class="col-6 col-md-3 co-stat border-end">
      <div class="co-stat-value text-success"><?= e(fmt_qty($chem['total_received']) . ' ' . $unit) ?></div>
      <div class="co-stat-label">Total Received</div>
    </div>
    <div class="col-6 col-md-3 co-stat border-end">
      <div class="co-stat-value text-danger"><?= e(fmt_qty($chem['total_used']) . ' ' . $unit) ?></div>
      <div class="co-stat-label">Total Used</div>
    </div>
    <div class="col-6 col-md-3 co-stat">
      <div class="co-stat-value" style="<?= in_array($exp, ['soon', 'expired'], true) ? 'color:var(--warning)' : '' ?>"><?= e(fmt_date($chem['nearest_expiry'])) ?></div>
      <div class="co-stat-label">Nearest Expiry</div>
    </div>
  </div>

  <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-4">
    <div><span class="text-muted small fw-bold text-uppercase" style="letter-spacing:0.4px;">Minimum stock level</span>
         <div><?= (float)$chem['minimum_stock_threshold'] > 0 ? e(fmt_qty($chem['minimum_stock_threshold']) . ' ' . $unit) : 'Not set' ?></div></div>
    <?php if (!empty($chem['general_remarks'])): ?>
    <div><span class="text-muted small fw-bold text-uppercase" style="letter-spacing:0.4px;">Remarks</span>
         <div><?= e($chem['general_remarks']) ?></div></div>
    <?php endif; ?>
  </div>
</div>

<div class="card shadow-sm border-0 rounded-3">
  <div class="card-header bg-white border-bottom py-2 px-3">
    <ul class="nav co-tab-nav" role="tablist">
      <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-batches" type="button"><i class="fas fa-boxes-stacked me-1"></i> Batches <span class="text-muted">(<?= count($receipts) ?>)</span></button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-receiving" type="button"><i class="fas fa-truck-loading me-1"></i> Receiving History <span class="text-muted">(<?= count($receipts) ?>)</span></button></li>
      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-usage" type="button"><i class="fas fa-vial me-1"></i> Usage History <span class="text-muted">(<?= count($usage) ?>)</span></button></li>
    </ul>
  </div>
  <div class="card-body p-0"><div class="tab-content">

    <!-- Batches: remaining per lot -->
    <div class="tab-pane fade show active" id="tab-batches"><div class="table-responsive">
      <table class="table table-hover table-borderless align-middle mb-0" style="font-size: 0.9rem;">
        <thead class="bg-light text-muted"><tr>
          <th class="ps-3 fw-semibold">Batch / Lot</th><th class="fw-semibold">Received</th><th class="fw-semibold">Used</th>
          <th class="fw-semibold">Remaining</th><th class="fw-semibold">Expiry</th><th class="pe-3 fw-semibold">Package</th>
        </tr></thead>
        <tbody>
        <?php if (!$receipts): ?><tr><td colspan="6"><div class="co-empty-state"><i class="fas fa-inbox"></i>No batches yet.</div></td></tr><?php endif; ?>
        <?php foreach ($receipts as $r): $bx = expiry_state($r['expiry_date']); $empty = (float)$r['balance'] <= 0; ?>
          <tr class="<?= $empty ? 'text-muted' : '' ?>">
            <td class="ps-3 fw-bold <?= $empty ? '' : 'text-primary' ?>"><?= e($r['lot_batch_no']) ?></td>
            <td><?= e(fmt_qty($r['total_received_quantity']) . ' ' . $r['unit']) ?></td>
            <td><?= e(fmt_qty($r['total_used']) . ' ' . $r['unit']) ?></td>
            <td class="fw-bold"><?= $empty ? 'Empty' : e(fmt_qty($r['balance']) . ' ' . $r['unit']) ?></td>
            <td>
              <?php if ($bx === 'none'): ?>—
              <?php elseif ($bx === 'expired' && !$empty): ?><span class="co-badge co-expiry-expired"><i class="fas fa-triangle-exclamation"></i> Expired <?= e(fmt_date($r['expiry_date'])) ?></span>
              <?php elseif ($bx === 'soon' && !$empty): ?><span class="co-badge co-expiry-soon"><i class="fas fa-hourglass-half"></i> <?= e(fmt_date($r['expiry_date'])) ?></span>
              <?php else: ?><?= e(fmt_date($r['expiry_date'])) ?><?php endif; ?>
            </td>
            <td class="pe-3"><?= e($r['package_integrity']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>

    <!-- Receiving history -->
    <div class="tab-pane fade" id="tab-receiving"><div class="table-responsive">
      <table class="table table-hover table-borderless align-middle mb-0" style="font-size: 0.9rem;">
        <thead class="bg-light text-muted"><tr>
          <th class="ps-3 fw-semibold">Batch / Lot</th><th class="fw-semibold">Date</th><th class="fw-semibold">Pack</th>
          <th class="fw-semibold">Quantity</th><th class="fw-semibold">Supplier</th><th class="fw-semibold">Lab Ref.</th><th class="fw-semibold">Received By</th><th class="pe-3 fw-semibold">Remarks</th>
        </tr></thead>
        <tbody>
        <?php if (!$receipts): ?><tr><td colspan="8"><div class="co-empty-state"><i class="fas fa-inbox"></i>No receiving records yet.</div></td></tr><?php endif; ?>
        <?php foreach ($receipts as $r): ?>
          <tr>
            <td class="ps-3 fw-bold text-primary"><?= e($r['lot_batch_no']) ?></td>
            <td><?= e(fmt_date($r['received_date'])) ?></td>
            <td><?= e(fmt_qty($r['unit_pack_size']) . ' ' . $r['unit'] . ' × ' . $r['number_of_packs']) ?></td>
            <td class="fw-bold text-success">+<?= e(fmt_qty($r['total_received_quantity']) . ' ' . $r['unit']) ?></td>
            <td><?= e($r['supplier_name'] ?? '—') ?></td>
            <td class="text-muted"><?= e($r['reference_code'] ?? '—') ?></td>
            <td><?= e($names[(int)$r['received_by_user_id']] ?? '') ?></td>
            <td class="pe-3"><?= e($r['remarks'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>

    <!-- Usage history -->
    <div class="tab-pane fade" id="tab-usage"><div class="table-responsive">
      <table class="table table-hover table-borderless align-middle mb-0" style="font-size: 0.9rem;">
        <thead class="bg-light text-muted"><tr>
          <th class="ps-3 fw-semibold">Date</th><th class="fw-semibold">Quantity</th><th class="fw-semibold">Batch</th>
          <th class="fw-semibold">Used By</th><th class="fw-semibold">Lab Ref.</th><th class="pe-3 fw-semibold">Purpose / Remarks</th>
        </tr></thead>
        <tbody>
        <?php if (!$usage): ?><tr><td colspan="6"><div class="co-empty-state"><i class="fas fa-flask-vial"></i>No usage recorded yet.</div></td></tr><?php endif; ?>
        <?php foreach ($usage as $u): ?>
          <tr>
            <td class="ps-3"><?= e(fmt_date($u['usage_date'])) ?></td>
            <td class="fw-bold text-danger">−<?= e(fmt_qty($u['quantity_used']) . ' ' . $u['unit']) ?></td>
            <td class="text-muted"><?= e($u['lot_batch_no']) ?></td>
            <td><?= e($names[(int)$u['used_by_user_id']] ?? '') ?></td>
            <td class="text-muted"><?= e($u['reference_code'] ?? '—') ?></td>
            <td class="pe-3"><?= e($u['purpose_remarks'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div></div>

  </div></div>
</div>
