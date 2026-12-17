<?php
/**
 * Progress dashboard of one field user / manager (attendance, calls, visits, sales).
 * Expects: $u (user row), $m (month info), $s (UserStats::summary), $ui ('hb' admin | 'hbf' field app), $base (month navigation URL).
 */
$card  = $ui === 'hbf' ? 'hbf-card' : 'hb-card';
$goal  = (int) $s['goal'];
$today = date('Y-m-d');
$days  = \App\Libraries\UserStats::days($m['from'], $m['to']);
$chart = ['labels' => array_map(static fn ($d) => (int) date('j', strtotime($d)), $days), 'calls' => [], 'entered' => [], 'approved' => [], 'goal' => $goal];
foreach ($days as $d) {
    $chart['calls'][]    = $s['calls'][$d] ?? 0;
    $chart['entered'][]  = round($s['entered_daily'][$d] ?? 0);
    $chart['approved'][] = round($s['approved_daily'][$d] ?? 0);
}
$v = $s['visits'];
$planned = array_sum($v) - $v['cancelled'] - $v['rejected'] - $v['pending_approval'];
$pct = static fn ($x) => $x === null ? '–' : $x . '%';
$kpis = [
    ['Attendance', $pct($s['attendance_pct']), $s['present'] . ' of ' . $s['work_days'] . ' working days' . ($s['leave_days'] ? ' · ' . $s['leave_days'] . ' on leave' : ''), $s['attendance_pct'] === null ? '' : ($s['attendance_pct'] >= 90 ? 'good' : ($s['attendance_pct'] >= 70 ? 'mid' : 'bad'))],
    ['Valid calls', (string) $s['calls_total'], 'goal met on ' . $s['goal_days'] . ' day(s) · ' . $goal . '/day', $s['calls_pct'] === null ? '' : ($s['calls_pct'] >= 90 ? 'good' : ($s['calls_pct'] >= 60 ? 'mid' : 'bad'))],
    ['Visits completed', (string) $v['completed'], $v['missed'] . ' missed · ' . $s['duplicates'] . ' duplicate' . ($s['duplicates'] === 1 ? '' : 's'), ''],
    [$s['team_sales'] === null ? 'Approved sales' : 'Own approved sales', money($s['approved_total']), money($s['entered_total']) . ' entered', ''],
];
if ($s['team_sales'] !== null) {
    $t = $s['team_sales'];
    $kpis[] = ['Team approved sales', money($t['approved']), money($t['entered']) . ' entered · ' . $t['members'] . ' member' . ($t['members'] === 1 ? '' : 's'), ''];
}
?>
<div class="hb-pmonth">
  <?php if (! $s['joined'] || $m['key'] > substr($s['joined'], 0, 7)): ?>
  <a class="<?= $ui ?>-pm-btn" href="<?= $base ?>?month=<?= $m['prev'] ?>" aria-label="Previous month">&lsaquo;</a>
  <?php else: ?><span class="<?= $ui ?>-pm-btn is-off" title="Account created <?= esc(date('d M Y', strtotime($s['joined']))) ?>" aria-disabled="true">&lsaquo;</span><?php endif; ?>
  <b><?= esc($m['label']) ?></b>
  <a class="<?= $ui ?>-pm-btn" href="<?= $base ?>?month=<?= $m['next'] ?>" aria-label="Next month">&rsaquo;</a>
</div>

<div class="hb-kpis">
  <?php foreach ($kpis as [$lab, $val, $sub, $tone]): ?>
    <div class="<?= $card ?> hb-kpi <?= $tone ? 'is-' . $tone : '' ?>"><span><?= esc($lab) ?></span><b><?= esc($val) ?></b><small><?= esc($sub) ?></small></div>
  <?php endforeach; ?>
</div>

<div class="<?= $card ?>" style="margin-top:14px">
  <h3 class="hb-ptitle">Attendance calendar<?php if ($s['joined'] && $s['joined'] >= $m['from']): ?> <small>(from <?= esc(date('d M Y', strtotime($s['joined']))) ?>, when the account was created)</small><?php endif; ?></h3>
  <div id="progCal" class="hb-fc"></div>
  <div class="hb-legend"><span class="pre">Present</span><span class="abs">Absent</span><span class="lve">Leave</span><span class="hol">Holiday</span><span class="off">Weekly off</span></div>
</div>

<div class="hb-pgrid">
  <div class="<?= $card ?>"><h3 class="hb-ptitle">Valid calls per day <small>(goal <?= $goal ?>)</small></h3><div class="hb-chartbox"><div id="chCalls"></div></div></div>
  <div class="<?= $card ?>"><h3 class="hb-ptitle">Sales per day <small>(PKR)</small></h3><div class="hb-chartbox"><div id="chSales"></div></div></div>
