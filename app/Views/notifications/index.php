<?= $this->extend($layout) ?>
<?= $this->section('content') ?>
<?php
$f = $base === 'field';
$ago = static function (string $t): string {
    $d = time() - strtotime($t);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' h ago';
    return date('d M, H:i', strtotime($t));
};
$unread = count(array_filter($rows, static fn ($r) => ! $r['is_read']));
?>
<div class="<?= $f ? 'hbf-row' : 'hb-toolbar' ?>" style="margin-bottom:12px">
  <div class="<?= $f ? 'hbf-muted' : 'hb-sub' ?>"><?= $unread ? $unread . ' unread' : 'You are all caught up.' ?></div>
  <?php if ($unread): ?>
    <form method="post" data-noajax action="<?= site_url($base . '/notifications/read-all') ?>"><?= csrf_field() ?>
      <button class="<?= $f ? 'hbf-btn alt sm' : 'hb-btn hb-btn-outline hb-btn-sm' ?>">Mark all as read</button></form>
  <?php endif; ?>
</div>
<?php foreach ($rows as $n): ?>
  <a class="<?= $f ? 'hbf-card' : 'hb-card' ?> hb-notif <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= site_url($base . '/notifications/' . $n['id'] . '/open') ?>">
    <div class="hb-notif-dot"></div>
    <div style="flex:1;min-width:0">
      <b><?= esc($n['title']) ?></b>
      <?php if ($n['body']): ?><div class="<?= $f ? 'hbf-muted' : 'hb-sub' ?>"><?= esc($n['body']) ?></div><?php endif; ?>
      <div class="<?= $f ? 'hbf-muted' : 'hb-sub' ?>" style="font-size:12px"><?= esc($ago($n['created_at'])) ?></div>
    </div>
  </a>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="<?= $f ? 'hbf-card hbf-muted' : 'hb-card hb-empty' ?>" style="text-align:center">No notifications yet.</div><?php endif; ?>
<?= $this->endSection() ?>
