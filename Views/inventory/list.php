<?php
$baseParams = ['q' => $filters['q'], 'category' => $filters['category'], 'stock' => $filters['stock'], 'expiry' => $filters['expiry']];
$hasFilter  = $filters['q'] !== '' || $filters['category'] || $filters['stock'] || $filters['expiry'];
?>
<div class="co-page-header d-flex justify-content-between align-items-end flex-wrap gap-2">
  <div>
    <div class="co-page-title">Chemical Inventory</div>
    <p class="co-page-subtitle">Current stock, alphabetical by default — Chemistry Laboratory</p>
  </div>
  <?php if (Auth::can('write')): ?>
  <a href="<?= e(url('receive')) ?>" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Add / Receive Chemical</a>
  <?php endif; ?>
</div>

<!-- KPI strip -->
<div class="kpi-grid mb-4">
  <div class="kpi-card border-top-primary shadow-sm"><div class="kpi-content w-100">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div class="kpi-title">Total Chemicals</div>
      <div class="kpi-icon bg-primary-light text-primary"><i class="fas fa-flask"></i></div>
    </div>
    <div class="kpi-value"><?= $kpis['total'] ?></div>
    <div class="kpi-subtitle">Unique master records</div>
  </div></div>
  <div class="kpi-card border-top-danger shadow-sm"><div class="kpi-content w-100">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div class="kpi-title">Low Stock</div>
      <div class="kpi-icon bg-danger-light text-danger"><i class="fas fa-battery-quarter"></i></div>
    </div>
    <div class="kpi-value text-danger"><?= $kpis['low'] ?></div>
    <div class="kpi-subtitle">At or below minimum level</div>
  </div></div>
  <div class="kpi-card border-top-warning shadow-sm"><div class="kpi-content w-100">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div class="kpi-title">Expiring Soon</div>
      <div class="kpi-icon bg-warning-light text-warning"><i class="fas fa-hourglass-half"></i></div>
    </div>
    <div class="kpi-value" style="color:var(--warning)"><?= $kpis['expiring'] ?></div>
    <div class="kpi-subtitle">Within <?= (int)config('app.expiry_warning_days') ?> days or overdue</div>
  </div></div>
  <div class="kpi-card border-top-info shadow-sm"><div class="kpi-content w-100">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div class="kpi-title">Categories</div>
      <div class="kpi-icon bg-info-light text-info"><i class="fas fa-tags"></i></div>
    </div>
    <div class="kpi-value"><?= $kpis['categories'] ?></div>
    <div class="kpi-subtitle">Active chemical groups</div>
  </div></div>
</div>

<!-- Toolbar -->
<form method="get" class="co-toolbar mb-3">
  <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
  <div class="row g-2 align-items-center">
    <div class="col-lg-3 col-md-6">
      <div class="input-group">
        <span class="input-group-text"><i class="fas fa-search"></i></span>
        <input type="text" name="q" class="form-control" placeholder="Name, CAS no., brand or lot no." value="<?= e($filters['q']) ?>">
      </div>
    </div>
    <div class="col-lg-2 col-md-6">
      <select name="category" class="form-select">
        <option value="">All categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['category_id'] ?>" <?= (int)$filters['category'] === (int)$cat['category_id'] ? 'selected' : '' ?>><?= e($cat['category_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-lg-2 col-md-4">
      <select name="stock" class="form-select">
        <option value="">All stock levels</option>
        <option value="in_stock" <?= $filters['stock'] === 'in_stock' ? 'selected' : '' ?>>In stock</option>
        <option value="low"      <?= $filters['stock'] === 'low' ? 'selected' : '' ?>>Low stock</option>
        <option value="out"      <?= $filters['stock'] === 'out' ? 'selected' : '' ?>>No stock</option>
      </select>
    </div>
    <div class="col-lg-3 col-md-4">
      <select name="expiry" class="form-select">
        <option value="">Any expiry status</option>
        <option value="expired" <?= $filters['expiry'] === 'expired' ? 'selected' : '' ?>>Expired</option>
        <option value="soon"    <?= $filters['expiry'] === 'soon' ? 'selected' : '' ?>>Expiring soon</option>
        <option value="ok"      <?= $filters['expiry'] === 'ok' ? 'selected' : '' ?>>In date</option>
        <option value="none"    <?= $filters['expiry'] === 'none' ? 'selected' : '' ?>>No expiry date</option>
      </select>
    </div>
    <div class="col-lg-2 col-md-4 d-flex gap-2">
      <button type="submit" class="btn btn-primary flex-grow-1"><i class="fas fa-filter me-1"></i>Apply</button>
      <?php if ($hasFilter): ?>
        <a href="<?= e(url('/')) ?>" class="btn btn-outline-secondary" title="Clear filters"><i class="fas fa-times"></i></a>
      <?php endif; ?>
    </div>
  </div>
