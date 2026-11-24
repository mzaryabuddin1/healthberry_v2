<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<form class="hb-card" method="post" action="<?= site_url('admin/gifts') ?>" style="margin-bottom:16px">
  <?= csrf_field() ?>
  <div class="hb-form-note"><span class="req">*</span> Required fields</div>
  <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">New gift request</h2>
  <div class="hb-form-grid">
    <div class="hb-field"><label>Doctor <span class="req">*</span></label><select class="hb-select" name="doctor_id" required><option value="">Select</option><?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Field user <span class="req">*</span></label><select class="hb-select" name="field_user_id" required><option value="">Select</option><?php foreach ($fieldUsers as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Gift item</label><select class="hb-select" name="gift_item_id"><option value="">Select</option><?php foreach ($items as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
    <?php if (has_role('super_admin')): ?><div class="hb-field"><label>...or add new item</label><input class="hb-input" name="new_item" placeholder="New gift item name"></div><?php endif; ?>
    <div class="hb-field"><label>Quantity <span class="req">*</span></label><input class="hb-input" type="number" min="1" name="qty" value="1" required></div>
    <div class="hb-field"><label>Expected date</label><input class="hb-input" type="date" name="expected_date"></div>
  </div>
  <button class="hb-btn hb-btn-primary">Create request</button>
</form>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Doctor</th><th>Gift</th><th>Qty</th><th>Field user</th><th>Expected</th><th>Status</th><th>Handover</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= esc($r['doctor_name']) ?></td><td><?= esc($r['gift_name']) ?></td><td><?= $r['qty'] ?></td><td><?= esc($r['field_name']) ?></td>
      <td><?= $r['expected_date'] ? esc(date('d M', strtotime($r['expected_date']))) : '-' ?></td><td><?= status_badge($r['status']) ?></td>
      <td><?php if ($r['given_at']): ?><?= esc(date('d M H:i', strtotime($r['given_at']))) ?> · qty <?= (int) $r['given_qty'] ?><div class="hb-sub"><?= esc($r['handover_note']) ?></div><?php endif; ?>
        <?php if ($r['reason']): ?><div class="hb-error"><?= esc($r['reason']) ?></div><?php endif; ?></td>
      <td><?php if (in_array($r['status'], ['requested', 'assigned'], true)): ?>
        <form method="post" data-confirm="Cancel this gift request?" action="<?= site_url("admin/gifts/{$r['id']}/cancel") ?>" class="hb-actions"><?= csrf_field() ?><input class="hb-input" name="reason" placeholder="Reason" required style="min-height:32px;width:120px"><button class="hb-btn hb-btn-outline hb-btn-sm">Cancel</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="8" class="hb-empty">No gift requests.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
