<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="hb-grid hb-grid-4" style="margin-bottom:16px">
  <?php foreach ($stats as [$label, $num, $ico]): ?>
    <div class="hb-card hb-stat">
      <div class="ico"><i data-lucide="<?= $ico ?>" class="h-5 w-5"></i></div>
      <div><div class="num"><?= (int) $num ?></div><div class="lbl"><?= esc($label) ?></div></div>
    </div>
  <?php endforeach; ?>
  <?php if (isset($sales_month)): ?>
    <div class="hb-card hb-stat">
      <div class="ico"><i data-lucide="dollar-sign" class="h-5 w-5"></i></div>
      <div><div class="num"><?= money($sales_month) ?></div><div class="lbl">Approved sales this month</div></div>
    </div>
  <?php endif; ?>
</div>

<?php if ($role === 'sales_user'): ?>
  <div class="hb-card hb-card-flush">
    <div class="hb-card-head"><h2>Invoices</h2><a class="hb-btn hb-btn-outline hb-btn-sm" href="<?= site_url('admin/invoices') ?>">View all</a></div>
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
      <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">Waiting for you</h2>
      <?php foreach ($approvals as [$label, $n, $url]): ?>
        <a href="<?= $url ?>" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgb(var(--surface-line));text-decoration:none;color:inherit">
          <span><?= esc($label) ?></span><span class="hb-badge <?= $n ? 'hb-badge-warning' : 'hb-badge-ink' ?>"><?= (int) $n ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="hb-card">
      <h2 style="font-size:16px;font-weight:700;margin:0 0 12px">Target progress (current period)</h2>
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
      <div class="hb-card"><h3 class="hb-ptitle">Sales by month <small>(PKR)</small></h3><div class="hb-chartbox"><div id="cSalesMonth"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Top sellers this month</h3><div class="hb-chartbox"><div id="cSalesTop"></div></div><div class="hb-chartnote" data-empty="cSalesTop">No approved sales yet this month.</div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Invoice pipeline <small>(this month)</small></h3><div class="hb-chartbox"><div id="cPipe"></div></div><div class="hb-chartnote" data-empty="cPipe">No invoices yet this month.</div></div>
    </div>
  </section>
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#3b82f6"></span> Field activity</h2>
    <div class="hb-pgrid two-one">
      <div class="hb-card"><h3 class="hb-ptitle">Valid doctor calls <small>(last 14 days)</small></h3><div class="hb-chartbox"><div id="cCalls"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Visit outcomes <small>(this month)</small></h3><div class="hb-chartbox"><div id="cVisits"></div></div><div class="hb-chartnote" data-empty="cVisits">No visits this month.</div></div>
    </div>
  </section>
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#f59e0b"></span> Attendance</h2>
    <div class="hb-pgrid two-one">
      <div class="hb-card"><h3 class="hb-ptitle">Attendance rate <small>(% present, working days)</small></h3><div class="hb-chartbox"><div id="cAtt"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Today by team</h3><div class="hb-chartbox"><div id="cTeams"></div></div><div class="hb-chartnote" data-empty="cTeams">No field users yet.</div></div>
    </div>
  </section>
  <section>
    <h2 class="hb-sectitle"><span class="dot" style="background:#8b5cf6"></span> Doctors &amp; gifts</h2>
    <div class="hb-pgrid three">
      <div class="hb-card"><h3 class="hb-ptitle">Doctors added <small>(per month)</small></h3><div class="hb-chartbox"><div id="cDocs"></div></div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Doctors by city <small>(active)</small></h3><div class="hb-chartbox"><div id="cCities"></div></div><div class="hb-chartnote" data-empty="cCities">Cities appear once doctors are added with a city.</div></div>
      <div class="hb-card"><h3 class="hb-ptitle">Gifts given <small>(last 90 days)</small></h3><div class="hb-chartbox"><div id="cGifts"></div></div><div class="hb-chartnote" data-empty="cGifts">No gifts handed over yet.</div></div>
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
<?php endif; ?>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($role !== 'sales_user'): ?>
<script src="<?= base_url('assets/vendor/apexcharts/apexcharts.min.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-charts.js') ?>"></script>
<script src="<?= asset_v('assets/js/hb-dash.js') ?>"></script>
<?php endif; ?>
<?= $this->endSection() ?>
