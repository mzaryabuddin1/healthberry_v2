<?= $this->extend('layouts/field') ?>
<?= $this->section('content') ?>
<?php $meT = $today[$me['id']] ?? ['attended' => false, 'calls' => 0, 'planned' => 0, 'at' => null, 'sales_month' => 0]; ?>
<div class="hbf-hero">
  <div class="hbf-muted" style="color:#cfe9d8"><?= $team ? esc($team['name']) : 'Team' ?> · today<?= $holiday ? ' · Holiday: ' . esc($holiday) : '' ?></div>
  <?php
  $att = count(array_filter($members, static fn ($m) => $m['is_active'] && ($today[$m['id']]['attended'] ?? false)));
  $act = count(array_filter($members, static fn ($m) => $m['is_active']));
  ?>
  <div class="big"><?= $att ?>/<?= $act ?> present</div>
  <div class="hbf-muted" style="color:#cfe9d8"><?= array_sum(array_map(static fn ($m) => $today[$m['id']]['calls'] ?? 0, $members)) ?> valid calls so far · goal <?= $goal ?> per person</div>
  <div class="progress"><span style="width:<?= $act ? round($att / $act * 100) : 0 ?>%"></span></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px">
  <a class="hbf-btn" href="<?= site_url('field/plan') ?>"><?= icon('calendar', 18) ?> My own plan</a>
  <a class="hbf-btn alt" href="<?= site_url('field/doctors') ?>"><?= icon('phone', 18) ?> Call a doctor</a>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px">
  <a class="hbf-btn alt" href="<?= site_url('field/team/plan') ?>"><?= icon('users', 18) ?> Plan for team</a>
  <a class="hbf-btn alt" href="<?= site_url('field/progress') ?>">My progress</a>
</div>
<a class="hbf-card" style="display:flex;justify-content:space-between;align-items:center;text-decoration:none;color:inherit" href="<?= site_url('admin/leaves') ?>"><span><b>Leave requests</b><div class="hbf-muted">Approve or reject your team's leave</div></span><span class="hb-badge <?= $pendingLeave ? 'hb-badge-warning' : 'hb-badge-ink' ?>"><?= (int) $pendingLeave ?></span></a>
<a class="hbf-card" style="display:flex;justify-content:space-between;align-items:center;text-decoration:none;color:inherit" href="<?= site_url('admin/invoices') ?>"><span><b>Sales to review &amp; approve</b><div class="hbf-muted">Edit, verify or approve your team's sales</div></span><span class="hb-badge <?= $pendingInv ? 'hb-badge-warning' : 'hb-badge-ink' ?>"><?= (int) $pendingInv ?></span></a>

<?php foreach ($members as $m): $t = $today[$m['id']] ?? ['attended' => false, 'calls' => 0, 'planned' => 0, 'at' => null, 'sales_month' => 0]; ?>
  <a class="hbf-card" style="display:block;text-decoration:none;color:inherit" href="<?= site_url('field/team/' . $m['id']) ?>">
    <div class="hbf-row"><div style="display:flex;align-items:center;gap:10px"><?= user_avatar($m, 'width:40px;height:40px;margin:0;flex:none;font-size:14px') ?><h3><?= esc($m['name']) ?></h3></div>
      <?php if (! $m['is_active']): ?><span class="hb-badge hb-badge-danger">Inactive</span>
      <?php elseif (! $t['attended'] && ! empty($t['leave'])): ?><span class="hb-badge hb-badge-warning">On leave</span>
      <?php elseif ($t['attended']): ?><span class="hb-badge hb-badge-success">In at <?= esc($t['at']) ?></span>
      <?php else: ?><span class="hb-badge <?= $holiday ? 'hb-badge-ink' : 'hb-badge-danger' ?>"><?= $holiday ? 'Holiday' : 'Not in yet' ?></span><?php endif; ?></div>
    <div class="hbf-kv"><span>Calls today</span><b><?= $t['calls'] ?> / <?= $goal ?><?= $t['planned'] ? ' <small style="font-weight:400;color:#6b7280">(' . $t['planned'] . ' planned)</small>' : '' ?></b></div>
    <div class="hb-progress" style="margin:4px 0 6px"><span style="width:<?= $goal ? min(100, round($t['calls'] / $goal * 100)) : 0 ?>%"></span></div>
    <div class="hbf-kv"><span>Approved sales this month</span><b><?= money($t['sales_month']) ?></b></div>
  </a>
<?php endforeach; ?>
<?php if (! $members): ?><div class="hbf-card hbf-muted" style="text-align:center">No team members yet. Ask the admin to add field users to your team.</div><?php endif; ?>
<?= $this->endSection() ?>
