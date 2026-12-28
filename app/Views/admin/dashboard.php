<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<?php if ($role !== 'sales_user'):
  $fFrom = (string) service('request')->getGet('from'); $fTo = (string) service('request')->getGet('to'); $fCity = trim((string) service('request')->getGet('city'));
?>
<form method="get" action="<?= site_url('admin') ?>" class="hb-card hb-filters" style="margin-bottom:16px;padding:14px 16px" id="dashFilter">
  <div class="hb-field"><label>From</label><input class="hb-input" type="date" name="from" value="<?= esc($fFrom) ?>" onchange="this.form.submit()"></div>
  <div class="hb-field"><label>To</label><input class="hb-input" type="date" name="to" value="<?= esc($fTo) ?>" onchange="this.form.submit()"></div>
  <div class="hb-field"><label>City</label>
    <select class="hb-select" name="city" onchange="this.form.submit()">
      <option value="">All cities</option>
      <?php foreach ($cities as $c): ?><option value="<?= esc($c) ?>" <?= strcasecmp($c, $fCity) === 0 ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
    </select></div>
  <?php if ($fFrom !== '' || $fTo !== '' || $fCity !== ''): ?><a class="hb-btn hb-btn-outline" href="<?= site_url('admin') ?>">Show all</a><?php endif; ?>
  <div class="hb-sub" style="margin-left:auto;align-self:center">Applies to the reports below the cards: <b><?= $fFrom !== '' || $fTo !== '' ? esc(($fFrom ?: 'start') . ' to ' . ($fTo ?: 'today')) : 'all dates' ?></b> &middot; <b><?= $fCity !== '' ? esc($fCity) : 'all cities' ?></b></div>
</form>
<?php endif; ?>

<?php if (isset($kpi)):
  $salesPct   = $kpi['target'] > 0 ? round($kpi['sales'] / $kpi['target'] * 100) : null;
  $presentPct = $kpi['strength'] ? round($kpi['present'] / $kpi['strength'] * 100) : 0;
?>
<div class="hb-grid hb-grid-kpi" style="margin-bottom:16px">
  <div class="hb-card hb-kpi">
    <?= info_tip('Every user account, including admin, managers, field users and sales users. The line below splits that total by role.') ?>
    <div class="lbl">Total users</div>
    <div class="num"><?= $kpi['users_total'] ?></div>
    <div class="sub"><?php
      $roleBits = [];
      foreach (['field_user' => 'field user', 'manager' => 'manager', 'super_admin' => 'admin', 'sales_user' => 'sales user'] as $roleKey => $label) {
          $n = (int) ($kpi['roles'][$roleKey] ?? 0);
          if ($n > 0) {
              $roleBits[] = $n . ' ' . $label . ($n === 1 ? '' : 's');
          }
      }
      echo esc(implode(' · ', $roleBits));
    ?></div>
  </div>
  <div class="hb-card hb-kpi">
    <?= info_tip("Doctors visited today (checked in or completed). The same doctor visited twice by the same person counts once. Chemist visits are not included.") ?>
    <div class="lbl">Today's doctor calls</div>
    <div class="num"><?= $kpi['calls'] ?></div>
    <div class="sub"><?= $kpi['planned'] ?> doctor <?= $kpi['planned'] === 1 ? 'visit' : 'visits' ?> planned today</div>
  </div>
  <div class="hb-card hb-kpi">
    <?= info_tip("Approved sales since the 1st of this month against this month's target. A manager's target covers the team, so team members' targets are not added on top of it.") ?>
    <div class="lbl">Monthly sales vs target</div>
    <div class="num"><?= money($kpi['sales']) ?></div>
    <?php if ($salesPct !== null): ?>
      <div class="sub">of <?= money($kpi['target']) ?> target (<?= $salesPct ?>%)</div>
      <div class="hb-progress"><span style="width:<?= min(100, $salesPct) ?>%"></span></div>
    <?php else: ?>
      <div class="sub">No target set for this month. <a href="<?= site_url('admin/targets') ?>" style="color:var(--hb-primary)">Set one</a></div>
    <?php endif; ?>
  </div>
  <div class="hb-card hb-kpi">
    <?= info_tip("Total strength is every active field user and manager. Present means they reached their daily doctor-call target today (or the Super Admin marked them present). People on approved leave are shown separately.") ?>
    <div class="lbl">Present vs total strength</div>
    <div class="num"><?= $kpi['present'] ?> <small>/ <?= $kpi['strength'] ?></small></div>
    <div class="sub"><?= $kpi['leave'] ? $kpi['leave'] . ' on leave · ' : '' ?><?= $kpi['strength'] - $kpi['present'] - $kpi['leave'] ?> below target (<?= $presentPct ?>% present) · <?= $kpi['team_calls'] ?> of <?= $kpi['call_target'] ?> calls done<?= $kpi['day_off'] ? ' · ' . esc($kpi['day_off']) : '' ?></div>
    <div class="hb-progress"><span style="width:<?= $presentPct ?>%"></span></div>
  </div>
