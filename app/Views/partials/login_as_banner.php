<?php if (session()->get('impersonator_id')): ?>
<div class="hb-loginas">
  <span>Logged in as <b><?= esc(current_user()['name']) ?></b>.</span>
  <form method="post" action="<?= site_url('login-as/stop') ?>">
    <?= csrf_field() ?>
    <button type="submit" class="hb-btn hb-btn-outline hb-btn-sm">Return to Super Admin</button>
  </form>
</div>
<?php endif; ?>
