<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<a class="hbf-btn" href="<?= site_url('field/gifts/new') ?>" style="margin-bottom:14px"><?= icon('plus', 18) ?> Request a gift</a>

<?php foreach ($rows as $g): ?>
  <div class="hbf-card">
    <div class="hbf-row"><h3><?= esc($g['gift_name']) ?> × <?= $g['qty'] ?></h3><?= status_badge($g['status']) ?></div>
    <div class="hbf-muted">For <?= esc($g['doctor_name']) ?><?= $g['expected_date'] ? ' · by ' . esc(date('d M', strtotime($g['expected_date']))) : '' ?></div>

    <?php if ($g['status'] === 'requested'): ?>
      <div class="hbf-note wait">Waiting for approval. You can hand it over once it is approved.</div>
      <form method="post" data-confirm="Cancel this request?" action="<?= site_url("field/gifts/{$g['id']}/cancel") ?>" style="margin-top:10px"><?= csrf_field() ?>
        <button class="hbf-btn alt sm">Cancel request</button></form>

    <?php elseif ($g['status'] === 'assigned'): ?>
      <div class="hbf-note ok">Approved – you can give this to the doctor.</div>
      <form method="post" data-confirm="Confirm this gift was handed over?" action="<?= site_url("field/gifts/{$g['id']}/handover") ?>" style="margin-top:10px"><?= csrf_field() ?>
        <div class="hbf-field"><label>Quantity given</label><input type="number" min="1" max="<?= (int) $g['qty'] ?>" name="given_qty" value="<?= $g['qty'] ?>"></div>
        <div class="hbf-field"><label>Handover note / reason if not given</label><input name="note"><input type="hidden" name="reason" value=""></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
          <button class="hbf-btn" name="do" value="given">Given</button>
          <button class="hbf-btn alt" name="do" value="not_given" onclick="this.form.reason.value=this.form.note.value;">Not given</button>
        </div>
      </form>

    <?php elseif ($g['status'] === 'given'): ?>
      <div class="hbf-muted">Given <?= esc(date('d M H:i', strtotime($g['given_at']))) ?> · qty <?= (int) $g['given_qty'] ?></div>
    <?php elseif (in_array($g['status'], ['rejected', 'not_given', 'cancelled'], true) && $g['reason']): ?>
      <div class="hbf-note bad"><?= esc($g['reason']) ?></div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (! $rows): ?><div class="hbf-card hbf-muted" style="text-align:center">No gift requests yet. Tap “Request a gift” to ask for one.</div><?php endif; ?>
<?= $this->endSection() ?>