</div>
<div class="hb-card" style="margin-bottom:16px">
  <h2 class="hb-cardtitle">Monthly sales vs target <small>(per month, PKR)</small> <?= info_tip('Approved sales of each month beside the target for that month. A target that runs over several months is split by the number of days in each.') ?></h2>
  <div id="cSalesTarget" style="min-height:280px"></div>
</div>
<?php endif; ?>

<div class="hb-grid hb-grid-4" style="margin-bottom:16px">
  <?php foreach ($stats as [$label, $num, $ico, $tip]): ?>
    <div class="hb-card hb-stat">
      <?= info_tip($tip) ?>
      <div class="ico"><i data-lucide="<?= $ico ?>" class="h-5 w-5"></i></div>
      <div><div class="num"><?= (int) $num ?></div><div class="lbl"><?= esc($label) ?></div></div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($role === 'sales_user'): ?>
  <div class="hb-card hb-card-flush">
    <div class="hb-card-head"><h2>Invoices <?= info_tip('The latest invoices. The ones waiting for your approval are listed first.') ?></h2><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/invoices') ?>">View all</a></div>
    <div class="hb-table-wrap">
      <table class="hb-table">
        <thead><tr><th>Invoice</th><th>Field user</th><th>Party</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($queue as $i): $waiting = $i['status'] === 'submitted'; ?>
          <tr><td>#<?= esc($i['invoice_no'] ?: $i['id']) ?></td><td><?= esc($i['field_name']) ?></td>
            <td><?= esc($i['doctor_name'] ?? $i['chemist_name'] ?? '-') ?></td><td><?= money($i['total']) ?></td><td><?= status_badge($i['status']) ?></td>
            <td><a class="hb-btn hb-btn-sm <?= $waiting ? 'hb-btn-primary' : 'hb-btn-outline' ?>" href="<?= site_url('admin/invoices/' . $i['id']) ?>"><?= $waiting ? 'Review' : 'Open' ?></a></td></tr>
        <?php endforeach; ?>
        <?php if (! $queue): ?><tr><td colspan="6" class="hb-empty">No invoices yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php else: ?>
  <div class="hb-grid hb-grid-2">
    <div class="hb-card">
      <h2 class="hb-cardtitle">Waiting for you <?= info_tip('Items that need your decision. Click a line to open the list.') ?></h2>
      <?php foreach ($approvals as [$label, $n, $url]): ?>
        <a href="<?= $url ?>" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgb(var(--surface-line));text-decoration:none;color:inherit">
          <span><?= esc($label) ?></span><span class="hb-badge <?= $n ? 'hb-badge-warning' : 'hb-badge-ink' ?>"><?= (int) $n ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="hb-card">
      <h2 class="hb-cardtitle">Target progress (current period) <?= info_tip('Approved sales of each person against their running target. For a manager the sales of the whole team count.') ?></h2>
      <?php foreach ($targets as $t): ?>
        <div style="margin-bottom:14px">
          <div style="display:flex;justify-content:space-between;font-size:14px"><b><?= esc($t['name']) ?></b><span><?= money($t['achieved']) ?> / <?= money($t['amount']) ?> (<?= $t['percent'] ?>%)</span></div>
          <div class="hb-progress"><span style="width:<?= min(100, $t['percent']) ?>%"></span></div>
        </div>
      <?php endforeach; ?>
      <?php if (! $targets): ?><div class="hb-empty">No active targets. <a href="<?= site_url('admin/targets') ?>" style="color:var(--hb-primary)">Set one</a>.</div><?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php if ($role !== 'sales_user'): ?>
