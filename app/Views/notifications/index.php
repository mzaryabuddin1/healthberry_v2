<?= $this->extend($layout) ?>
<?= $this->section('content') ?>
<div class="hb-toolbar">
  <div class="hb-sub"><?= (int) $unread ?> unread</div>
  <?php if ($unread): ?>
    <form method="post" action="<?= site_url('notifications/read-all') ?>"><?= csrf_field() ?>
      <?php if (! empty($field)): ?><input type="hidden" name="app" value="field"><?php endif; ?>
      <button class="hb-btn hb-btn-outline hb-btn-sm">Mark all read</button>
    </form>
  <?php endif; ?>
</div>
<div class="hb-card hb-card-flush">
  <?php foreach ($rows as $n): ?>
    <a class="hb-note <?= $n['is_read'] ? '' : 'is-new' ?>" href="<?= site_url('notifications/' . $n['id']) ?>">
      <div class="hb-note-title"><?= esc($n['title']) ?></div>
      <?php if ($n['body']): ?><div class="hb-sub"><?= esc($n['body']) ?></div><?php endif; ?>
      <div class="hb-sub"><?= esc(date('d M Y, H:i', strtotime($n['created_at']))) ?></div>
    </a>
  <?php endforeach; ?>
  <?php if (! $rows): ?><div class="hb-empty">No notifications yet.</div><?php endif; ?>
</div>
<?= $this->endSection() ?>
