<?php
$tabs = [
    'requests' => ['admin/gifts', 'Requests', 'gift'],
    'stock'    => ['admin/gifts/stock', 'Stock & balance', 'package'],
    'history'  => ['admin/gifts/history', 'Given to doctors', 'users'],
    'log'      => ['admin/gifts/log', 'Movement log', 'file-text'],
];
?>
<div class="hb-subtabs">
  <?php foreach ($tabs as $k => [$url, $label, $ico]): ?>
    <a href="<?= site_url($url) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= icon($ico, 16) ?> <?= $label ?><?php if ($k === 'requests' && ! empty($pending)): ?> <span class="hb-pill hb-pill-warn"><?= (int) $pending ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</div>
