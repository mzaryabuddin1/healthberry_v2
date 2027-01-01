<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-card hb-profile">
  <?= user_avatar($u, 'width:64px;height:64px;margin:0;flex:none;font-size:22px') ?>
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
<div class="hb-card" id="progRoute" style="margin-top:14px" data-url="<?= site_url('admin/users/' . $u['id'] . '/route') ?>">
  <div class="hb-card-head" style="padding:0 0 10px"><h2 class="hb-ptitle" style="margin:0">Route on the map</h2></div>
  <div class="hb-routedlg-bar" style="margin-top:0">
    <label>Date <input type="date" id="prDate" class="hb-input" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label>
    <span class="hb-sub" id="prStatus"></span>
  </div>
  <div class="hb-sub" style="margin-bottom:8px">Pick a date here, or click a day in the calendar above. <span class="hb-pin attendance" style="display:inline-grid;width:18px;height:18px;font-size:10px">A</span> attendance point, numbered pins are calls in the order they were marked.</div>
  <div id="prMap" class="hb-routemap" style="height:440px"></div>
  <ol id="prList" class="hb-routelist"></ol>
</div>
<?= $this->endSection() ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-progroute.js') ?>"></script>
<script src="<?= base_url('assets/vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/fullcalendar/index.global.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-charts.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-cal.js') ?>"></script>
<?= $this->endSection() ?>
