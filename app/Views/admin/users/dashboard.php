<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-card hb-profile">
  <div class="hb-team-avatar role-<?= esc($u['role'], 'attr') ?>" style="width:64px;height:64px;margin:0;flex:none"><span><?= esc(strtoupper(mb_substr($u['name'], 0, 1))) ?></span></div>
  <div style="flex:1;min-width:200px">
    <h2 style="font-size:20px;font-weight:700;margin:0"><?= esc($u['name']) ?> <?= status_badge($u['is_active'] ? 'active' : 'inactive') ?></h2>
    <div class="hb-sub"><?= esc(role_label($u['role'])) ?><?= $u['team_name'] ? ' · Team ' . esc($u['team_name']) : '' ?><?= $u['manager_name'] ? ' · Manager ' . esc($u['manager_name']) : '' ?><?= $u['mobile'] ? ' · ' . esc($u['mobile']) : '' ?></div>
  </div>
  <div class="hb-actions">
    <a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/visits?user=' . $u['id']) ?>">Visits</a>
    <?php if (has_role('super_admin')): ?><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/users/' . $u['id'] . '/edit') ?>">Edit user</a><?php endif; ?>
  </div>
</div>
<div style="margin-top:14px">
  <?= view('partials/user_progress', ['u' => $u, 'm' => $m, 's' => $s, 'ui' => 'hb', 'base' => site_url('admin/users/' . $u['id'] . '/dashboard')]) ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/fullcalendar/index.global.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-charts.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-cal.js') ?>"></script>
<?= $this->endSection() ?>
