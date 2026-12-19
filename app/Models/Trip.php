<?php
namespace App\Models;

use App\Core\Database as DB;

final class Trip
{
    public static function open(int $vehicleId): ?array
    {
        return DB::one('SELECT * FROM trips WHERE vehicle_id = ? AND ended_at IS NULL ORDER BY id DESC', [$vehicleId]);
    }

    public static function start(int $vehicleId, string $at): int
    {
        DB::run('INSERT INTO trips (vehicle_id, started_at) VALUES (?, ?)', [$vehicleId, $at]);
        return DB::lastId();
    }

    public static function progress(int $id, float $km, float $speed): void
    {
        DB::run('UPDATE trips SET distance_km = distance_km + ?, max_speed = CASE WHEN ? > max_speed THEN ? ELSE max_speed END WHERE id = ?',
            [round($km, 3), $speed, $speed, $id]);
    }

    public static function end(int $id, string $at): void { DB::run('UPDATE trips SET ended_at = ? WHERE id = ?', [$at, $id]); }

    /** Trip list with JOINs (vehicle + driver). $vehicleId = 0 means all. */
    public static function search(array $user, int $vehicleId, int $page, int $per = 10): array
    {
        [$where, $params] = self::filter($user, $vehicleId);
        $total = (int)DB::value("SELECT COUNT(*) FROM trips t JOIN vehicles v ON v.id = t.vehicle_id WHERE $where", $params);
        $pages = max(1, (int)ceil($total / $per));
        $page  = min(max(1, $page), $pages);
        $rows  = DB::all(
            "SELECT t.*, v.name AS vehicle_name, v.plate, u.name AS driver_name
             FROM trips t JOIN vehicles v ON v.id = t.vehicle_id LEFT JOIN users u ON u.id = v.driver_id
             WHERE $where ORDER BY t.started_at DESC LIMIT " . (int)$per . ' OFFSET ' . (int)(($page - 1) * $per),
            $params
        );
        return compact('rows', 'total', 'page', 'pages');
    }

    public static function all(array $user, int $vehicleId): array
    {
        [$where, $params] = self::filter($user, $vehicleId);
        return DB::all(
            "SELECT t.*, v.name AS vehicle_name, v.plate, u.name AS driver_name
             FROM trips t JOIN vehicles v ON v.id = t.vehicle_id LEFT JOIN users u ON u.id = v.driver_id
             WHERE $where ORDER BY t.started_at DESC", $params
        );
    }

    private static function filter(array $user, int $vehicleId): array
    {
        $where = '1=1'; $params = [];
        if ($user['role'] === 'driver') { $where .= ' AND v.driver_id = ?'; $params[] = $user['id']; }
        if ($vehicleId > 0)             { $where .= ' AND t.vehicle_id = ?'; $params[] = $vehicleId; }
        return [$where, $params];
    }
}
