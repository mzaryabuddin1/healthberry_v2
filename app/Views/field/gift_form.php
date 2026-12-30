<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<form class="hbf-card" method="post" action="<?= site_url('field/gifts') ?>" novalidate>
  <?= csrf_field() ?>
  <div class="hbf-field"><label for="giftName">Gift *</label>
    <div class="hb-suggest" data-suggest>
      <input type="hidden" name="gift_item_id" id="giftItem" value="<?= esc(old('gift_item_id'), 'attr') ?>">
      <input class="hb-suggest-input" id="giftName" name="gift_name" data-suggest-input value="<?= esc(old('gift_name')) ?>" required autocomplete="off" placeholder="Select or type a gift">
      <div class="hb-suggest-list" id="giftList" hidden></div>
    </div>
    <div class="hbf-muted" id="stockHint" style="margin-top:4px"></div></div>
  <div class="hbf-field"><label>Quantity *</label><input type="number" min="1" name="qty" value="<?= esc(old('qty', 1)) ?>" required inputmode="numeric"></div>
  <div class="hbf-field"><label>Needed by</label><input type="date" name="expected_date" min="<?= date('Y-m-d') ?>" value="<?= esc(old('expected_date')) ?>"></div>
  <div class="hbf-field"><label>Why do you need it? (optional)</label><textarea class="hbf-textarea" name="note" rows="2" placeholder="e.g. For this week's visits"><?= esc(old('note')) ?></textarea></div>
  <button class="hbf-btn">Send request</button>
  <p class="hbf-muted" style="text-align:center;margin:10px 0 0">Once approved, the gifts are added to your account.</p>
</form>
<script>
(function () {
  var items = <?= json_encode(array_map(static fn ($i) => [
      'id' => (int) $i['id'],
      'name' => $i['name'],
      'stock' => (int) ($stock[(int) $i['id']] ?? 0),
  ], $items), JSON_UNESCAPED_UNICODE) ?>;
  var input = document.getElementById('giftName'), idIn = document.getElementById('giftItem');
  var list = document.getElementById('giftList'), hint = document.getElementById('stockHint');
  var active = -1;
  function find(name) {
    var q = (name || '').toLowerCase().trim();
    return items.filter(function (i) { return i.name.toLowerCase() === q; })[0] || null;
  }
  function hintFor(item, typed) {
    if (item) {
      hint.textContent = item.stock > 0 ? item.stock + ' in stock' : 'Out of stock right now – you can still request it, but approval has to wait for new stock.';
      hint.style.color = item.stock > 0 ? '' : '#b02020';
      return;
    }
    hint.style.color = '';
    hint.textContent = typed ? 'This gift is not in the list. It will be added when you send the request.' : '';
  }
  function sync() {
    var item = find(input.value);
    idIn.value = item ? String(item.id) : '';
    hintFor(item, input.value.trim());
  }
  function render() {
    var q = input.value.toLowerCase().trim(), exact = false;
    list.innerHTML = '';
    active = -1;
    items.forEach(function (item) {
      if (q && item.name.toLowerCase().indexOf(q) < 0) return;
      if (item.name.toLowerCase() === q) exact = true;
      var d = document.createElement('div');
      d.className = 'hb-suggest-opt';
      d.dataset.id = String(item.id);
      d.textContent = item.name + ' (' + item.stock + ' available)';
      list.appendChild(d);
    });
    if (q && !exact) {
      var add = document.createElement('div');
      add.className = 'hb-suggest-opt';
      add.dataset.add = '1';
      add.textContent = 'Add "' + input.value.trim() + '"';
      list.appendChild(add);
    }
    list.hidden = list.children.length === 0;
  }
  function close() { list.hidden = true; active = -1; }
  function pick(opt) {
    if (opt.dataset.add) input.value = input.value.trim();
    else {
      var item = items.filter(function (i) { return String(i.id) === opt.dataset.id; })[0];
      if (item) input.value = item.name;
    }
    sync();
    close();
  }
  function mark(i) {
    var opts = list.querySelectorAll('.hb-suggest-opt');
    if (!opts.length) return;
    active = (i + opts.length) % opts.length;
    Array.prototype.forEach.call(opts, function (el, k) { el.classList.toggle('act', k === active); });
    opts[active].scrollIntoView({ block: 'nearest' });
  }
  input.addEventListener('focus', render);
  input.addEventListener('input', function () { sync(); render(); });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (list.hidden) render(); mark(active + 1); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active - 1); }
    else if (e.key === 'Enter' && !list.hidden && active >= 0) { e.preventDefault(); pick(list.querySelectorAll('.hb-suggest-opt')[active]); }
    else if (e.key === 'Escape') close();
  });
  list.addEventListener('pointerdown', function (e) {
    var opt = e.target.closest('.hb-suggest-opt');
    if (!opt) return;
    e.preventDefault();
    pick(opt);
  });
  input.addEventListener('blur', function () { setTimeout(close, 120); });
  if (idIn.value) {
    var old = items.filter(function (i) { return String(i.id) === String(idIn.value); })[0];
    if (old && !input.value) input.value = old.name;
  }
  sync();
})();
</script>
<?= $this->endSection() ?>
