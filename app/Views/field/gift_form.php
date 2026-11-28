<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<form class="hbf-card" method="post" action="<?= site_url('field/gifts') ?>" novalidate>
  <?= csrf_field() ?>
  <div class="hbf-field"><label>Doctor *</label>
    <select name="doctor_id" required><option value="">Select doctor</option>
      <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= (string) old('doctor_id') === (string) $d['id'] ? 'selected' : '' ?>><?= esc($d['name']) ?><?= $d['area'] ? ' – ' . esc($d['area']) : '' ?></option><?php endforeach; ?>
    </select></div>
  <div class="hbf-field"><label>Gift *</label>
    <select name="gift_item_id" id="giftItem" required><option value="">Select gift</option>
      <?php foreach ($items as $i): $n = (int) ($stock[(int) $i['id']] ?? 0); ?>
        <option value="<?= $i['id'] ?>" data-stock="<?= $n ?>" <?= (string) old('gift_item_id') === (string) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?> (<?= $n ?> available)</option>
      <?php endforeach; ?>
    </select>
    <div class="hbf-muted" id="stockHint" style="margin-top:4px"></div></div>
  <div class="hbf-field"><label>Quantity *</label><input type="number" min="1" name="qty" value="<?= esc(old('qty', 1)) ?>" required inputmode="numeric"></div>
  <div class="hbf-field"><label>Needed by</label><input type="date" name="expected_date" min="<?= date('Y-m-d') ?>" value="<?= esc(old('expected_date')) ?>"></div>
  <div class="hbf-field"><label>Why do you need it? (optional)</label><textarea class="hbf-textarea" name="note" rows="2" placeholder="e.g. Doctor's clinic anniversary"><?= esc(old('note')) ?></textarea></div>
  <button class="hbf-btn">Send request</button>
  <p class="hbf-muted" style="text-align:center;margin:10px 0 0">An admin must approve it before you can hand it over.</p>
</form>
<script>
(function () {
  var s = document.getElementById('giftItem'), h = document.getElementById('stockHint'), q = document.querySelector('[name=qty]');
  function upd() {
    var o = s.selectedOptions[0], n = o && o.dataset.stock !== undefined ? +o.dataset.stock : null;
    if (n === null) { h.textContent = ''; return; }
    h.textContent = n > 0 ? n + ' in stock' : 'Out of stock right now – you can still request it, but approval has to wait for new stock.';
    h.style.color = n > 0 ? '' : '#b02020';
  }
  s.addEventListener('change', upd); upd();
})();
</script>
<?= $this->endSection() ?>
