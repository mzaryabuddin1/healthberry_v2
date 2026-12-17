<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
  <?php foreach ($tabs as $k => $l): ?>
    <a class="hb-btn hb-btn-sm <?= $k === $tab ? 'hb-btn-primary' : 'hb-btn-outline' ?>" href="<?= site_url('admin/reports') . '?' . http_build_query(['r' => $k, 'from' => $from, 'to' => $to, 'user' => $uid]) ?>"><?= esc($l) ?></a>
  <?php endforeach; ?>
</div>
<form class="hb-toolbar" method="get"><input type="hidden" name="r" value="<?= esc($tab) ?>">
  <div class="hb-filters">
    <div class="hb-field"><label>From</label><input class="hb-input" type="date" name="from" value="<?= esc($from) ?>"></div>
    <div class="hb-field"><label>To</label><input class="hb-input" type="date" name="to" value="<?= esc($to) ?>"></div>
    <div class="hb-field"><label>User</label><select class="hb-select" name="user"><option value="">All</option><?php foreach ($users as $u): ?><option value="<?= $u['id'] ?>" <?= $uid == $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?></option><?php endforeach; ?></select></div>
    <?php if ($tab === 'invoices'): ?>
    <div class="hb-field"><label>Doctor</label><select class="hb-select" name="doctor" data-search><option value="">All doctors</option><?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= $doctor === (int) $d['id'] ? 'selected' : '' ?>><?= esc($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="hb-field"><label>Chemist</label><select class="hb-select" name="chemist" data-search><option value="">All chemists</option><?php foreach ($chemists as $c): ?><option value="<?= $c['id'] ?>" <?= $chemist === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <button class="hb-btn hb-btn-outline">Apply</button>
  </div>
  <button class="hb-btn hb-btn-primary" name="export" value="1"><i data-lucide="download" class="h-4 w-4"></i> Download CSV</button>
</form>
<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><?php foreach ($cols as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?><tr><?php foreach ($r as $v): ?><td><?= esc((string) $v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="<?= count($cols) ?>" class="hb-empty">No records for this period.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
