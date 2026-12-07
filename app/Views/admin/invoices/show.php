<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$st = $inv['status'];
$canVerify  = $me['role'] === 'sales_user' && $st === 'submitted';
$canApprove = ($me['role'] === 'super_admin' || ($me['role'] === 'manager' && $inv['owner_role'] !== 'manager')) && $st === 'verified';
?>
<div class="hb-grid hb-grid-2" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr));align-items:start">
  <div class="hb-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
      <h2 style="font-size:18px;font-weight:700;margin:0"><?= esc($inv['invoice_no'] ?: '#' . $inv['id']) ?></h2><?= status_badge($st) ?></div>
    <div class="hb-sub">Field user: <b><?= esc($inv['field_name']) ?></b> · <?= esc($inv['doctor_name'] ?? $inv['chemist_name'] ?? '-') ?><?= $inv['visit_date'] ? ' · Visit ' . esc(date('d M Y', strtotime($inv['visit_date']))) : '' ?></div>
    <?php if ($inv['remarks'] && in_array($st, ['returned', 'rejected'], true)): ?><div class="hb-flash hb-flash-error" style="margin-top:10px">Reason: <?= esc($inv['remarks']) ?></div><?php endif; ?>

    <?php if ($canEdit): ?>
    <form method="post" action="<?= site_url("admin/invoices/{$inv['id']}/items") ?>" style="margin-top:14px" id="itemsForm"><?= csrf_field() ?>
      <table class="hb-table"><thead><tr><th>Product</th><th>Qty</th><th>Unit price</th><th></th></tr></thead><tbody id="rows">
        <?php foreach ($items as $it): ?>
        <tr><td><select class="hb-select" name="product_id[]"><?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" <?= $p['id'] == $it['product_id'] ? 'selected' : '' ?>><?= esc($p['name']) ?></option><?php endforeach; ?></select></td>
          <td><input class="hb-input" style="width:80px" type="number" min="1" name="qty[]" value="<?= $it['qty'] ?>"></td>
          <td><input class="hb-input" style="width:110px" name="price[]" inputmode="decimal" value="<?= $it['unit_price'] ?>"></td>
          <td><button type="button" class="hb-btn hb-btn-outline hb-btn-sm" onclick="this.closest('tr').remove()">x</button></td></tr>
        <?php endforeach; ?>
      </tbody></table>
      <div class="hb-actions" style="margin-top:10px"><button type="button" class="hb-btn hb-btn-outline hb-btn-sm" onclick="addRow()">+ Add item</button></div>
      <div class="hb-field" style="margin-top:12px"><label>Edit note (saved in history)<?= $me['role'] === 'sales_user' ? '' : ' <span class="req">*</span>' ?></label><input class="hb-input" name="reason" placeholder="e.g. corrected quantity" <?= $me['role'] === 'sales_user' ? '' : 'required' ?>></div>
      <button class="hb-btn hb-btn-primary">Save changes &amp; recalculate</button>
    </form>
    <template id="rowTpl"><tr><td><select class="hb-select" name="product_id[]"><?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= esc($p['name']) ?></option><?php endforeach; ?></select></td>
      <td><input class="hb-input" style="width:80px" type="number" min="1" name="qty[]" value="1"></td><td><input class="hb-input" style="width:110px" name="price[]" inputmode="decimal" placeholder="list price"></td>
      <td><button type="button" class="hb-btn hb-btn-outline hb-btn-sm" onclick="this.closest('tr').remove()">x</button></td></tr></template>
    <script>function addRow(){document.getElementById('rows').appendChild(document.getElementById('rowTpl').content.cloneNode(true));}</script>
    <?php else: ?>
    <table class="hb-table" style="margin-top:14px"><thead><tr><th>Product</th><th>Qty</th><th>Unit price</th><th>Line total</th></tr></thead><tbody>
      <?php foreach ($items as $it): ?><tr><td><?= esc($it['product_name']) ?> <span class="hb-sub"><?= esc($it['sku']) ?></span></td><td><?= $it['qty'] ?></td><td><?= money($it['unit_price']) ?></td><td><?= money($it['line_total']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
    <?php if ((float) ($inv['discount'] ?? 0) > 0): ?><div style="text-align:right;margin-top:12px" class="hb-sub">Discount <?= esc(rtrim(rtrim(number_format((float) $inv['discount'], 2, '.', ''), '0'), '.')) ?>% off TP</div><?php endif; ?>
    <div style="text-align:right;font-size:18px;font-weight:700;margin-top:4px">Total: <?= money($inv['total']) ?></div>
  </div>

  <div>
    <?php if ($canVerify || $canApprove): ?>
    <div class="hb-card" style="margin-bottom:16px">
      <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">Decision</h2>
      <div class="hb-actions" style="margin-bottom:12px">
        <?php if ($canVerify): ?><form method="post" data-confirm="Mark this invoice as verified?" action="<?= site_url("admin/invoices/{$inv['id']}/verify") ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-primary">Verify</button></form><?php endif; ?>
        <?php if ($canApprove): ?><form method="post" data-confirm="Approve this invoice? Its amount will count in sales and targets." action="<?= site_url("admin/invoices/{$inv['id']}/approve") ?>"><?= csrf_field() ?><button class="hb-btn hb-btn-primary">Approve</button></form><?php endif; ?>
      </div>
      <form method="post" onsubmit="this.action=this.dataset.base+this.querySelector('select').value" data-base="<?= site_url("admin/invoices/{$inv['id']}/") ?>"><?= csrf_field() ?>
        <div class="hb-field"><label>Return or reject with reason</label>
          <select class="hb-select"><option value="return">Return to field user</option><option value="reject">Reject</option></select></div>
        <div class="hb-field"><input class="hb-input" name="reason" placeholder="Reason (required)" required></div>
        <button class="hb-btn hb-btn-outline">Submit</button>
      </form>
    </div>
    <?php endif; ?>
    <div class="hb-card">
      <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">History</h2>
      <?php foreach ($history as $h): ?>
        <div style="padding:8px 0;border-bottom:1px solid rgb(var(--surface-line));font-size:13px">
          <b><?= esc(ucwords(str_replace('_', ' ', $h['action']))) ?></b> by <?= esc($h['actor'] ?? 'system') ?>
          <span class="hb-sub"> · <?= esc(date('d M H:i', strtotime($h['created_at']))) ?></span>
          <?php if ($h['reason']): ?><div class="hb-sub">Reason: <?= esc($h['reason']) ?></div><?php endif; ?>
          <?php if ($h['action'] === 'items_edited'): $o = json_decode($h['old_data'], true); $n = json_decode($h['new_data'], true); ?>
            <div class="hb-sub">Total <?= money($o['total'] ?? 0) ?> &rarr; <b><?= money($n['total'] ?? 0) ?></b></div>
            <div class="hb-diff">
              <div><span>Before</span><?php foreach (($o['items'] ?? []) as $i): ?><div><?= esc($i['product_name'] ?? '#' . $i['product_id']) ?> &times; <?= (int) $i['qty'] ?> @ <?= money($i['unit_price']) ?></div><?php endforeach; ?></div>
              <div><span>After</span><?php foreach (($n['items'] ?? []) as $i): ?><div><?= esc($i['product_name'] ?? '#' . $i['product_id']) ?> &times; <?= (int) $i['qty'] ?> @ <?= money($i['unit_price']) ?></div><?php endforeach; ?></div>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (! $history): ?><div class="hb-empty">No history yet.</div><?php endif; ?>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
