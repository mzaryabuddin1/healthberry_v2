<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?= view('admin/gifts/_tabs', ['tab' => $tab]) ?>
<?php
$tot = ['available' => 0, 'with_field' => 0, 'given' => 0, 'total_in' => 0];
foreach ($bal as $b) {
    foreach ($tot as $k => $_) {
        $tot[$k] += (int) $b[$k];
    }
}
$types = ['stock_in' => 'Stock added', 'written_off' => 'Written off'];
?>
<div class="hb-grid hb-grid-4" style="margin-bottom:16px">
  <div class="hb-card hb-stat"><div class="ico"><i data-lucide="package" class="h-5 w-5"></i></div><div><div class="num"><?= $tot['available'] ?></div><div class="lbl">In the store now</div></div></div>
  <div class="hb-card hb-stat"><div class="ico"><i data-lucide="users" class="h-5 w-5"></i></div><div><div class="num"><?= $tot['with_field'] ?></div><div class="lbl">With field users</div></div></div>
  <div class="hb-card hb-stat"><div class="ico"><i data-lucide="gift" class="h-5 w-5"></i></div><div><div class="num"><?= $tot['given'] ?></div><div class="lbl">Given to doctors</div></div></div>
  <div class="hb-card hb-stat"><div class="ico"><i data-lucide="check" class="h-5 w-5"></i></div><div><div class="num"><?= $tot['total_in'] ?></div><div class="lbl">Total ever added</div></div></div>
</div>

<?php if (has_role('super_admin')): ?>
<div class="hb-grid hb-grid-2" style="margin-bottom:16px">
  <form class="hb-card" method="post" action="<?= site_url('admin/gifts/stock') ?>">
    <?= csrf_field() ?>
    <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">Add gift stock</h2>
    <div class="hb-field"><label>Existing gift</label><select class="hb-select" name="gift_item_id" id="stockItem"><option value="">Select a gift…</option><?php foreach ($bal as $b): ?><option value="<?= $b['id'] ?>"><?= esc($b['name']) ?><?= $b['is_active'] ? '' : ' (inactive)' ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>…or a new gift</label><input class="hb-input" name="new_item" id="stockNew" placeholder="e.g. Branded umbrella" autocomplete="off"></div>
    <div class="hb-form-grid">
      <div class="hb-field"><label>Quantity <span class="req">*</span></label><input class="hb-input" type="number" min="1" name="qty" required placeholder="e.g. 100"></div>
      <div class="hb-field"><label>Note</label><input class="hb-input" name="note" placeholder="Supplier, invoice no…"></div>
    </div>
    <button class="hb-btn hb-btn-primary">Add to stock</button>
  </form>

  <form class="hb-card" method="post" action="<?= site_url('admin/gifts/stock/write-off') ?>" data-confirm="Remove these units from stock? This cannot be undone.">
    <?= csrf_field() ?>
    <h2 style="font-size:16px;font-weight:700;margin:0 0 4px">Write off damaged / lost stock</h2>
    <p class="hb-sub" style="margin:0 0 12px">Removes units from the store and records why.</p>
    <div class="hb-field"><label>Gift <span class="req">*</span></label><select class="hb-select" name="gift_item_id" required><option value="">Select…</option><?php foreach ($bal as $b): if ($b['available'] > 0): ?><option value="<?= $b['id'] ?>"><?= esc($b['name']) ?> (<?= $b['available'] ?> in store)</option><?php endif; endforeach; ?></select></div>
    <div class="hb-form-grid">
      <div class="hb-field"><label>Quantity <span class="req">*</span></label><input class="hb-input" type="number" min="1" name="qty" required></div>
      <div class="hb-field"><label>Reason <span class="req">*</span></label><input class="hb-input" name="note" required placeholder="Damaged, expired…"></div>
    </div>
    <button class="hb-btn hb-btn-outline">Write off</button>
  </form>
</div>
<?php endif; ?>

