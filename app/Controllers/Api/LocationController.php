<?php
namespace App\Controllers\Api;

use App\Core\{Request, Response, Validator};
use App\Models\Vehicle;
use App\Services\TrackingService;

/** POST /api/v1/locations  (called by the GPS device, authenticated with X-API-Key) */
final class LocationController
{
    public function store(Request $r, array $p): void
    {
        $key = $r->header('X-API-Key');
        $vehicle = $key !== '' ? Vehicle::findByApiKey($key) : null;
        if (!$vehicle) Response::json(['error' => 'Invalid or missing API key'], 401);

        $in = $r->input();
        $errors = Validator::check($in, [
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'speed' => 'required|numeric|between:0,400',
        ]);
        if ($errors) Response::json(['error' => 'Validation failed', 'errors' => $errors], 422);

        $result = (new TrackingService())->record($vehicle, (float)$in['lat'], (float)$in['lng'], (float)$in['speed'], date('Y-m-d H:i:s'));
        Response::json(['status' => 'ok', 'vehicle' => $vehicle['name']] + $result, 201);
    }
}
