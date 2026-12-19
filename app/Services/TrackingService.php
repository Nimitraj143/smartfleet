<?php
namespace App\Services;

use App\Core\Database as DB;
use App\Core\Geo;
use App\Models\{Alert, Ping, Trip};

/** Business logic for one incoming GPS reading. */
final class TrackingService
{
    /** @return array{trip_id:?int, alerts:string[]} */
    public function record(array $vehicle, float $lat, float $lng, float $speed, string $at): array
    {
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try {
            $vid    = (int)$vehicle['id'];
            $prev   = Ping::last($vid);
            Ping::insert($vid, $lat, $lng, $speed, $at);

            // --- Trip handling: moving = trip open, stopped = trip closed
            $trip = Trip::open($vid);
            $tripId = $trip['id'] ?? null;
            if ($speed > 0) {
                if (!$trip) {
                    $tripId = Trip::start($vid, $at);
                } else {
                    $km = $prev ? Geo::distanceKm((float)$prev['lat'], (float)$prev['lng'], $lat, $lng) : 0.0;
                    Trip::progress($tripId, $km, $speed);
                }
                if (!$trip) Trip::progress($tripId, 0, $speed);
            } elseif ($trip) {
                Trip::end($tripId, $at);
                $tripId = null;
            }

            // --- Alerts
            $alerts = [];
            if ($speed > (int)$vehicle['speed_limit'] && !Alert::recentlyRaised($vid, 'overspeed', $at)) {
                $msg = sprintf('Overspeed: %.0f km/h (limit %d km/h)', $speed, $vehicle['speed_limit']);
                Alert::create($vid, 'overspeed', $msg, $at);
                $alerts[] = $msg;
            }
            if ($vehicle['fence_lat'] !== null && $vehicle['fence_radius_km'] !== null) {
                $away = Geo::distanceKm((float)$vehicle['fence_lat'], (float)$vehicle['fence_lng'], $lat, $lng);
                if ($away > (float)$vehicle['fence_radius_km'] && !Alert::recentlyRaised($vid, 'geofence', $at)) {
                    $msg = sprintf('Left geofence: %.1f km from base (allowed %.1f km)', $away, $vehicle['fence_radius_km']);
                    Alert::create($vid, 'geofence', $msg, $at);
                    $alerts[] = $msg;
                }
            }

            $pdo->commit();
            return ['trip_id' => $tripId, 'alerts' => $alerts];
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
