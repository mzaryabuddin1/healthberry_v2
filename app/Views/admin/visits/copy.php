<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$monday = date('Y-m-d', strtotime('monday this week'));
$sunday = date('Y-m-d', strtotime('sunday this week'));
$oldTo  = array_map('intval', (array) old('to_users', []));
?>
<form class="hb-plan" method="post" action="<?= site_url('admin/visits/copy') ?>" id="copyForm" novalidate>
  <?= csrf_field() ?>
  <div class="hb-plan-main">
    <section class="hb-card hb-step">
      <div class="hb-step-h"><span class="n">1</span><div><h2>Which plan do you want to copy?</h2><p>Choose the user and the dates of the visits to reuse.</p></div></div>
      <div class="hb-form-grid">
        <div class="hb-field"><label>Copy from <span class="req">*</span></label>
          <select class="hb-select" name="from_user" id="fromUser" required><option value="">Select user</option>
            <?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= (string) old('from_user') === (string) $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?> · <?= esc(role_label($u['role'])) ?></option><?php endforeach; ?>
          </select></div>
        <div class="hb-field"><label>From date <span class="req">*</span></label><input class="hb-input" type="date" name="from" id="dFrom" value="<?= esc(old('from', $monday)) ?>" required></div>
        <div class="hb-field"><label>To date <span class="req">*</span></label><input class="hb-input" type="date" name="to" id="dTo" value="<?= esc(old('to', $sunday)) ?>" required></div>
      </div>
      <div class="hb-chips"><button type="button" data-range="week">This week</button><button type="button" data-range="next">Next week</button><button type="button" data-range="month">This month</button></div>
      <div class="hb-copy-prev" id="prev"><span class="hb-muted">Choose a user to preview their visits.</span></div>
    </section>

    <section class="hb-card hb-step">
      <div class="hb-step-h"><span class="n">2</span><div><h2>Who should get the same plan?</h2><p>Select one or more users. Their existing visits are never overwritten.</p></div></div>
      <div class="hb-pick-tools"><input type="search" class="hb-input" id="uSearch" placeholder="Search users…" autocomplete="off">
        <button type="button" class="hb-btn hb-btn-outline hb-btn-sm" id="uAll">Select all</button><button type="button" class="hb-btn hb-btn-outline hb-btn-sm" id="uNone">Clear</button></div>
      <div class="hb-picklist" id="uList">
        <?php foreach ($users as $u): ?>
          <label class="hb-pick" data-u="<?= $u['id'] ?>" data-q="<?= esc(strtolower($u['name']), 'attr') ?>">
            <input type="checkbox" name="to_users[]" value="<?= $u['id'] ?>" <?= in_array((int) $u['id'], $oldTo, true) ? 'checked' : '' ?>>
            <span><b><?= esc($u['name']) ?></b><small><?= esc(role_label($u['role'])) ?><?= (int) $u['id'] === (int) $me['id'] ? ' · needs Super Admin approval' : '' ?></small></span>
          </label>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="hb-card hb-step">
      <div class="hb-step-h"><span class="n">3</span><div><h2>On which dates?</h2><p>Reuse the same dates, or move the whole plan to a new start date.</p></div></div>
      <label class="hb-radio"><input type="radio" name="mode" value="same" <?= old('mode', 'same') === 'same' ? 'checked' : '' ?>> <span>Same dates <small>(only dates from today onwards are copied)</small></span></label>
      <label class="hb-radio"><input type="radio" name="mode" value="shift" <?= old('mode') === 'shift' ? 'checked' : '' ?>> <span>Shift the plan so it starts on</span>
        <input class="hb-input" type="date" name="new_start" id="newStart" min="<?= date('Y-m-d') ?>" value="<?= esc(old('new_start', date('Y-m-d', strtotime('monday next week')))) ?>" style="max-width:190px"></label>
    </section>
  </div>

  <aside class="hb-plan-side">
    <div class="hb-card hb-summary">
      <h2>Summary</h2>
      <div class="hb-sum-big"><b id="sCount">0</b><span>visits will be copied</span></div>
      <ul class="hb-sum-list">
        <li><span>From</span><b id="sFrom">—</b></li>
        <li><span>To</span><b id="sTo">No one selected</b></li>
        <li><span>Total</span><b id="sTotal">0 visits</b></li>
      </ul>
      <div class="hb-actions" style="margin-top:14px"><button class="hb-btn hb-btn-primary" id="copyBtn" type="submit" style="flex:1" data-confirm="Copy this plan to the selected users?">Copy plan</button></div>
      <a class="hb-sum-link" href="<?= site_url('admin/visits') ?>">Cancel</a>
    </div>
  </aside>
