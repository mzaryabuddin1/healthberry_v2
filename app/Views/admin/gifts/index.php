<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/gifts/_tabs', ['tab' => $tab, 'pending' => $pending]) ?>
<?php $st = ['requested', 'assigned', 'given', 'not_given', 'rejected', 'cancelled']; ?>

<?php $queue = array_filter($rows, static fn ($r) => $r['status'] === 'requested'); ?>
<?php if ($queue && ! $status): ?>
  <div class="hb-card" style="border-color:#f5d28a;background:#fffaf0">
    <h2 style="font-size:16px;font-weight:700;margin:0 0 4px">Waiting for your approval <span class="hb-pill hb-pill-warn"><?= count($queue) ?></span></h2>
    <p class="hb-sub" style="margin:0 0 12px">Approving takes the gifts out of stock and lets the field user hand them to the doctor.</p>
    <div class="hb-reqlist">
      <?php foreach ($queue as $r): $avail = $stock[(int) $r['gift_item_id']] ?? 0; ?>
        <div class="hb-req">
          <div class="hb-req-main">
            <b><?= esc($r['gift_name']) ?> × <?= (int) $r['qty'] ?></b>
            <span>for <b><?= esc($r['doctor_name']) ?></b> · requested by <b><?= esc($r['field_name']) ?></b><?= $r['expected_date'] ? ' · needed by ' . esc(date('d M', strtotime($r['expected_date']))) : '' ?></span>
            <?php if ($r['request_note']): ?><em>“<?= esc($r['request_note']) ?>”</em><?php endif; ?>
            <small class="<?= $avail >= (int) $r['qty'] ? 'ok' : 'low' ?>"><?= $avail ?> in stock<?= $avail < (int) $r['qty'] ? ' – not enough' : '' ?></small>
          </div>
          <div class="hb-req-act">
            <form method="post" action="<?= site_url("admin/gifts/{$r['id']}/approve") ?>" data-confirm="Approve this request and reserve the stock?"><?= csrf_field() ?>
              <input class="hb-input" type="number" name="approve_qty" min="1" max="<?= (int) $r['qty'] ?>" value="<?= min((int) $r['qty'], max($avail, 1)) ?>" title="Quantity to approve" style="width:70px;min-height:34px">
              <button class="hb-btn hb-btn-primary hb-btn-sm" <?= $avail < 1 ? 'disabled title="Out of stock"' : '' ?>>Approve</button></form>
            <form method="post" action="<?= site_url("admin/gifts/{$r['id']}/reject") ?>" data-confirm="Reject this request?"><?= csrf_field() ?>
              <input class="hb-input" name="reason" placeholder="Reason" required style="width:130px;min-height:34px"><button class="hb-btn hb-btn-outline hb-btn-sm">Reject</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<details class="hb-card hb-collapse" <?= old('doctor_id') ? 'open' : '' ?>>
  <summary><i data-lucide="plus" class="h-4 w-4"></i> Give a gift to a field user directly</summary>
  <form method="post" action="<?= site_url('admin/gifts') ?>" style="margin-top:14px">
    <?= csrf_field() ?>
    <div class="hb-form-grid">
      <div class="hb-field"><label>Doctor <span class="req">*</span></label><select class="hb-select" name="doctor_id" required><option value="">Select</option><?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
      <div class="hb-field"><label>Field user <span class="req">*</span></label><select class="hb-select" name="field_user_id" required><option value="">Select</option><?php foreach ($fieldUsers as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
      <div class="hb-field"><label>Gift <span class="req">*</span></label><select class="hb-select" name="gift_item_id" required><option value="">Select</option><?php foreach ($items as $d): ?><option value="<?= $d['id'] ?>"><?= esc($d['name']) ?> (<?= (int) ($stock[(int) $d['id']] ?? 0) ?> in stock)</option><?php endforeach; ?></select></div>
      <div class="hb-field"><label>Quantity <span class="req">*</span></label><input class="hb-input" type="number" min="1" name="qty" value="1" required></div>
      <div class="hb-field"><label>Expected date</label><input class="hb-input" type="date" name="expected_date"></div>
    </div>
    <button class="hb-btn hb-btn-primary">Assign gift</button>
    <?php if (has_role('super_admin')): ?><a class="hb-sum-link" style="display:inline;margin-left:12px" href="<?= site_url('admin/gifts/stock') ?>">Need more stock? Add it here →</a><?php endif; ?>
  </form>
</details>

<div class="hb-toolbar">
  <form class="hb-filters" method="get"><div class="hb-field"><label>Status</label><select class="hb-select" name="status" onchange="this.form.submit()"><option value="">All</option>
    <?php foreach ($st as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select></div></form>
</div>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Doctor</th><th>Gift</th><th>Qty</th><th>Field user</th><th>Expected</th><th>Status</th><th>Handover</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= esc($r['doctor_name']) ?></td><td><?= esc($r['gift_name']) ?></td><td><?= $r['qty'] ?></td><td><?= esc($r['field_name']) ?></td>
      <td><?= $r['expected_date'] ? esc(date('d M', strtotime($r['expected_date']))) : '-' ?></td><td><?= status_badge($r['status']) ?></td>
      <td><?php if ($r['given_at']): ?><?= esc(date('d M H:i', strtotime($r['given_at']))) ?> · qty <?= (int) $r['given_qty'] ?><div class="hb-sub"><?= esc($r['handover_note']) ?></div><?php endif; ?>
        <?php if ($r['reason']): ?><div class="hb-error"><?= esc($r['reason']) ?></div><?php endif; ?></td>
      <td><?php if ($r['status'] === 'assigned'): ?>
        <form method="post" data-confirm="Cancel this request? The reserved gifts go back to stock." action="<?= site_url("admin/gifts/{$r['id']}/cancel") ?>" class="hb-actions"><?= csrf_field() ?><input class="hb-input" name="reason" placeholder="Reason" required style="min-height:32px;width:120px"><button class="hb-btn hb-btn-outline hb-btn-sm">Cancel</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="8" class="hb-empty">No gift requests.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
