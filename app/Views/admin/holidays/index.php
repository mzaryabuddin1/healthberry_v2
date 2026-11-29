<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$days  = \App\Libraries\UserStats::days($m['from'], $m['to']);
$lead  = (int) date('N', strtotime($m['from'])) - 1;
$today = date('Y-m-d');
$byDate = $month;
?>
<div class="hb-grid hb-grid-2" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr));align-items:start">
  <div class="hb-card">
    <div class="hb-sub" style="margin-bottom:10px">Click a day to mark it as a holiday, or click a holiday to rename or remove it. Weekly off: <b><?= esc($weekly_off) ?></b> (change in Settings).</div>
    <div id="holCal" class="hb-fc" data-events="<?= site_url('admin/holidays/events') ?>" data-off="<?= esc($weekly_off, 'attr') ?>"></div>
  </div>
  <div>
    <form class="hb-card" method="post" action="<?= site_url('admin/holidays') ?>" style="margin-bottom:16px">
      <?= csrf_field() ?>
      <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">Add holiday</h2>
      <div class="hb-form-grid">
        <div class="hb-field"><label>From <span class="req">*</span></label><input class="hb-input" type="date" name="date" required value="<?= $m['key'] === date('Y-m') ? $today : $m['from'] ?>"></div>
        <div class="hb-field"><label>To <span class="hb-opt">(optional, for several days)</span></label><input class="hb-input" type="date" name="to"></div>
        <div class="hb-field" style="grid-column:1/-1"><label>Name <span class="req">*</span></label><input class="hb-input" name="title" required placeholder="e.g. Eid ul Fitr"></div>
      </div>
      <button class="hb-btn hb-btn-primary">Save holiday</button>
    </form>

    <div class="hb-card hb-card-flush">
      <div class="hb-card-head"><h2>Upcoming holidays</h2></div>
      <div class="hb-table-wrap"><table class="hb-table"><tbody>
        <?php foreach ($upcoming as $h): ?>
          <tr><td style="white-space:nowrap"><b><?= esc(date('D, d M Y', strtotime($h['holiday_date']))) ?></b></td><td><?= esc($h['title']) ?></td>
            <td><form method="post" data-confirm="Remove this holiday?" action="<?= site_url('admin/holidays/' . $h['id'] . '/delete') ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-outline hb-btn-sm">Remove</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (! $upcoming): ?><tr><td class="hb-empty">No upcoming holidays.</td></tr><?php endif; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
<form id="holDel" method="post" style="display:none"><?= csrf_field() ?></form>
<form id="holQuick" method="post" action="<?= site_url('admin/holidays') ?>" style="display:none"><?= csrf_field() ?><input name="date"><input name="title"></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/fullcalendar/index.global.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-cal.js') ?>"></script>
<?= $this->endSection() ?>
