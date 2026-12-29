<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php
$held   = array_filter($stock, static fn ($s) => (int) $s['holding'] > 0);
$usable = array_filter($held, static fn ($s) => (int) $s['holding'] - (int) $s['waiting'] > 0);
$today  = date('Y-m-d');

// Gift dropdown shared by the "give" and "return" forms; data-free caps the quantity box.
$giftOptions = static function () use ($usable): string {
    $html = count($usable) > 1 ? '<option value="">Select gift</option>' : '';
    foreach ($usable as $s) {
        $free = (int) $s['holding'] - (int) $s['waiting'];
        $sel  = (string) old('gift_item_id') === (string) $s['item_id'] ? ' selected' : '';
        $html .= '<option value="' . (int) $s['item_id'] . '" data-free="' . $free . '"' . $sel . '>' . esc($s['item_name']) . ' (' . $free . ' available)</option>';
    }
    return $html;
};
?>
<a class="hbf-btn" href="<?= site_url('field/gifts/new') ?>" style="margin-bottom:14px"><?= icon('plus', 18) ?> Request a gift</a>

<div class="hbf-card">
  <h3>Gifts with you now</h3>
  <?php foreach ($held as $s): ?>
    <div class="hbf-kv"><span><?= esc($s['item_name']) ?><?= (int) $s['waiting'] ? ' <small>(' . (int) $s['waiting'] . ' being returned)</small>' : '' ?></span><b><?= (int) $s['holding'] ?></b></div>
  <?php endforeach; ?>
  <?php if (! $held): ?><div class="hbf-muted">You are not holding any gifts. Request one and it appears here once approved.</div><?php endif; ?>
</div>

<?php if ($usable): ?>
  <div class="hbf-card">
    <h3>Give to a doctor</h3>
    <?php if (! $doctors): ?>
      <div class="hbf-note wait">There are no doctors in your visit plan. Plan a visit first.</div>
    <?php else: ?>
      <form method="post" data-confirm="Confirm this handover?" action="<?= site_url('field/gifts/give') ?>"><?= csrf_field() ?>
        <div class="hbf-field"><label>Gift *</label><select name="gift_item_id" class="js-gift" required><?= $giftOptions() ?></select></div>
        <div class="hbf-field"><label>Doctor from your visit plan *</label>
          <select name="doctor_id" required><option value="">Select doctor</option>
            <?php foreach ($doctors as $d):
                $when = $d['visit_date'] === $today ? 'today' : date('d M', strtotime($d['visit_date'])); ?>
              <option value="<?= (int) $d['id'] ?>" <?= (string) old('doctor_id') === (string) $d['id'] ? 'selected' : '' ?>><?= esc(doctor_label($d['name'], $d['city'] ?? '')) ?><?= $d['area'] ? ' – ' . esc($d['area']) : '' ?> (visit <?= $when ?>)</option>
            <?php endforeach; ?>
          </select></div>
        <div class="hbf-field"><label>Quantity *</label><input type="number" min="1" name="qty" value="<?= esc(old('qty', '')) ?>" required inputmode="numeric"></div>
        <div class="hbf-field"><label>Note (optional)</label><input name="note" value="<?= esc(old('note', '')) ?>"></div>
        <button class="hbf-btn">Give to doctor</button>
      </form>
    <?php endif; ?>
  </div>

  <details class="hbf-card">
    <summary style="cursor:pointer;font-weight:700">Return gifts to admin</summary>
    <form method="post" data-confirm="Send these gifts back to the admin?" action="<?= site_url('field/gifts/return') ?>" style="margin-top:10px"><?= csrf_field() ?>
      <div class="hbf-field"><label>Gift *</label><select name="gift_item_id" class="js-gift" required><?= $giftOptions() ?></select></div>
      <div class="hbf-field"><label>Quantity *</label><input type="number" min="1" name="qty" required inputmode="numeric"></div>
      <div class="hbf-field"><label>Note (optional)</label><input name="note" placeholder="e.g. extra units"></div>
      <button class="hbf-btn alt">Return gifts</button>
    </form>
  </details>
<?php endif; ?>

<?php foreach ($returns as $r): ?>
  <div class="hbf-card">
    <div class="hbf-row"><h3>Return: <?= esc($r['item_name']) ?> × <?= (int) $r['qty'] ?></h3><?= status_badge($r['status'] === 'waiting' ? 'waiting' : 'not_accepted') ?></div>
    <?php if ($r['status'] === 'waiting'): ?>
      <div class="hbf-note wait">Waiting for the admin to confirm.</div>
      <form method="post" data-confirm="Withdraw this return?" action="<?= site_url("field/gifts/returns/{$r['id']}/withdraw") ?>" style="margin-top:8px"><?= csrf_field() ?>
        <button class="hbf-btn alt sm">Withdraw return</button></form>
    <?php else: ?>
      <div class="hbf-note bad">Not accepted: <?= esc($r['reason']) ?></div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<?php if ($requests): ?>
  <h3 style="margin:18px 2px 8px;font-size:15px">My requests</h3>
  <?php foreach ($requests as $g):
      $issued = in_array($g['status'], ['assigned', 'given', 'not_given'], true); ?>
    <div class="hbf-card">
      <div class="hbf-row"><h3><?= esc($g['gift_name']) ?> × <?= (int) $g['qty'] ?></h3><?= status_badge($issued ? 'issued' : $g['status']) ?></div>
      <div class="hbf-muted"><?= $g['created_at'] ? esc(date('d M', strtotime($g['created_at']))) : '' ?><?= $g['expected_date'] ? ' · needed by ' . esc(date('d M', strtotime($g['expected_date']))) : '' ?></div>
      <?php if ($g['status'] === 'requested'): ?>
        <div class="hbf-note wait">Waiting for approval.</div>
        <form method="post" data-confirm="Cancel this request?" action="<?= site_url("field/gifts/{$g['id']}/cancel") ?>" style="margin-top:10px"><?= csrf_field() ?>
          <button class="hbf-btn alt sm">Cancel request</button></form>
      <?php elseif (! $issued && $g['reason']): ?>
        <div class="hbf-note bad"><?= esc($g['reason']) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($history): ?>
  <h3 style="margin:18px 2px 8px;font-size:15px">Given to doctors</h3>
  <div class="hbf-card">
    <?php foreach ($history as $h): ?>
      <div class="hbf-kv"><span><?= esc(date('d M', strtotime($h['created_at']))) ?> · <?= esc(! empty($h['doctor_name']) ? doctor_label($h['doctor_name'], $h['doctor_city'] ?? '') : '-') ?><?= $h['note'] ? '<br><small>' . esc($h['note']) . '</small>' : '' ?></span><b><?= esc($h['item_name']) ?> × <?= (int) $h['qty'] ?></b></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
(function () {
  document.querySelectorAll('select.js-gift').forEach(function (s) {
    var q = s.form.querySelector('[name=qty]');
    function cap() {
      var o = s.selectedOptions[0];
      if (o && o.dataset.free) { q.max = o.dataset.free; q.placeholder = 'up to ' + o.dataset.free; }
      else { q.removeAttribute('max'); q.placeholder = ''; }
    }
    s.addEventListener('change', cap); cap();
  });
})();
</script>
<?= $this->endSection() ?>
