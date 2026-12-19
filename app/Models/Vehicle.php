<?php
namespace App\Models;

use App\Core\Database as DB;
use App\Core\Validator;

final class Vehicle
{
    public const TYPES = ['Truck', 'Van', 'Bus', 'Car', 'Bike'];

    /** Drivers only see their own vehicle; admin/manager see all. Returns [sql fragment, params]. */
    private static function scope(array $user, string $alias = 'v'): array
    {
        return $user['role'] === 'driver' ? ["$alias.driver_id = ?", [$user['id']]] : ['1=1', []];
    }

    public static function paginate(array $user, string $q, int $page, int $per = 8): array
    {
        [$where, $params] = self::scope($user);
        if ($q !== '') {
            $where .= ' AND (v.name LIKE ? OR v.plate LIKE ?)';
            array_push($params, "%$q%", "%$q%");
        }
        $total = (int)DB::value("SELECT COUNT(*) FROM vehicles v WHERE $where", $params);
        $pages = max(1, (int)ceil($total / $per));
        $page  = min(max(1, $page), $pages);
        $rows  = DB::all(
            "SELECT v.*, u.name AS driver_name FROM vehicles v
             LEFT JOIN users u ON u.id = v.driver_id
             WHERE $where ORDER BY v.id DESC LIMIT " . (int)$per . ' OFFSET ' . (int)(($page - 1) * $per),
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT v.*, u.name AS driver_name, d.imei, d.api_key
             FROM vehicles v LEFT JOIN users u ON u.id = v.driver_id LEFT JOIN devices d ON d.vehicle_id = v.id
             WHERE v.id = ?', [$id]
        );
    }

    public static function canView(array $user, array $vehicle): bool
    {
        return $user['role'] !== 'driver' || (int)$vehicle['driver_id'] === (int)$user['id'];
    }

    /** Vehicles for dropdowns (respecting role scope). */
    public static function options(array $user): array
    {
        [$where, $params] = self::scope($user);
        return DB::all("SELECT v.id, v.name, v.plate FROM vehicles v WHERE $where ORDER BY v.name", $params);
    }

    /** Latest known position of every visible vehicle (one JOIN with a sub-query). */
    public static function latest(array $user): array
    {
        [$where, $params] = self::scope($user);
        return DB::all(
            "SELECT v.id, v.name, v.plate, v.type, v.speed_limit, u.name AS driver_name,
                    p.lat, p.lng, p.speed, p.recorded_at
             FROM vehicles v
             LEFT JOIN users u ON u.id = v.driver_id
             LEFT JOIN location_pings p ON p.id = (SELECT MAX(id) FROM location_pings WHERE vehicle_id = v.id)
             WHERE $where ORDER BY v.name", $params
        );
    }

    public static function findByApiKey(string $key): ?array
    {
        return DB::one(
            'SELECT v.* FROM devices d JOIN vehicles v ON v.id = d.vehicle_id WHERE d.api_key = ?', [$key]
        );
    }

    /** Validate + clean input. Returns [cleanData, errors]. */
    public static function validate(array $in, ?int $ignoreId = null): array
    {
        $errors = Validator::check($in, [
            'name'            => 'required|max:100',
            'plate'           => 'required|max:20',
            'type'            => 'required',
            'speed_limit'     => 'required|int|between:10,200',
            'fence_lat'       => 'numeric|between:-90,90',
            'fence_lng'       => 'numeric|between:-180,180',
            'fence_radius_km' => 'numeric|between:0.1,500',
        ]);
        $type = trim((string)($in['type'] ?? ''));
        if ($type !== '' && !in_array($type, self::TYPES, true)) $errors['type'] = 'Choose a valid vehicle type.';

        $plate = strtoupper(trim((string)($in['plate'] ?? '')));
        if ($plate !== '' && !isset($errors['plate'])) {
            $dup = DB::value('SELECT COUNT(*) FROM vehicles WHERE plate = ? AND id <> ?', [$plate, $ignoreId ?? 0]);
            if ($dup) $errors['plate'] = 'This number plate is already registered.';
        }

        $fence = array_map(fn($k) => ($in[$k] ?? '') === '' ? null : $in[$k], ['fence_lat', 'fence_lng', 'fence_radius_km']);
        if (count(array_filter($fence, fn($x) => $x !== null)) % 3 !== 0) {
            $errors['fence_lat'] = 'Fill all three geofence fields, or leave all empty.';
        }

        $driver = ($in['driver_id'] ?? '') === '' ? null : (int)$in['driver_id'];
        if ($driver !== null && !DB::value("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'driver'", [$driver])) {
            $errors['driver_id'] = 'Selected driver does not exist.';
        }

        return [[
            'name' => trim((string)($in['name'] ?? '')), 'plate' => $plate, 'type' => $type,
            'driver_id' => $driver, 'speed_limit' => (int)($in['speed_limit'] ?? 80),
            'fence_lat' => $fence[0] !== null ? (float)$fence[0] : null,
            'fence_lng' => $fence[1] !== null ? (float)$fence[1] : null,
            'fence_radius_km' => $fence[2] !== null ? (float)$fence[2] : null,
        ], $errors];
    }

    public static function create(array $d): int
    {
        $pdo = DB::pdo();
        $pdo->beginTransaction(); // vehicle + its GPS device are created together or not at all
        try {
            DB::run(
                'INSERT INTO vehicles (name, plate, type, driver_id, speed_limit, fence_lat, fence_lng, fence_radius_km, created_at)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [$d['name'], $d['plate'], $d['type'], $d['driver_id'], $d['speed_limit'],
                 $d['fence_lat'], $d['fence_lng'], $d['fence_radius_km'], date('Y-m-d H:i:s')]
            );
            $id = DB::lastId();
            DB::run('INSERT INTO devices (vehicle_id, imei, api_key) VALUES (?,?,?)',
                [$id, '86' . random_int(1000000000000, 9999999999999), bin2hex(random_bytes(20))]);
            $pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function update(int $id, array $d): void
    {
        DB::run(
            'UPDATE vehicles SET name=?, plate=?, type=?, driver_id=?, speed_limit=?, fence_lat=?, fence_lng=?, fence_radius_km=? WHERE id=?',
            [$d['name'], $d['plate'], $d['type'], $d['driver_id'], $d['speed_limit'],
             $d['fence_lat'], $d['fence_lng'], $d['fence_radius_km'], $id]
        );
    }

    public static function delete(int $id): void { DB::run('DELETE FROM vehicles WHERE id = ?', [$id]); }

    public static function stats(array $user): array
    {
        [$where, $params] = self::scope($user);
        return [
            'vehicles' => (int)DB::value("SELECT COUNT(*) FROM vehicles v WHERE $where", $params),
            'trips'    => (int)DB::value("SELECT COUNT(*) FROM trips t JOIN vehicles v ON v.id = t.vehicle_id WHERE $where", $params),
            'alerts'   => (int)DB::value("SELECT COUNT(*) FROM alerts a JOIN vehicles v ON v.id = a.vehicle_id WHERE $where AND a.created_at >= ?",
                                         [...$params, date('Y-m-d H:i:s', time() - 86400)]),
        ];
    }
}
