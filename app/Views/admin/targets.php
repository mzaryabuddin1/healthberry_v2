<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="hb-card" method="post" action="<?= site_url('admin/targets') ?>" style="margin-bottom:16px">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">Set target</h2>
  <div class="hb-form-grid">
    <div class="hb-field"><label>User <span class="req">*</span></label><select class="hb-select" name="user_id" required><option value="">Select</option>
      <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>"><?= esc($u['name']) ?> (<?= esc(role_label($u['role'])) ?>)</option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Period start <span class="req">*</span></label><input class="hb-input" type="date" name="period_start" value="<?= date('Y-m-01') ?>" required></div>
    <div class="hb-field"><label>Period end <span class="req">*</span></label><input class="hb-input" type="date" name="period_end" value="<?= date('Y-m-t') ?>" required></div>
    <div class="hb-field"><label>Target amount (PKR) <span class="req">*</span></label><input class="hb-input" name="amount" inputmode="decimal" required></div>
  </div>
  <button class="hb-btn hb-btn-primary">Save target</button>
  <span class="hb-sub" style="margin-left:10px">Manager targets count team and self sales (pending business confirmation).</span>
</form>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>User</th><th>Period</th><th>Target</th><th>Approved sales</th><th>Remaining</th><th style="min-width:160px">Achievement</th><th>Set by</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><b><?= esc($r['name']) ?></b><div class="hb-sub"><?= esc(role_label($r['role'])) ?></div></td>
      <td><?= esc(date('d M', strtotime($r['period_start']))) ?> - <?= esc(date('d M Y', strtotime($r['period_end']))) ?></td>
      <td><?= money($r['amount']) ?></td><td><?= money($r['achieved']) ?></td><td><?= money($r['remaining']) ?></td>
      <td><b><?= $r['percent'] ?>%</b><div class="hb-progress"><span style="width:<?= min(100, $r['percent']) ?>%"></span></div></td>
      <td><?= esc($r['setter']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="7" class="hb-empty">No targets set.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
