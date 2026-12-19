<h1>Live dashboard</h1>
<div class="stats">
  <div class="stat"><b><?= (int)$stats['vehicles'] ?></b><span>Vehicles</span></div>
  <div class="stat"><b><?= (int)$stats['trips'] ?></b><span>Trips recorded</span></div>
  <div class="stat"><b><?= (int)$stats['alerts'] ?></b><span>Alerts (24h)</span></div>
  <div class="stat"><b id="movingCount">0</b><span>Moving now</span></div>
</div>
<div class="live">
  <div id="map"></div>
  <aside id="vehicleList"><p class="muted">Loading vehicles…</p></aside>
</div>
<p class="muted small">Map refreshes every 5 seconds using AJAX (no page reload).</p>
