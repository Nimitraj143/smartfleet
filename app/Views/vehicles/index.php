<?php use App\Core\{Auth, Csrf, View}; $isAdmin = Auth::hasRole('admin'); ?>
<div class="head">
  <h1>Vehicles</h1>
  <?php if ($isAdmin): ?><a class="btn" href="<?= url('/vehicles/create') ?>">+ Add vehicle</a><?php endif; ?>
</div>
<form method="get" class="search">
  <input name="q" value="<?= e($q) ?>" placeholder="Search by name or plate">
  <button class="btn small">Search</button>
</form>
<div class="card table-wrap">
<table>
  <thead><tr><th>Name</th><th>Plate</th><th>Type</th><th>Driver</th><th>Speed limit</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $v): ?>
    <tr>
      <td><?= e($v['name']) ?></td><td><?= e($v['plate']) ?></td><td><?= e($v['type']) ?></td>
      <td><?= e($v['driver_name'] ?? '—') ?></td><td><?= (int)$v['speed_limit'] ?> km/h</td>
      <?php if ($isAdmin): ?>
      <td class="actions">
        <a class="btn small ghost" href="<?= url("/vehicles/{$v['id']}/edit") ?>">Edit</a>
        <form method="post" action="<?= url("/vehicles/{$v['id']}") ?>" onsubmit="return confirm('Delete this vehicle and all its data?')">
          <?= Csrf::field() ?><input type="hidden" name="_method" value="DELETE">
          <button class="btn small danger">Delete</button>
        </form>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">No vehicles found.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php View::partial('pager', ['page' => $page, 'pages' => $pages, 'query' => $q !== '' ? ['q' => $q] : []]); ?>