</div>

<div class="hb-pgrid" style="margin-top:14px">
  <div class="<?= $card ?>">
    <h3 class="hb-ptitle">Sales status <small>(entered this month)</small></h3>
    <?php foreach (['submitted' => 'Waiting approval', 'verified' => 'Verified', 'approved' => 'Approved', 'returned' => 'Returned', 'rejected' => 'Rejected'] as $k => $lab): $r = $s['sales_status'][$k] ?? null; if (! $r) continue; ?>
      <div class="<?= $ui ?>-kv"><span><?= $lab ?> (<?= $r['count'] ?>)</span><b><?= money($r['amount']) ?></b></div>
    <?php endforeach; ?>
    <?php if (! $s['sales_status']): ?><div class="hb-sub">No sales entered in this month.</div><?php endif; ?>
    <?php foreach ($s['targets'] as $t): ?>
      <div style="margin-top:12px"><div class="<?= $ui ?>-kv"><span>Target <?= esc(date('d M', strtotime($t['period_start']))) ?> – <?= esc(date('d M', strtotime($t['period_end']))) ?></span><b><?= $t['percent'] ?>%</b></div>
        <div class="hb-progress"><span style="width:<?= min(100, $t['percent']) ?>%"></span></div>
        <div class="hb-sub"><?= money($t['achieved']) ?> of <?= money($t['amount']) ?></div></div>
    <?php endforeach; ?>
  </div>
  <div class="<?= $card ?>">
    <h3 class="hb-ptitle">Visits &amp; gifts</h3>
    <?php foreach (['completed' => 'Completed', 'planned' => 'Still planned', 'missed' => 'Missed', 'cancelled' => 'Cancelled'] as $k => $lab): ?>
      <div class="<?= $ui ?>-kv"><span><?= $lab ?></span><b><?= (int) $v[$k] ?></b></div>
    <?php endforeach; ?>
    <div class="<?= $ui ?>-kv"><span>Leave days (approved)</span><b><?= (int) $s['leave_days'] ?></b></div>
    <div class="<?= $ui ?>-kv"><span>Duplicate calls (blocked)</span><b><?= (int) $s['duplicates'] ?></b></div>
    <div class="<?= $ui ?>-kv"><span>Gifts handed over</span><b><?= (int) $s['gifts_given'] ?></b></div>
    <?php if ($s['absent_days']): ?><div class="hb-sub" style="margin-top:10px">Absent on: <?= esc(implode(', ', array_map(static fn ($d) => date('j M', strtotime($d)), array_slice($s['absent_days'], 0, 12)))) ?><?= count($s['absent_days']) > 12 ? '…' : '' ?></div><?php endif; ?>
  </div>
</div>

<?php
$events = [];
foreach ($days as $d) {
    $a = $s['attendance'][$d] ?? null; $hol = $s['holidays'][$d] ?? null; $off = \App\Libraries\UserStats::isWeeklyOff($d);
    $before = $s['joined'] && $d < $s['joined'];   // days before the account existed stay empty
    if ($hol && ! $before) { $events[] = ['start' => $d, 'title' => $hol, 'color' => '#f59e0b']; continue; }
    if ($a) { $events[] = ['start' => $d, 'title' => 'In ' . date('H:i', strtotime($a['marked_at'])), 'color' => '#21aa5b']; }
    elseif (isset($s['leave'][$d]) && ! $off) { $events[] = ['start' => $d, 'title' => \App\Libraries\Leaves::label($s['leave'][$d]) . ' leave', 'color' => '#0d9488']; }
    elseif (in_array($d, $s['absent_days'], true)) { $events[] = ['start' => $d, 'title' => 'Absent', 'color' => '#ef4444']; }
    elseif ($off && ! $before) { $events[] = ['start' => $d, 'display' => 'background', 'color' => '#e5e7eb']; }
    if (($s['calls'][$d] ?? 0) > 0) { $events[] = ['start' => $d, 'title' => $s['calls'][$d] . ' call' . ($s['calls'][$d] > 1 ? 's' : ''), 'color' => '#3b82f6']; }
    if (($s['entered_daily'][$d] ?? 0) > 0) { $events[] = ['start' => $d, 'title' => 'PKR ' . number_format($s['entered_daily'][$d] / 1000, 1) . 'k', 'color' => '#8b5cf6']; }
}
?>
<script>window.HB_CAL = <?= json_encode(['initial' => $m['from'], 'events' => $events]) ?>;</script>
<script>window.HB_PROGRESS = <?= json_encode($chart) ?>;</script>
