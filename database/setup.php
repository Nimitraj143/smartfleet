<?php
/**
 * One-command setup:  php database/setup.php
 * Creates the database tables and demo data (users, vehicles, GPS devices).
 */
require __DIR__ . '/../vendor/autoload.php';

use App\Core\Config;
use App\Core\Database;

date_default_timezone_set('Asia/Kolkata');
$dsn = Config::get('db')['dsn'];
$isSqlite = str_starts_with($dsn, 'sqlite');

// For MySQL, make sure the database exists first.
if (!$isSqlite) {
    $c = Config::get('db');
    $server = preg_replace('/;?dbname=[^;]*/', '', $dsn);
    $boot = new PDO($server, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $boot->exec('CREATE DATABASE IF NOT EXISTS smartfleet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}

$pdo = Database::pdo();
$sql = file_get_contents(__DIR__ . ($isSqlite ? '/schema.sqlite.sql' : '/schema.sql'));
if (!$isSqlite) $sql = preg_replace('/^(CREATE DATABASE|USE) .*;$/mi', '', $sql);
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    $pdo->exec($stmt);
}

$now = date('Y-m-d H:i:s');
$user = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, created_at) VALUES (?,?,?,?,?)');
foreach ([
    ['Admin User',   'admin@smartfleet.test',   'Admin@123',   'admin'],
    ['Manager Meera','manager@smartfleet.test', 'Manager@123', 'manager'],
    ['Driver Ravi',  'ravi@smartfleet.test',    'Driver@123',  'driver'],
    ['Driver Sonia', 'sonia@smartfleet.test',   'Driver@123',  'driver'],
] as [$n, $e, $p, $r]) {
    $user->execute([$n, $e, password_hash($p, PASSWORD_BCRYPT), $r, $now]);
}

// Demo vehicles around Noida (geofence = 15 km circle)
$veh = $pdo->prepare('INSERT INTO vehicles (name, plate, type, driver_id, speed_limit, fence_lat, fence_lng, fence_radius_km, created_at) VALUES (?,?,?,?,?,?,?,?,?)');
$dev = $pdo->prepare('INSERT INTO devices (vehicle_id, imei, api_key) VALUES (?,?,?)');
foreach ([
    ['Delivery Truck 1', 'UP16 AB 1234', 'Truck', 3, 60, 28.5355, 77.3910, 15],
    ['City Bus 7',       'UP16 CD 5678', 'Bus',   4, 50, 28.5355, 77.3910, 15],
    ['Service Van 3',    'DL01 EF 9012', 'Van',   null, 70, 28.5355, 77.3910, 15],
] as $v) {
    $veh->execute([...$v, $now]);
    $id = (int)$pdo->lastInsertId();
    $dev->execute([$id, '86' . random_int(1000000000000, 9999999999999), bin2hex(random_bytes(20))]);
}

echo "Setup complete (" . ($isSqlite ? 'SQLite test DB' : 'MySQL') . ").\n\n";
echo "Demo logins:\n  admin@smartfleet.test    / Admin@123\n  manager@smartfleet.test  / Manager@123\n  ravi@smartfleet.test     / Driver@123\n";
