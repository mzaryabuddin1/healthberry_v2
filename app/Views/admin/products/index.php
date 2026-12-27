<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar"><div class="hb-sub">Only active products can be selected on an invoice.</div>
  <div class="hb-actions"><a class="hb-btn hb-btn-outline" href="<?= site_url('admin/products/catalogue') ?>"><i data-lucide="layout-grid" class="h-4 w-4"></i> View product catalogue</a>
  <a class="hb-btn hb-btn-primary" href="<?= site_url('admin/products/new') ?>"><i data-lucide="plus" class="h-4 w-4"></i> New product</a></div></div>
<form class="hb-filters" method="get" style="margin-bottom:16px">
  <?= $list->hidden() ?>
  <?= $list->search('Product name or SKU') ?>
  <?= $list->select('unit', 'All units', $units) ?>
  <?= $list->select('status', 'All statuses', ['active' => 'Active', 'inactive' => 'Inactive']) ?>
  <?= $list->buttons() ?>
</form>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><?= $list->th('name', 'Product') . $list->th('sku', 'SKU') . $list->th('pack', 'Pack / strength') . $list->th('unit', 'Unit') . $list->th('mrp', 'MRP') . $list->th('tp', 'TP') . $list->th('status', 'Status') . $list->th('created', 'Added on') ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?php if ($r['image']): ?><img class="hb-thumb" src="<?= base_url($r['image']) ?>" alt=""><?php endif; ?><b><?= esc($r['name']) ?></b></td><td><?= esc($r['sku']) ?></td><td><?= esc($r['pack']) ?> <?= esc($r['strength']) ?></td><td><?= esc($r['unit']) ?></td>
      <td><?= $r['mrp'] !== null ? money($r['mrp']) : '—' ?></td><td><?= $r['tp'] !== null ? money($r['tp']) : '—' ?></td><td><?= status_badge($r['is_active'] ? 'active' : 'inactive') ?></td>
      <td style="white-space:nowrap"><?= $r['created_at'] ? esc(date('d M Y', strtotime($r['created_at']))) : '-' ?></td>
      <td><div class="hb-actions"><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/products/' . $r['id'] . '/edit') ?>">Edit</a>
        <form method="post" data-confirm="<?= $r['is_active'] ? 'Deactivate this product?' : 'Activate this product?' ?>" action="<?= site_url('admin/products/' . $r['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-outline hb-btn-sm"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></div></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="9" class="hb-empty"><?= $list->filtered() ? 'No products match these filters.' : 'No products yet.' ?></td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $list->pager() ?>
<?= $this->endSection() ?>
