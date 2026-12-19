<?php use App\Core\View; ?>
<h1>Alerts</h1>
<form method="get" class="search">
  <select name="type" onchange="this.form.submit()">
    <option value="">All types</option>
    <option value="overspeed" <?= $type === 'overspeed' ? 'selected' : '' ?>>Overspeed</option>
    <option value="geofence"  <?= $type === 'geofence'  ? 'selected' : '' ?>>Geofence</option>
  </select>
</form>
<div class="card table-wrap">
<table>
  <thead><tr><th>Time</th><th>Vehicle</th><th>Type</th><th>Details</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $a): ?>
    <tr>
      <td><?= e($a['created_at']) ?></td><td><?= e($a['vehicle_name']) ?> <small class="muted"><?= e($a['plate']) ?></small></td>
      <td><span class="pill <?= e($a['type']) ?>"><?= e($a['type']) ?></span></td><td><?= e($a['message']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4" class="muted">No alerts.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php View::partial('pager', ['page' => $page, 'pages' => $pages, 'query' => $type ? ['type' => $type] : []]); ?>
