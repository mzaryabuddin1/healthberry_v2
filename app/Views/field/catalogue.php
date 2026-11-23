<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php foreach ($rows as $r): ?>
  <div class="hbf-card"><div class="hbf-row"><h3><?= esc($r['name']) ?></h3><b style="color:var(--hb-primary)"><?= money($r['sale_price']) ?></b></div>
    <div class="hbf-muted"><?= esc($r['sku']) ?> · <?= esc($r['pack']) ?> <?= esc($r['strength']) ?> · <?= esc($r['unit']) ?></div></div>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted">No active products.</div><?php endif; ?>
<?= $this->endSection() ?>
