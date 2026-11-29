<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<div class="hbf-card" style="display:flex;align-items:center;gap:12px">
  <div class="hb-team-avatar role-<?= esc($u['role'], 'attr') ?>" style="width:52px;height:52px;margin:0;flex:none"><span><?= esc(strtoupper(mb_substr($u['name'], 0, 1))) ?></span></div>
  <div style="flex:1"><h3><?= esc($u['name']) ?></h3><div class="hbf-muted"><?= esc(role_label($u['role'])) ?><?= $u['mobile'] ? ' · ' . esc($u['mobile']) : '' ?></div></div>
  <?php if ($u['mobile']): ?><a class="hbf-btn sm alt" href="tel:<?= esc($u['mobile'], 'attr') ?>">Call</a><?php endif; ?>
</div>
<?php if (empty($self)): ?><a class="hbf-btn alt" style="margin-bottom:12px" href="<?= site_url('field/team/plan?user=' . $u['id']) ?>"><?= icon('calendar', 18) ?> Plan visits for <?= esc(explode(' ', $u['name'])[0]) ?></a><?php endif; ?>
<?= view('partials/user_progress', ['u' => $u, 'm' => $m, 's' => $s, 'ui' => 'hbf', 'base' => empty($self) ? site_url('field/team/' . $u['id']) : site_url('field/progress')]) ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/fullcalendar/index.global.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-charts.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-cal.js') ?>"></script>
<?= $this->endSection() ?>
