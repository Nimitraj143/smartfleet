<?php
namespace App\Controllers\Api;

use App\Core\{Auth, Request, Response};
use App\Models\Vehicle;

/** JSON REST API for vehicles. Reads need login; writes need admin + CSRF header. */
final class VehicleApiController
{
    public function index(Request $r, array $p): void
    {
        $res = Vehicle::paginate(Auth::user(), trim((string)$r->get('q', '')), (int)$r->get('page', 1), 20);
        Response::json(['data' => $res['rows'], 'meta' => ['total' => $res['total'], 'page' => $res['page'], 'pages' => $res['pages']]]);
    }

    public function latest(Request $r, array $p): void
    {
        $rows = Vehicle::latest(Auth::user());
        $now = time();
        foreach ($rows as &$v) {
            $age = $v['recorded_at'] ? $now - strtotime($v['recorded_at']) : null;
            $v['seconds_ago'] = $age;
            $v['status'] = $age === null || $age > 120 ? 'offline' : ((float)$v['speed'] > 0 ? 'moving' : 'stopped');
            $v['overspeed'] = $v['speed'] !== null && (float)$v['speed'] > (int)$v['speed_limit'];
        }
        Response::json(['data' => $rows, 'server_time' => date('c')]);
    }

    public function show(Request $r, array $p): void
    {
        $v = Vehicle::find((int)$p['id']);
        if (!$v || !Vehicle::canView(Auth::user(), $v)) Response::json(['error' => 'Vehicle not found'], 404);
        if (Auth::user()['role'] !== 'admin') unset($v['api_key']); // device secret is admin-only
        Response::json(['data' => $v]);
    }

    public function store(Request $r, array $p): void
    {
        [$clean, $errors] = Vehicle::validate($r->input());
        if ($errors) Response::json(['error' => 'Validation failed', 'errors' => $errors], 422);
        $id = Vehicle::create($clean);
        Response::json(['data' => Vehicle::find($id)], 201);
    }

    public function update(Request $r, array $p): void
    {
        $id = (int)$p['id'];
        if (!Vehicle::find($id)) Response::json(['error' => 'Vehicle not found'], 404);
        [$clean, $errors] = Vehicle::validate($r->input(), $id);
        if ($errors) Response::json(['error' => 'Validation failed', 'errors' => $errors], 422);
        Vehicle::update($id, $clean);
        Response::json(['data' => Vehicle::find($id)]);
    }

    public function destroy(Request $r, array $p): void
    {
        $id = (int)$p['id'];
        if (!Vehicle::find($id)) Response::json(['error' => 'Vehicle not found'], 404);
        Vehicle::delete($id);
        Response::json(['status' => 'deleted']);
    }
}