</form>

<script>
(function () {
  var $ = function (s) { return document.querySelector(s); }, $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };
  var from = $('#fromUser'), a = $('#dFrom'), b = $('#dTo'), cnt = 0, timer = null;
  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  // The source user cannot also be a target.
  function syncTargets() {
    $$('#uList .hb-pick').forEach(function (l) {
      var same = l.dataset.u === from.value; l.classList.toggle('is-off', same);
      var i = l.querySelector('input'); i.disabled = same; if (same) i.checked = false;
    });
  }

  function summary() {
    var n = $$('#uList input:checked').length;
    $('#sCount').textContent = cnt * n;
    $('#sFrom').textContent = from.value ? from.selectedOptions[0].text.split(' · ')[0] : '—';
    $('#sTo').textContent = n ? n + ' user' + (n > 1 ? 's' : '') : 'No one selected';
    $('#sTotal').textContent = cnt + ' visit' + (cnt === 1 ? '' : 's') + ' × ' + n + ' user' + (n === 1 ? '' : 's');
    $('#copyBtn').disabled = !cnt || !n;
  }

  function preview() {
    clearTimeout(timer);
    timer = setTimeout(function () {
      var box = $('#prev');
      if (!from.value || !a.value || !b.value) { cnt = 0; box.innerHTML = '<span class="hb-muted">Choose a user to preview their visits.</span>'; return summary(); }
      fetch('<?= site_url('admin/visits/copy-preview') ?>?from_user=' + from.value + '&from=' + a.value + '&to=' + b.value, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          cnt = j.count;
          if (!j.count) box.innerHTML = '<span class="hb-muted">No visits found for that user in these dates.</span>';
          else box.innerHTML = '<b>' + j.count + ' visit' + (j.count > 1 ? 's' : '') + ' found</b><ul>' + j.items.map(function (i) { return '<li><span>' + esc(i.date) + '</span>' + esc(i.name) + '<em>' + esc(i.type) + '</em></li>'; }).join('') + '</ul>' + (j.count > j.items.length ? '<div class="hb-muted">…and ' + (j.count - j.items.length) + ' more</div>' : '');
          summary();
        }).catch(function () { box.innerHTML = '<span class="hb-muted">Could not load the preview.</span>'; });
    }, 250);
  }

  [from, a, b].forEach(function (e) { e.addEventListener('change', function () { syncTargets(); preview(); summary(); }); });
  $$('#uList input').forEach(function (i) { i.addEventListener('change', summary); });
  $('#uAll').addEventListener('click', function () { $$('#uList .hb-pick').forEach(function (l) { var i = l.querySelector('input'); if (l.style.display !== 'none' && !i.disabled) i.checked = true; }); summary(); });
  $('#uNone').addEventListener('click', function () { $$('#uList input').forEach(function (i) { i.checked = false; }); summary(); });
  $('#uSearch').addEventListener('input', function () { var q = this.value.trim().toLowerCase(); $$('#uList .hb-pick').forEach(function (l) { l.style.display = !q || l.dataset.q.indexOf(q) !== -1 ? '' : 'none'; }); });
  $$('[data-range]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var t = new Date(); t.setHours(0, 0, 0, 0);
      var mon = new Date(t); mon.setDate(t.getDate() - ((t.getDay() + 6) % 7));
      var s, e;
      if (btn.dataset.range === 'month') { s = new Date(t.getFullYear(), t.getMonth(), 1); e = new Date(t.getFullYear(), t.getMonth() + 1, 0); }
      else { if (btn.dataset.range === 'next') mon.setDate(mon.getDate() + 7); s = mon; e = new Date(mon); e.setDate(mon.getDate() + 6); }
      a.value = iso(s); b.value = iso(e); preview();
    });
  });
  $('#newStart').addEventListener('focus', function () { document.querySelector('input[name=mode][value=shift]').checked = true; });

  syncTargets(); preview(); summary();
})();
</script>
<?= $this->endSection() ?>
