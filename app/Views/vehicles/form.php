<?php use App\Core\Csrf; use App\Models\Vehicle;
$val = fn($k, $d = '') => e($vehicle[$k] ?? $d);
$err = fn($k) => isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
?>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= url($action) ?>" class="card form" novalidate>
  <?= Csrf::field() ?>
  <?php if ($method === 'PUT'): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
  <div class="grid">
    <label>Name <input name="name" value="<?= $val('name') ?>" required><?= $err('name') ?></label>
    <label>Number plate <input name="plate" value="<?= $val('plate') ?>" required><?= $err('plate') ?></label>
    <label>Type
      <select name="type">
        <?php foreach (Vehicle::TYPES as $t): ?><option <?= ($vehicle['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
      </select><?= $err('type') ?>
    </label>
    <label>Driver
      <select name="driver_id">
        <option value="">— Unassigned —</option>
        <?php foreach ($drivers as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= (string)($vehicle['driver_id'] ?? '') === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
        <?php endforeach; ?>
      </select><?= $err('driver_id') ?>
    </label>
    <label>Speed limit (km/h) <input name="speed_limit" type="number" value="<?= $val('speed_limit', 80) ?>"><?= $err('speed_limit') ?></label>
  </div>
  <h3>Geofence <small class="muted">(optional – alert when the vehicle leaves this circle)</small></h3>
  <div class="grid">
    <label>Centre latitude <input name="fence_lat" value="<?= $val('fence_lat') ?>"><?= $err('fence_lat') ?></label>
    <label>Centre longitude <input name="fence_lng" value="<?= $val('fence_lng') ?>"><?= $err('fence_lng') ?></label>
    <label>Radius (km) <input name="fence_radius_km" value="<?= $val('fence_radius_km') ?>"><?= $err('fence_radius_km') ?></label>
  </div>
  <?php if (!empty($vehicle['api_key'])): ?>
    <h3>GPS device</h3>
    <p class="small">IMEI: <code><?= e($vehicle['imei']) ?></code><br>API key: <code><?= e($vehicle['api_key']) ?></code></p>
  <?php endif; ?>
  <p><button class="btn">Save</button> <a class="btn ghost" href="<?= url('/vehicles') ?>">Cancel</a></p>
</form>
