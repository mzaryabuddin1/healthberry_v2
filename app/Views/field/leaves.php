<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php $today = date('Y-m-d'); $earliest = date('Y-m-d', strtotime('-30 days')); ?>
<form class="hbf-card" method="post" action="<?= site_url('field/leaves') ?>">
  <?= csrf_field() ?>
  <h3 style="margin-top:0">Apply for leave</h3>
  <div class="hbf-field"><label>Type</label>
    <select name="type" required><?php foreach (\App\Libraries\Leaves::TYPES as $k => $v): ?><option value="<?= $k ?>" <?= old('type') === $k ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach; ?></select></div>
  <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:10px">
    <div class="hbf-field"><label>From</label><input type="date" name="from_date" style="min-width:0;width:100%" min="<?= $earliest ?>" value="<?= esc(old('from_date', $today)) ?>" required></div>
    <div class="hbf-field"><label>To</label><input type="date" name="to_date" style="min-width:0;width:100%" min="<?= $earliest ?>" value="<?= esc(old('to_date', $today)) ?>" required></div>
  </div>
  <div class="hbf-field"><label>Reason</label><textarea name="reason" rows="3" maxlength="500" required><?= esc(old('reason')) ?></textarea></div>
  <button class="hbf-btn" type="submit">Send request</button>
  <p class="hbf-muted" style="margin-bottom:0">Needs internet. Weekly off days and holidays are not counted.</p>
</form>

<h3 style="margin:18px 2px 8px;font-size:15px">My requests</h3>
<div class="hbf-muted" style="margin:0 2px 8px"><?= (int) $used ?> approved working day<?= $used === 1 ? '' : 's' ?> of leave in <?= date('Y') ?></div>
<?php foreach ($rows as $r): ?>
  <div class="hbf-card">
    <div class="hbf-row"><h3><?= esc(\App\Libraries\Leaves::label($r['type'])) ?> · <?= esc(\App\Libraries\Leaves::range($r['from_date'], $r['to_date'])) ?></h3><?= status_badge($r['status']) ?></div>
    <div class="hbf-muted"><?= $r['days'] ?> working day<?= $r['days'] === 1 ? '' : 's' ?> · <?= esc($r['reason']) ?></div>
    <?php if ($r['decider']): ?><div class="hbf-muted"><?= esc(ucfirst($r['status'])) ?> by <?= esc($r['decider']) ?><?= $r['decision_note'] ? ': ' . esc($r['decision_note']) : '' ?></div><?php endif; ?>
    <?php if ($r['status'] === 'pending' || ($r['status'] === 'approved' && $r['from_date'] > $today)): ?>
      <form method="post" action="<?= site_url('field/leaves/' . $r['id'] . '/cancel') ?>" data-confirm="Cancel this leave request?" style="margin-top:8px">
        <?= csrf_field() ?><button class="hbf-btn sm alt">Cancel request</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">No leave requests yet.</div><?php endif; ?>
<?= $this->endSection() ?>