<div class="hb-card hb-card-flush" style="margin-bottom:16px">
  <div class="hb-card-head"><h2>Balance by gift</h2><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/gifts/log') ?>">View movement log</a></div>
  <div class="hb-table-wrap"><table class="hb-table">
    <thead><tr><th>Gift</th><th>Total added</th><th>In the store</th><th>With field users</th><th>Given to doctors</th><th>Written off</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($bal as $b): ?>
      <tr><td><b><?= esc($b['name']) ?></b> <?= $b['is_active'] ? '' : status_badge('inactive') ?></td>
        <td><?= (int) $b['total_in'] ?></td>
        <td><span class="hb-badge <?= $b['available'] > 0 ? 'hb-badge-success' : 'hb-badge-danger' ?>"><?= $b['available'] ?></span></td>
        <td><?= $b['with_field'] ?></td><td><?= (int) $b['given'] ?></td><td><?= (int) $b['written_off'] ?></td>
        <td><?php if (has_role('super_admin')): ?>
          <form method="post" data-confirm="<?= $b['is_active'] ? 'Deactivate this gift? It can no longer be requested.' : 'Activate this gift?' ?>" action="<?= site_url('admin/gifts/items/' . $b['id'] . '/toggle') ?>"><?= csrf_field() ?>
            <button class="hb-btn hb-btn-outline hb-btn-sm"><?= $b['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (! $bal): ?><tr><td colspan="7" class="hb-empty">No gifts yet. Add your first stock above.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="hb-card hb-card-flush" style="margin-bottom:16px" id="user-stock">
    <div class="hb-card-head"><h2>Gift stock of each field user</h2></div>
    <div class="hb-table-wrap"><table class="hb-table">
      <thead><tr><th>Field user</th><th>Gift</th><th>Received</th><th>Given to doctors</th><th>Returned</th><th>Still holding</th><th>Take back</th></tr></thead>
      <tbody>
      <?php foreach ($holdings as $h): $free = max(0, (int) $h['holding'] - (int) $h['waiting']); ?><tr><td><a href="<?= site_url('admin/gifts/history?user=' . $h['field_user_id'] . '&item=' . $h['item_id']) ?>" style="color:inherit" title="See which doctors got them"><b><?= esc($h['user_name']) ?></b></a></td><td><?= esc($h['item_name']) ?></td>
        <td><?= (int) $h['received'] ?></td><td><?= (int) $h['given'] ?></td><td><?= (int) $h['returned'] ?></td>
        <td><span class="hb-badge <?= (int) $h['holding'] > 0 ? 'hb-badge-warning' : 'hb-badge-success' ?>"><?= (int) $h['holding'] ?></span><?= (int) $h['waiting'] ? ' <span class="hb-sub">' . (int) $h['waiting'] . ' waiting to be confirmed</span>' : '' ?></td>
        <td><?php if ($free > 0): ?><form method="post" class="hb-actions" data-confirm="Have you received these gifts back from the field user?" action="<?= site_url('admin/gifts/take-back') ?>"><?= csrf_field() ?>
          <input type="hidden" name="field_user_id" value="<?= (int) $h['field_user_id'] ?>"><input type="hidden" name="gift_item_id" value="<?= (int) $h['item_id'] ?>">
          <input class="hb-input" type="number" name="qty" min="1" max="<?= $free ?>" value="<?= $free ?>" title="Quantity received back" style="min-height:32px;width:70px"><button class="hb-btn hb-btn-outline hb-btn-sm">Received back</button></form><?php endif; ?></td></tr><?php endforeach; ?>
      <?php if (! $holdings): ?><tr><td colspan="7" class="hb-empty">No gifts have been issued to field users yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
  <div class="hb-card hb-card-flush">
    <div class="hb-card-head"><h2>Recent stock changes</h2></div>
    <div class="hb-table-wrap"><table class="hb-table">
      <thead><tr><th>When</th><th>Gift</th><th>Change</th><th>Note</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $m): ?><tr><td><?= esc(date('d M H:i', strtotime($m['created_at']))) ?></td><td><?= esc($m['item_name']) ?></td>
        <td><?= $m['type'] === 'stock_in' ? '<b style="color:#17703b">+' . (int) $m['qty'] . '</b>' : '<b style="color:#b02020">−' . (int) $m['qty'] . '</b>' ?></td><td><?= esc($m['note'] ?? '') ?></td></tr><?php endforeach; ?>
      <?php if (! $recent): ?><tr><td colspan="4" class="hb-empty">No stock added yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
<script>
(function () {
  var sel = document.getElementById('stockItem'), nw = document.getElementById('stockNew');
  if (!sel || !nw) return;
  nw.addEventListener('input', function () { if (nw.value.trim()) sel.value = ''; });
  sel.addEventListener('change', function () { if (sel.value) nw.value = ''; });
})();
</script>
<?= $this->endSection() ?>
