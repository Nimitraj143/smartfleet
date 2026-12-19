<?php
/**
 * Tiny test runner (no extra libraries needed).   Run:  php tests/run.php
 * Uses an in-memory SQLite database, so it never touches your real MySQL data.
 */
declare(strict_types=1);

putenv('SF_DSN=sqlite::memory:');
require __DIR__ . '/../vendor/autoload.php';
date_default_timezone_set('Asia/Kolkata');

use App\Core\{Database as DB, Geo, Validator};
use App\Models\{Alert, Trip, Vehicle};
use App\Services\TrackingService;

$passed = 0; $failed = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) { $passed++; echo "  \033[32m✓\033[0m $name\n"; }
    else     { $failed++; echo "  \033[31m✗ $name\033[0m $detail\n"; }
}
function section(string $t): void { echo "\n$t\n"; }

// ---- fresh database for every run
foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/../database/schema.sqlite.sql')))) as $sql) {
    DB::pdo()->exec($sql);
}
DB::run("INSERT INTO users (name, email, password_hash, role) VALUES ('Test Driver','d@test.dev','x','driver')");

// ---------------------------------------------------------------- Geo
section('Geo::distanceKm (Haversine)');
check('same point = 0 km', Geo::distanceKm(28.5, 77.4, 28.5, 77.4) === 0.0);
$d = Geo::distanceKm(28.5355, 77.3910, 28.6139, 77.2090);   // Noida -> New Delhi
check('Noida to New Delhi is about 19.8 km', abs($d - 19.8) < 0.3, "got $d");
check('distance is symmetric', abs(Geo::distanceKm(1, 1, 2, 2) - Geo::distanceKm(2, 2, 1, 1)) < 1e-9);

// ---------------------------------------------------------------- Validator
section('Validator');
$e = Validator::check(['name' => ''], ['name' => 'required']);
check('required field is reported', isset($e['name']));
$e = Validator::check(['email' => 'not-an-email'], ['email' => 'required|email']);
check('invalid email is rejected', isset($e['email']));
$e = Validator::check(['email' => 'a@b.com'], ['email' => 'required|email']);
check('valid email passes', $e === []);
$e = Validator::check(['speed' => '500'], ['speed' => 'numeric|between:0,400']);
check('between rule rejects out-of-range number', isset($e['speed']));
$e = Validator::check(['speed' => ''], ['speed' => 'numeric|between:0,400']);
check('optional empty value is skipped', $e === []);

// ---------------------------------------------------------------- Vehicle model
section('Vehicle model');
[$clean, $errs] = Vehicle::validate(['name' => 'Truck A', 'plate' => 'up16 ab 1', 'type' => 'Truck', 'speed_limit' => '60',
    'fence_lat' => '28.5355', 'fence_lng' => '77.3910', 'fence_radius_km' => '10', 'driver_id' => '1']);
check('valid vehicle passes validation', $errs === [], json_encode($errs));
check('plate is upper-cased', $clean['plate'] === 'UP16 AB 1');

$id = Vehicle::create($clean);
$v  = Vehicle::find($id);
check('create() also creates a GPS device with a 40-char API key', $v && strlen((string)$v['api_key']) === 40);
check('findByApiKey() finds the vehicle', Vehicle::findByApiKey($v['api_key'])['id'] === $id);
check('findByApiKey() rejects a wrong key', Vehicle::findByApiKey('wrong') === null);

[, $errs] = Vehicle::validate(['name' => 'Other', 'plate' => 'UP16 AB 1', 'type' => 'Van', 'speed_limit' => '60']);
check('duplicate plate is rejected', isset($errs['plate']));
[, $errs] = Vehicle::validate(['name' => 'X', 'plate' => 'Z1', 'type' => 'Boat', 'speed_limit' => '5']);
check('invalid type and speed limit are rejected', isset($errs['type'], $errs['speed_limit']));
[, $errs] = Vehicle::validate(['name' => 'X', 'plate' => 'Z2', 'type' => 'Car', 'speed_limit' => '60', 'fence_lat' => '28.5']);
check('partial geofence is rejected', isset($errs['fence_lat']));

$driver = ['id' => 1, 'role' => 'driver']; $admin = ['id' => 99, 'role' => 'admin']; $other = ['id' => 2, 'role' => 'driver'];
check('admin can see all vehicles', Vehicle::paginate($admin, '', 1)['total'] === 1);
check("driver sees own vehicle", Vehicle::paginate($driver, '', 1)['total'] === 1);
check("another driver sees nothing (role scoping)", Vehicle::paginate($other, '', 1)['total'] === 0);

// ---------------------------------------------------------------- TrackingService
section('TrackingService (trips and alerts)');
$svc = new TrackingService();
$veh = Vehicle::find($id);              // speed limit 60, geofence 10 km around Noida
$t0  = strtotime('2026-12-19 10:00:00');
$at  = fn(int $sec) => date('Y-m-d H:i:s', $t0 + $sec);

$r = $svc->record($veh, 28.5355, 77.3910, 40, $at(0));
check('moving ping opens a trip', $r['trip_id'] !== null && Trip::open($id) !== null);
check('normal speed inside fence raises no alert', $r['alerts'] === []);

$r = $svc->record($veh, 28.5400, 77.3950, 80, $at(10));
check('overspeed raises an alert', count($r['alerts']) === 1 && str_contains($r['alerts'][0], 'Overspeed'));
$r = $svc->record($veh, 28.5410, 77.3960, 85, $at(20));
check('same alert is not repeated within 5 minutes', $r['alerts'] === []);
$r = $svc->record($veh, 28.5420, 77.3970, 85, $at(400));
check('alert is raised again after 5 minutes', count($r['alerts']) === 1);

$trip = Trip::open($id);
check('trip distance grows and max speed is tracked', (float)$trip['distance_km'] > 0 && (float)$trip['max_speed'] === 85.0);

$r = $svc->record($veh, 28.9000, 77.9000, 30, $at(500));
check('leaving the geofence raises an alert', count($r['alerts']) === 1 && str_contains($r['alerts'][0], 'geofence'));

$r = $svc->record($veh, 28.9000, 77.9000, 0, $at(600));
check('speed 0 closes the trip', $r['trip_id'] === null && Trip::open($id) === null);
check('trip history has 1 finished trip', Trip::search($admin, 0, 1)['total'] === 1);
check('3 alerts stored (2 overspeed + 1 geofence)', Alert::paginate($admin, '', 1)['total'] === 3);
check('alerts can be filtered by type', Alert::paginate($admin, 'geofence', 1)['total'] === 1);

// ---------------------------------------------------------------- summary
echo "\n" . ($failed === 0 ? "\033[32mAll $passed tests passed.\033[0m" : "\033[31m$failed failed, $passed passed.\033[0m") . "\n";
exit($failed === 0 ? 0 : 1);
