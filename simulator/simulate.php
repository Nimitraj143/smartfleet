<?php
/**
 * GPS device simulator. Pretends to be the trackers in your vehicles and
 * sends their location to the API, like a real device would.
 *
 *   php simulator/simulate.php                       (uses http://localhost:8000)
 *   php simulator/simulate.php --url=http://localhost/smartfleet/public --steps=200 --interval=2
 */
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Database as DB;

$opt = getopt('', ['url::', 'steps::', 'interval::']);
$url      = rtrim($opt['url'] ?? 'http://localhost:8000', '/') . '/api/v1/locations';
$steps    = (int)($opt['steps'] ?? 120);
$interval = (float)($opt['interval'] ?? 2);

$vehicles = DB::all('SELECT v.id, v.name, v.speed_limit, v.fence_lat, v.fence_lng, d.api_key
                     FROM vehicles v JOIN devices d ON d.vehicle_id = v.id');
if (!$vehicles) exit("No vehicles found. Run: php database/setup.php\n");

// Each vehicle starts near the geofence centre (or Noida) and wanders.
$state = [];
foreach ($vehicles as $v) {
    $state[$v['id']] = [
        'lat' => (float)($v['fence_lat'] ?? 28.5355) + mt_rand(-200, 200) / 10000,
        'lng' => (float)($v['fence_lng'] ?? 77.3910) + mt_rand(-200, 200) / 10000,
        'heading' => mt_rand(0, 359),
    ];
}

function post(string $url, string $key, array $body): array
{
    $ctx = stream_context_create(['http' => [
        'method' => 'POST', 'ignore_errors' => true, 'timeout' => 5,
        'header' => "Content-Type: application/json\r\nX-API-Key: $key\r\n",
        'content' => json_encode($body),
    ]]);
    $res = @file_get_contents($url, false, $ctx);
    return $res === false ? ['error' => 'Server not reachable'] : (json_decode($res, true) ?? ['error' => 'Bad response']);
}

echo "Simulating " . count($vehicles) . " vehicles → $url\n";
for ($i = 1; $i <= $steps; $i++) {
    foreach ($vehicles as $v) {
        $s = &$state[$v['id']];
        // Every ~40 steps a vehicle parks for a few steps (ends its trip)
        $parked = ($i + $v['id'] * 7) % 40 < 4;
        $speed = $parked ? 0 : max(5, $v['speed_limit'] * (0.6 + mt_rand(0, 55) / 100));
        // Occasionally drive far away to trigger a geofence alert
        $drift = ($i % 70 > 55 && $v['id'] % 2 === 1) ? 0.004 : 0.0007;
        if (!$parked) {
            $s['heading'] += mt_rand(-25, 25);
            $s['lat'] += cos(deg2rad($s['heading'])) * $drift;
            $s['lng'] += sin(deg2rad($s['heading'])) * $drift;
        }
        $res = post($url, $v['api_key'], ['lat' => round($s['lat'], 6), 'lng' => round($s['lng'], 6), 'speed' => round($speed, 1)]);
        printf("[%3d] %-18s %5.1f km/h  %s%s\n", $i, $v['name'], $speed,
            $res['status'] ?? ('ERROR ' . ($res['error'] ?? '')),
            !empty($res['alerts']) ? '  ⚠ ' . implode('; ', $res['alerts']) : '');
        unset($s);
    }
    sleep((int)$interval);
}