</form>

<!-- Inventory table -->
<div class="card shadow-sm border-0 rounded-3">
  <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
    <h5 class="mb-0 fw-bold"><i class="fas fa-vials me-2 text-primary"></i>Chemical List</h5>
    <span class="text-muted small"><?= count($rows) ?> of <?= $kpis['total'] ?> chemicals shown</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover table-borderless align-middle mb-0 co-table" style="font-size: 0.9rem;">
        <thead class="bg-light text-muted">
          <tr>
            <th class="ps-3"><?= sort_link('name', 'Chemical', $filters['sort'], $baseParams) ?></th>
            <th>Category</th>
            <th>CAS No.</th>
            <th><?= sort_link('balance', 'Balance', $filters['sort'], $baseParams) ?></th>
            <th>Expiry</th>
            <th class="pe-3 text-end">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="6"><div class="co-empty-state">
            <i class="fas fa-flask"></i>
            <?= $hasFilter ? 'No chemicals match these filters.' : 'No chemicals yet. Receive your first chemical to get started.' ?>
            <?php if ($hasFilter): ?><div class="mt-2"><a href="<?= e(url('/')) ?>">Clear filters</a></div><?php endif; ?>
          </div></td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $c):
            $stock = stock_state((float)$c['balance'], (float)$c['minimum_stock_threshold']);
            $exp   = expiry_state($c['nearest_expiry']);
            $flagged = $stock === 'low' || in_array($exp, ['soon', 'expired'], true);
            $nameLine = $c['chemical_name'] . ($c['concentration'] ? ' · ' . $c['concentration'] : '');
        ?>
          <tr class="<?= $flagged ? 'co-row-flagged' : '' ?>">
            <td class="ps-3">
              <div class="co-chem-name"><a href="<?= e(url('chemicals/' . $c['chemical_id'])) ?>" class="text-decoration-none text-reset"><?= e($nameLine) ?></a></div>
              <div class="co-chem-sub"><?= e($c['brand_name'] ?? '') ?></div>
            </td>
            <td><span class="co-badge co-badge-cat"><?= e($c['category_name']) ?></span></td>
            <td class="text-muted"><?= $c['cas_number'] ? e($c['cas_number']) : '—' ?></td>
            <td>
              <span class="co-badge <?= $stock === 'ok' ? 'co-stock-ok' : 'co-stock-low' ?>">
                <span class="co-dot <?= $stock === 'ok' ? 'co-dot-ok' : 'co-dot-low' ?>"></span>
                <?= $c['unit'] ? e(fmt_qty($c['balance']) . ' ' . $c['unit']) : 'No stock' ?>
              </span>
            </td>
            <td>
              <?php if ($exp === 'none'): ?>
                <span class="co-expiry-none">—</span>
              <?php elseif ($exp === 'expired'): ?>
                <span class="co-badge co-expiry-expired"><i class="fas fa-triangle-exclamation"></i> Expired <?= e(fmt_date($c['nearest_expiry'])) ?></span>
              <?php elseif ($exp === 'soon'): ?>
                <span class="co-badge co-expiry-soon"><i class="fas fa-hourglass-half"></i> <?= e(fmt_date($c['nearest_expiry'])) ?></span>
              <?php else: ?>
                <span class="co-expiry-ok"><?= e(fmt_date($c['nearest_expiry'])) ?></span>
              <?php endif; ?>
            </td>
            <td class="pe-3 text-end">
              <a href="<?= e(url('chemicals/' . $c['chemical_id'])) ?>" class="btn btn-sm btn-outline-primary py-1 px-3">View <i class="fas fa-chevron-right ms-1" style="font-size:10px;"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
