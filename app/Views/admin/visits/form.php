<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<?php
$oldType = old('target_type', 'doctor');
$oldDocs = array_map('intval', (array) old('doctor_ids', []));
$oldChem = array_map('intval', (array) old('chemist_ids', []));
$oldDays = array_map('intval', (array) old('days', []));
$dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'];
?>
<form class="hb-plan" method="post" action="<?= site_url('admin/visits') ?>" id="planForm" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="target_type" id="ttype" value="<?= esc($oldType) ?>">

  <div class="hb-plan-main">
    <!-- 1. Who -->
    <section class="hb-card hb-step">
      <div class="hb-step-h"><span class="n">1</span><div><h2>Who will do the visits?</h2><p>Pick the team member this plan is for.</p></div></div>
      <select class="hb-select" name="assigned_to" id="assignee" required>
        <?php foreach ($users as $u): ?>
          <option value="<?= $u['id'] ?>" <?= (string) old('assigned_to') === (string) $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?> · <?= esc(role_label($u['role'])) ?><?= (int) $u['id'] === (int) $me['id'] ? ' (me)' : '' ?></option>
        <?php endforeach; ?>
      </select>
    </section>

    <!-- 2. Whom -->
    <section class="hb-card hb-step">
      <div class="hb-step-h"><span class="n">2</span><div><h2>Whom will they visit?</h2><p><?= ! empty($city) ? 'Doctors and chemists in ' . esc($city) . '.' : 'Tick one or many. Only active records are listed.' ?></p></div></div>
      <div class="hb-seg" role="tablist">
        <button type="button" data-type="doctor" class="<?= $oldType === 'doctor' ? 'on' : '' ?>">Doctors <span class="hb-pill" id="cDoc">0</span></button>
        <button type="button" data-type="chemist" class="<?= $oldType === 'chemist' ? 'on' : '' ?>">Chemists <span class="hb-pill" id="cChem">0</span></button>
      </div>
      <div class="hb-pick-tools">
        <input type="search" class="hb-input" id="pickSearch" placeholder="Search by name or area…" autocomplete="off">
        <button type="button" class="hb-btn hb-btn-outline hb-btn-sm" id="pickAll">Select shown</button>
        <button type="button" class="hb-btn hb-btn-outline hb-btn-sm" id="pickNone">Clear</button>
      </div>
      <div class="hb-picklist" id="list-doctor" style="<?= $oldType === 'doctor' ? '' : 'display:none' ?>">
        <?php foreach ($doctors as $d): ?>
          <label class="hb-pick" data-q="<?= esc(strtolower($d['name'] . ' ' . ($d['area'] ?? '') . ' ' . ($d['specialty'] ?? '')), 'attr') ?>">
            <input type="checkbox" name="doctor_ids[]" value="<?= $d['id'] ?>" <?= in_array((int) $d['id'], $oldDocs, true) ? 'checked' : '' ?> <?= $oldType === 'doctor' ? '' : 'disabled' ?>>
            <span><b><?= esc($d['name']) ?></b><small><?= esc(trim(($d['specialty'] ?? '') . ' · ' . ($d['area'] ?? ''), ' ·')) ?></small></span>
          </label>
        <?php endforeach; ?>
        <?php if (! $doctors): ?><div class="hb-empty">No active doctors yet.</div><?php endif; ?>
      </div>
      <div class="hb-picklist" id="list-chemist" style="<?= $oldType === 'chemist' ? '' : 'display:none' ?>">
        <?php foreach ($chemists as $d): ?>
          <label class="hb-pick" data-q="<?= esc(strtolower($d['shop_name'] . ' ' . ($d['area'] ?? '')), 'attr') ?>">
            <input type="checkbox" name="chemist_ids[]" value="<?= $d['id'] ?>" <?= in_array((int) $d['id'], $oldChem, true) ? 'checked' : '' ?> <?= $oldType === 'chemist' ? '' : 'disabled' ?>>
            <span><b><?= esc($d['shop_name']) ?></b><small><?= esc($d['area'] ?? '') ?></small></span>
          </label>
        <?php endforeach; ?>
        <?php if (! $chemists): ?><div class="hb-empty">No active chemists yet.</div><?php endif; ?>
      </div>
      <div class="hb-pick-none" id="pickNoMatch" style="display:none">Nothing matches your search.</div>
    </section>

    <!-- 3. When -->
    <section class="hb-card hb-step">
      <div class="hb-step-h"><span class="n">3</span><div><h2>When?</h2><p>One day, or repeat on chosen weekdays.</p></div></div>
      <div class="hb-form-grid">
        <div class="hb-field"><label>Start date <span class="req">*</span></label><input class="hb-input" type="date" name="visit_date" id="startDate" min="<?= date('Y-m-d') ?>" value="<?= esc(old('visit_date', date('Y-m-d'))) ?>" required>
          <div class="hb-chips"><button type="button" data-d="0">Today</button><button type="button" data-d="1">Tomorrow</button><button type="button" data-d="mon">Next Monday</button></div></div>
        <div class="hb-field"><label>Time window <span class="hb-opt">(optional)</span></label>
          <div style="display:flex;gap:8px;align-items:center"><input class="hb-input" type="time" name="window_start" id="wStart" value="<?= esc(old('window_start')) ?>"><span>to</span><input class="hb-input" type="time" name="window_end" id="wEnd" value="<?= esc(old('window_end')) ?>"></div>
          <div class="hb-filehint">Check-in is only allowed around this window.</div></div>
      </div>

      <label class="hb-switch"><input type="checkbox" id="repeatOn" <?= (old('end_date') || $oldDays) ? 'checked' : '' ?>><span></span> Repeat on weekdays</label>
      <div id="repeatBox" style="<?= (old('end_date') || $oldDays) ? '' : 'display:none' ?>">
        <div class="hb-days" style="margin:10px 0 6px">
          <?php foreach ($dayNames as $i => $n): ?>
            <label class="hb-day"><input type="checkbox" name="days[]" value="<?= $i ?>" <?= in_array($i, $oldDays, true) ? 'checked' : '' ?>><span><?= $n ?></span></label>
          <?php endforeach; ?>
        </div>
        <div class="hb-chips" style="margin-bottom:12px"><button type="button" data-days="1,2,3,4,5">Mon–Fri</button><button type="button" data-days="1,2,3,4,5,6">Mon–Sat</button><button type="button" data-days="">Clear days</button></div>
        <div class="hb-field" style="max-width:300px"><label>Repeat until</label><input class="hb-input" type="date" name="end_date" id="endDate" value="<?= esc(old('end_date')) ?>">
          <div class="hb-chips"><button type="button" data-until="7">+1 week</button><button type="button" data-until="14">+2 weeks</button><button type="button" data-until="30">+1 month</button></div></div>
      </div>
    </section>
  </div>

  <!-- Summary -->
  <aside class="hb-plan-side">
    <div class="hb-card hb-summary">
      <h2>Summary</h2>
      <div class="hb-sum-big"><b id="sumCount">0</b><span>visits will be created</span></div>
      <ul class="hb-sum-list">
        <li><span>For</span><b id="sumWho">—</b></li>
        <li><span>Visiting</span><b id="sumTargets">Nothing selected</b></li>
        <li><span>Days</span><b id="sumDays">—</b></li>
        <li><span>Time</span><b id="sumTime">Any time</b></li>
      </ul>
      <div class="hb-sum-warn" id="sumWarn" style="display:none"></div>
      <div class="hb-actions" style="margin-top:14px"><button class="hb-btn hb-btn-primary" id="submitBtn" type="submit" style="flex:1">Create visits</button></div>
      <a class="hb-sum-link" href="<?= site_url('admin/visits/copy') ?>">Need the same plan for someone else? <b>Copy a plan →</b></a>
      <a class="hb-sum-link" href="<?= site_url('admin/visits') ?>">Cancel</a>
    </div>
  </aside>
