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
    <div class="hb-pmonth">
      <a class="hb-pm-btn" href="<?= site_url('admin/holidays?month=' . $m['prev']) ?>" aria-label="Previous month">&lsaquo;</a>
      <b><?= esc($m['label']) ?></b>
      <a class="hb-pm-btn" href="<?= site_url('admin/holidays?month=' . $m['next']) ?>" aria-label="Next month">&rsaquo;</a>
    </div>
    <div class="hb-sub" style="margin-bottom:10px">Click a day to mark it as a holiday (or to rename it). Weekly off: <b><?= esc($weekly_off) ?></b> (change in Settings).</div>
    <div class="hb-cal" id="holCal">
      <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dn): ?><div class="hb-cal-h"><?= $dn ?></div><?php endforeach; ?>
      <?php for ($i = 0; $i < $lead; $i++) echo '<div class="hb-cal-x"></div>'; ?>
      <?php foreach ($days as $d): $h = $byDate[$d] ?? null; $off = \App\Libraries\UserStats::isWeeklyOff($d); ?>
        <button type="button" class="hb-cal-d pick <?= $h ? 'hol' : ($off ? 'off' : '') ?> <?= $d === $today ? 'is-today' : '' ?>" data-date="<?= $d ?>" data-title="<?= esc($h ?? '', 'attr') ?>" title="<?= esc($h ?: date('D d M', strtotime($d))) ?>">
          <span class="n"><?= (int) date('j', strtotime($d)) ?></span><?php if ($h): ?><small><?= esc(mb_strimwidth($h, 0, 14, '…')) ?></small><?php elseif ($off): ?><small>Off</small><?php endif; ?>
        </button>
      <?php endforeach; ?>
    </div>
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
<form id="holQuick" method="post" action="<?= site_url('admin/holidays') ?>" style="display:none"><?= csrf_field() ?><input name="date"><input name="title"></form>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('holCal').addEventListener('click', function (e) {
  var b = e.target.closest('.pick'); if (!b) return;
  var f = document.getElementById('holQuick');
  Swal.fire({
    title: new Date(b.dataset.date + 'T00:00').toDateString(), input: 'text', inputValue: b.dataset.title, inputPlaceholder: 'Holiday name, e.g. Eid ul Fitr',
    showCancelButton: true, confirmButtonText: b.dataset.title ? 'Update holiday' : 'Mark as holiday', confirmButtonColor: '#21aa5b',
    inputValidator: function (v) { if (!v.trim()) return 'Give the holiday a name.'; }
  }).then(function (r) {
    if (!r.isConfirmed) return;
    f.date.value = b.dataset.date; f.title.value = r.value.trim(); f.requestSubmit();
  });
});
</script>
<?= $this->endSection() ?>
