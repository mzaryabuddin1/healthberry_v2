<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="hb-toolbar">
  <form class="hb-filters" method="get">
    <div class="hb-field"><label>Status</label>
      <select class="hb-select" name="status"><option value="">All</option><?php foreach (['pending', 'approved', 'rejected', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <button class="hb-btn hb-btn-outline">Show</button>
  </form>
  <?php if (has_role('manager')): ?><a class="hb-btn hb-btn-primary" href="<?= site_url('field/leaves') ?>">Apply for my leave</a><?php endif; ?>
</div>

<div class="hb-card hb-card-flush"><div class="hb-table-wrap">
<table class="hb-table">
  <thead><tr><th>Person</th><th>Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><b><?= esc($r['name']) ?></b><div class="hb-sub"><?= esc(role_label($r['role'])) ?></div></td>
      <td><?= esc(\App\Libraries\Leaves::label($r['type'])) ?></td>
      <td><?= esc(\App\Libraries\Leaves::range($r['from_date'], $r['to_date'])) ?><div class="hb-sub"><?= esc(substr($r['from_date'], 0, 4)) ?></div></td>
      <td><?= $r['days'] ?></td>
      <td style="max-width:260px"><?= esc($r['reason']) ?></td>
      <td><?= status_badge($r['status']) ?><?php if ($r['decider']): ?><div class="hb-sub">by <?= esc($r['decider']) ?><?= $r['decision_note'] ? ': ' . esc($r['decision_note']) : '' ?></div><?php endif; ?></td>
      <td>
        <?php if ($r['can_decide'] && $r['status'] === 'pending'): ?>
          <div class="hb-actions">
            <form method="post" action="<?= site_url('admin/leaves/' . $r['id'] . '/approve') ?>" data-confirm="Approve this leave? Visits planned on these days will be cancelled."><?= csrf_field() ?><button class="hb-btn hb-btn-primary hb-btn-sm">Approve</button></form>
            <form method="post" action="<?= site_url('admin/leaves/' . $r['id'] . '/reject') ?>" style="display:flex;gap:6px"><?= csrf_field() ?><input class="hb-input" name="note" placeholder="Reason" maxlength="500" required style="width:140px"><button class="hb-btn hb-btn-outline hb-btn-sm">Reject</button></form>
          </div>
        <?php elseif ($r['can_decide'] && $r['status'] === 'approved'): ?>
          <form method="post" action="<?= site_url('admin/leaves/' . $r['id'] . '/cancel') ?>" data-confirm="Cancel this approved leave? Its cancelled visits come back." style="display:flex;gap:6px"><?= csrf_field() ?><input class="hb-input" name="note" placeholder="Reason" maxlength="500" required style="width:140px"><button class="hb-btn hb-btn-outline hb-btn-sm">Cancel leave</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (! $rows): ?><tr><td colspan="7" class="hb-empty">No leave requests.</td></tr><?php endif; ?>
  </tbody>
</table></div></div>
<?= $this->endSection() ?>
