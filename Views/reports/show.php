<style>
  @media print {
    .co-navbar, .no-print, .alert { display: none !important; }
    .dashboard-container, .dashboard-content-wrapper { padding: 0 !important; margin: 0 !important; }
    .card { box-shadow: none !important; border: 0 !important; }
    table { font-size: 10px !important; }
  }
</style>
<div class="co-page-header d-flex justify-content-between align-items-end flex-wrap gap-2">
  <div>
    <div class="co-page-title"><?= e($report['title']) ?></div>
    <p class="co-page-subtitle">Chemistry Laboratory · generated <?= e(date('d M Y, H:i')) ?> · <?= count($report['rows']) ?> rows</p>
  </div>
  <div class="d-flex gap-2 no-print">
    <a class="btn btn-outline-secondary" href="<?= e(url('reports')) ?>"><i class="fas fa-arrow-left me-1"></i> All reports</a>
    <button class="btn btn-outline-primary" onclick="window.print()"><i class="fas fa-print me-1"></i> Print / PDF</button>
    <a class="btn btn-primary" href="<?= e(url('reports/' . $report['type'] . '?format=csv')) ?>"><i class="fas fa-download me-1"></i> CSV</a>
  </div>
</div>
<div class="card shadow-sm border-0 rounded-3"><div class="card-body p-0"><div class="table-responsive">
  <table class="table table-sm table-hover align-middle mb-0" style="font-size:0.85rem;">
    <thead class="bg-light text-muted"><tr>
      <?php foreach ($report['columns'] as $i => $col): ?><th class="<?= $i === 0 ? 'ps-3' : '' ?> fw-semibold"><?= e($col) ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php if (!$report['rows']): ?><tr><td colspan="<?= count($report['columns']) ?>" class="text-center text-muted py-4">No data.</td></tr><?php endif; ?>
    <?php foreach ($report['rows'] as $row): ?>
      <tr><?php foreach ($row as $i => $cell): ?><td class="<?= $i === 0 ? 'ps-3' : '' ?>"><?= e($cell) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div></div>