</form>

<script>
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var form = $('#planForm'), type = $('#ttype').value || 'doctor';
  var start = $('#startDate'), end = $('#endDate'), repeatOn = $('#repeatOn');

  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function parse(v) { var p = v.split('-'); return p.length === 3 ? new Date(+p[0], +p[1] - 1, +p[2]) : null; }
  function addDays(d, n) { var x = new Date(d); x.setDate(x.getDate() + n); return x; }
  function fmt(d) { return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }); }

  function activeList() { return $('#list-' + type); }
  function picked() { return $$('input[type=checkbox]:checked', activeList()); }

  function dates() {
    var s = parse(start.value); if (!s) return [];
    var days = $$('input[name="days[]"]:checked').map(function (i) { return +i.value; });
    if (!repeatOn.checked || !end.value || !days.length) return [s];
    var e = parse(end.value), cap = addDays(s, 92), out = [];
    if (!e) return [s];
    if (e > cap) e = cap;
    for (var d = new Date(s); d <= e; d = addDays(d, 1)) if (days.indexOf(d.getDay()) !== -1) out.push(new Date(d));
    return out;
  }

  function update() {
    var n = picked().length, ds = dates(), total = n * ds.length;
    $('#cDoc').textContent = $$('input[type=checkbox]:checked', $('#list-doctor')).length;
    $('#cChem').textContent = $$('input[type=checkbox]:checked', $('#list-chemist')).length;
    $('#sumCount').textContent = total;
    $('#sumWho').textContent = $('#assignee').selectedOptions[0] ? $('#assignee').selectedOptions[0].text.split(' · ')[0] : '—';
    $('#sumTargets').textContent = n ? n + ' ' + type + (n > 1 ? 's' : '') : 'Nothing selected';
    $('#sumDays').textContent = !ds.length ? 'No matching days' : ds.length === 1 ? fmt(ds[0]) : ds.length + ' days · ' + fmt(ds[0]) + ' → ' + fmt(ds[ds.length - 1]);
    var a = $('#wStart').value, b = $('#wEnd').value;
    $('#sumTime').textContent = a && b ? a + ' – ' + b : a || b ? (a || b) : 'Any time';
    var w = $('#sumWarn'), msg = '';
    if (repeatOn.checked && !ds.length) msg = 'Pick at least one weekday and a "repeat until" date.';
    else if (total > 500) msg = 'More than 500 visits at once is not allowed. Shorten the range or pick fewer.';
    else if (a && b && b <= a) msg = 'The window end must be after the start.';
    w.style.display = msg ? '' : 'none'; w.textContent = msg;
    var btn = $('#submitBtn'); btn.disabled = !n || !total || !!msg;
    btn.textContent = !n ? 'Select who to visit' : total ? 'Create ' + total + ' visit' + (total > 1 ? 's' : '') : 'Create visits';
  }

  // Doctors / Chemists tabs
  $$('.hb-seg button').forEach(function (b) {
    b.addEventListener('click', function () {
      type = b.dataset.type; $('#ttype').value = type;
      $$('.hb-seg button').forEach(function (x) { x.classList.toggle('on', x === b); });
      ['doctor', 'chemist'].forEach(function (t) {
        var l = $('#list-' + t); l.style.display = t === type ? '' : 'none';
        $$('input[type=checkbox]', l).forEach(function (i) { i.disabled = t !== type; });
      });
      $('#pickSearch').value = ''; filter(); update();
    });
  });

  // Search / select shown / clear
  function filter() {
    var q = $('#pickSearch').value.trim().toLowerCase(), shown = 0;
    $$('.hb-pick', activeList()).forEach(function (l) { var ok = !q || l.dataset.q.indexOf(q) !== -1; l.style.display = ok ? '' : 'none'; if (ok) shown++; });
    $('#pickNoMatch').style.display = shown || !$$('.hb-pick', activeList()).length ? 'none' : '';
  }
  $('#pickSearch').addEventListener('input', filter);
  $('#pickAll').addEventListener('click', function () { $$('.hb-pick', activeList()).forEach(function (l) { if (l.style.display !== 'none') $('input', l).checked = true; }); update(); });
  $('#pickNone').addEventListener('click', function () { $$('input[type=checkbox]', activeList()).forEach(function (i) { i.checked = false; }); update(); });

  // Quick date chips
  $$('[data-d]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = new Date(); t.setHours(0, 0, 0, 0);
      if (b.dataset.d === 'mon') { var add = (8 - t.getDay()) % 7 || 7; t = addDays(t, add); } else t = addDays(t, +b.dataset.d);
      start.value = iso(t); update();
    });
  });
  $$('[data-days]').forEach(function (b) {
    b.addEventListener('click', function () {
      var set = b.dataset.days ? b.dataset.days.split(',') : [];
      $$('input[name="days[]"]').forEach(function (i) { i.checked = set.indexOf(i.value) !== -1; });
      if (set.length && !end.value) end.value = iso(addDays(parse(start.value) || new Date(), 28));
      update();
    });
  });
  $$('[data-until]').forEach(function (b) {
    b.addEventListener('click', function () { end.value = iso(addDays(parse(start.value) || new Date(), +b.dataset.until)); update(); });
  });

  repeatOn.addEventListener('change', function () {
    $('#repeatBox').style.display = repeatOn.checked ? '' : 'none';
    if (repeatOn.checked && !end.value) { end.value = iso(addDays(parse(start.value) || new Date(), 28)); }
    update();
  });
  form.addEventListener('input', update); form.addEventListener('change', update);

  // Repeat fields are not sent while "Repeat" is off (disabled inputs are skipped on submit).
  function syncRepeat() { end.disabled = !repeatOn.checked; $$('input[name="days[]"]').forEach(function (i) { i.disabled = !repeatOn.checked; }); }
  repeatOn.addEventListener('change', syncRepeat); syncRepeat();

  filter(); update();
})();
</script>
<?= $this->endSection() ?>
