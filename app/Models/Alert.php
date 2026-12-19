<?php
namespace App\Models;

use App\Core\Database as DB;

final class Alert
{
    public static function create(int $vehicleId, string $type, string $message, string $at): void
    {
        DB::run('INSERT INTO alerts (vehicle_id, type, message, created_at) VALUES (?,?,?,?)', [$vehicleId, $type, $message, $at]);
    }

    /** Avoid alert spam: was the same alert raised in the last 5 minutes? */
    public static function recentlyRaised(int $vehicleId, string $type, string $at): bool
    {
        $since = date('Y-m-d H:i:s', strtotime($at) - 300);
        return (bool)DB::value('SELECT COUNT(*) FROM alerts WHERE vehicle_id = ? AND type = ? AND created_at >= ?', [$vehicleId, $type, $since]);
    }

    public static function paginate(array $user, string $type, int $page, int $per = 15): array
    {
        $where = '1=1'; $params = [];
        if ($user['role'] === 'driver') { $where .= ' AND v.driver_id = ?'; $params[] = $user['id']; }
        if (in_array($type, ['overspeed', 'geofence'], true)) { $where .= ' AND a.type = ?'; $params[] = $type; }
        $total = (int)DB::value("SELECT COUNT(*) FROM alerts a JOIN vehicles v ON v.id = a.vehicle_id WHERE $where", $params);
        $pages = max(1, (int)ceil($total / $per));
        $page  = min(max(1, $page), $pages);
        $rows  = DB::all(
            "SELECT a.*, v.name AS vehicle_name, v.plate FROM alerts a JOIN vehicles v ON v.id = a.vehicle_id
             WHERE $where ORDER BY a.created_at DESC, a.id DESC LIMIT " . (int)$per . ' OFFSET ' . (int)(($page - 1) * $per),
            $params
        );
        return compact('rows', 'total', 'page', 'pages');
    }
}