<div class="hb-chartsec" id="chartSections" data-url="<?= site_url('admin/charts') ?>">
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#21aa5b"></span> Sales</h2>
    <div class="hb-pgrid three">
      <div class="hb-card"><h3 class="hb-ptitle">Sales by month <small>(PKR)</small> <?= info_tip('Approved sales per month, beside everything entered (all invoices except drafts and rejected).') ?></h3><div class="hb-chartbox"><div id="cSalesMonth"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Top sellers <?= info_tip('People with the highest approved sales in the chosen dates (top 8).') ?></h3><div class="hb-chartbox"><div id="cSalesTop"></div></div><div class="hb-chartnote" data-empty="cSalesTop">No approved sales for this selection.</div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Invoice pipeline <?= info_tip('Invoices created in the chosen dates grouped by the stage they are at now.') ?></h3><div class="hb-chartbox"><div id="cPipe"></div></div><div class="hb-chartnote" data-empty="cPipe">No invoices for this selection.</div></div>
    </div>
  </section>
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#3b82f6"></span> Field activity</h2>
    <div class="hb-pgrid two-one">
      <div class="hb-card"><h3 class="hb-ptitle">Valid doctor calls <small>(per day)</small> <?= info_tip('Doctors visited per day. The same doctor visited twice by the same person on one day counts once.') ?></h3><div class="hb-chartbox"><div id="cCalls"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Visit outcomes <?= info_tip('Visits in the chosen dates grouped by status: completed, planned, missed, cancelled and so on.') ?></h3><div class="hb-chartbox"><div id="cVisits"></div></div><div class="hb-chartnote" data-empty="cVisits">No visits for this selection.</div></div>
    </div>
  </section>
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#f59e0b"></span> Attendance</h2>
    <div class="hb-pgrid two-one">
      <div class="hb-card"><h3 class="hb-ptitle">Attendance rate <small>(% present, working days)</small> <?= info_tip('Share of field staff who were present (daily call target reached) each day. Weekly off days and holidays are left blank, and people on approved leave are not counted that day.') ?></h3><div class="hb-chartbox"><div id="cAtt"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Today by team <?= info_tip('For each team, how many people are present today, how many are on leave and how many have not reached their target.') ?></h3><div class="hb-chartbox"><div id="cTeams"></div></div><div class="hb-chartnote" data-empty="cTeams">No field users yet.</div></div>
    </div>
  </section>
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#0d9488"></span> Doctor specialities <small class="hb-sub">(approved sales)</small></h2>
    <div class="hb-pgrid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))">
      <div class="hb-card"><h3 class="hb-ptitle">Top product by speciality <small>(PKR)</small> <?= info_tip('For each doctor speciality, the product with the highest approved sales. Only sales made to doctors are counted.') ?></h3><div class="hb-chartbox"><div id="cSpecProduct"></div></div><div class="hb-chartnote" data-empty="cSpecProduct">No approved sales to doctors yet.</div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Top sales by speciality <small>(PKR)</small> <?= info_tip('Approved sales to doctors, added up by the doctor\'s speciality.') ?></h3><div class="hb-chartbox"><div id="cSpecSales"></div></div><div class="hb-chartnote" data-empty="cSpecSales">No approved sales to doctors yet.</div></div>
      <div class="hb-card" style="grid-column:1/-1"><h3 class="hb-ptitle">Quantity by speciality <small>(units)</small> <?= info_tip('Units sold to doctors of each speciality. Bonus units are shown separately and are not priced.') ?></h3><div class="hb-chartbox"><div id="cSpecQty"></div></div><div class="hb-chartnote" data-empty="cSpecQty">No approved sales to doctors yet.</div></div>
    </div>
  </section>
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#8b5cf6"></span> Doctors &amp; gifts</h2>
    <div class="hb-pgrid three">
      <div class="hb-card"><h3 class="hb-ptitle">Doctors added <small>(per month)</small> <?= info_tip('New doctor records created in each month (the last six months, or the months of the chosen dates).') ?></h3><div class="hb-chartbox"><div id="cDocs"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Doctors by city <small>(active)</small> <?= info_tip('The cities with the most active doctors (top 8).') ?></h3><div class="hb-chartbox"><div id="cCities"></div></div><div class="hb-chartnote" data-empty="cCities">Cities appear once doctors are added with a city.</div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Gifts given <?= info_tip('Gift items handed to doctors in the chosen dates and city.') ?></h3><div class="hb-chartbox"><div id="cGifts"></div></div><div class="hb-chartnote" data-empty="cGifts">No gifts handed over yet.</div></div>
    </div>
  </section>
</div>
<?php endif; ?>

<?php if ($role !== 'sales_user'): ?>
<h2 style="font-size:18px;font-weight:700;margin:28px 0 14px">Our team</h2>
<div class="hb-team-grid" id="teamGrid"><?= $team_html ?></div>
<div class="hb-team-end" id="teamSentinel" data-url="<?= site_url('admin/team') ?>" data-more="<?= $team_more ? 1 : 0 ?>">
  <?= $team_more ? '<span class="hb-spin"></span> Loading more…' : 'That is the whole team.' ?>
</div>
<script>
(function () {
  var grid = document.getElementById('teamGrid'), end = document.getElementById('teamSentinel');
  var page = 1, busy = false, more = end.dataset.more === '1';
  function load() {
    if (busy || !more) return;
    busy = true; page++;
    fetch(end.dataset.url + '?page=' + page, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        grid.insertAdjacentHTML('beforeend', j.html);
        more = j.more;
        if (!more) { end.textContent = 'That is the whole team.'; io.disconnect(); }
        busy = false;
      })
      .catch(function () { page--; busy = false; });
  }
  var io = new IntersectionObserver(function (e) { if (e[0].isIntersecting) load(); }, { rootMargin: '200px' });
  if (more) io.observe(end);
})();
</script>

<div class="hb-card" style="margin-top:24px">
  <h2 class="hb-cardtitle">Live doctor calls <small>(latest 30)</small> <?= info_tip('Where the 30 most recent doctor calls were made. Each blinking circle is one call: click it to see the doctor, the person and the time. The map refreshes every minute.') ?></h2>
  <div class="hb-sub" id="liveStatus" style="margin-bottom:8px">Loading…</div>
  <div id="liveMap" class="hb-livemap" data-url="<?= site_url('admin/live-calls') ?>"></div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
<?= $this->section('head') ?>
<?php if ($role !== 'sales_user'): ?><link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>"><?php endif; ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($role !== 'sales_user'): ?>
<script src="<?= base_url('assets/vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-charts.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-dash.js') ?>"></script>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-livemap.js') ?>"></script>
<?php endif; ?>
<?= $this->endSection() ?>
