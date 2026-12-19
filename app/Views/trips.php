<?php use App\Core\{Auth, View}; ?>
<div class="head">
  <h1>Trip history</h1>
  <?php if (Auth::hasRole('admin', 'manager')): ?>
    <a class="btn ghost" href="<?= url('/reports/trips.csv' . ($vid ? "?vehicle=$vid" : '')) ?>">⬇ Export CSV</a>
  <?php endif; ?>
</div>
<form method="get" class="search">
  <select name="vehicle" onchange="this.form.submit()">
    <option value="0">All vehicles</option>
    <?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>" <?= $vid === (int)$v['id'] ? 'selected' : '' ?>><?= e($v['name']) ?> (<?= e($v['plate']) ?>)</option><?php endforeach; ?>
  </select>
</form>
<div class="card table-wrap">
<table>
  <thead><tr><th>#</th><th>Vehicle</th><th>Driver</th><th>Started</th><th>Ended</th><th>Distance</th><th>Max speed</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $t): ?>
    <tr>
      <td><?= (int)$t['id'] ?></td><td><?= e($t['vehicle_name']) ?> <small class="muted"><?= e($t['plate']) ?></small></td>
      <td><?= e($t['driver_name'] ?? '—') ?></td><td><?= e($t['started_at']) ?></td>
      <td><?= $t['ended_at'] ? e($t['ended_at']) : '<span class="pill moving">In progress</span>' ?></td>
      <td><?= number_format((float)$t['distance_km'], 2) ?> km</td><td><?= number_format((float)$t['max_speed'], 0) ?> km/h</td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No trips yet. Run the simulator to create some.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php View::partial('pager', ['page' => $page, 'pages' => $pages, 'query' => $vid ? ['vehicle' => $vid] : []]); ?>
