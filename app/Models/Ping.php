<?php
namespace App\Models;

use App\Core\Database as DB;

final class Ping
{
    public static function last(int $vehicleId): ?array
    {
        return DB::one('SELECT * FROM location_pings WHERE vehicle_id = ? ORDER BY id DESC LIMIT 1', [$vehicleId]);
    }

    public static function insert(int $vehicleId, float $lat, float $lng, float $speed, string $at): void
    {
        DB::run('INSERT INTO location_pings (vehicle_id, lat, lng, speed, recorded_at) VALUES (?,?,?,?,?)',
            [$vehicleId, $lat, $lng, $speed, $at]);
    }
}
