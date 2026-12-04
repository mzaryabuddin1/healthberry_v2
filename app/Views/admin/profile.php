<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-card" style="max-width:420px;margin:0 auto;text-align:center">
  <?= view('partials/my_photo', ['u' => $u, 'ui' => 'hb']) ?>
  <h2 style="font-size:18px;font-weight:700;margin:14px 0 0"><?= esc($u['name']) ?></h2>
  <div class="hb-sub"><?= esc(role_label($u['role'])) ?> · your photo appears on the team dashboard</div>
</div>
<?= $this->endSection() ?>
