<?php
namespace App\Controllers;

use App\Core\{Auth, Request, Response, View};
use App\Models\{User, Vehicle};

/** Web pages for vehicle CRUD. Create/edit/delete = admin only. */
final class VehicleController
{
    public function index(Request $r, array $p): void
    {
        $user = Auth::user();
        $q    = trim((string)$r->get('q', ''));
        $res  = Vehicle::paginate($user, $q, (int)$r->get('page', 1));
        View::render('vehicles/index', ['title' => 'Vehicles', 'q' => $q] + $res);
    }

    public function create(Request $r, array $p): void
    {
        View::render('vehicles/form', [
            'title' => 'Add vehicle', 'vehicle' => ['speed_limit' => 80, 'type' => 'Truck'],
            'errors' => [], 'drivers' => User::drivers(), 'action' => '/vehicles', 'method' => 'POST',
        ]);
    }

    public function store(Request $r, array $p): void
    {
        [$clean, $errors] = Vehicle::validate($r->input());
        if ($errors) {
            http_response_code(422);
            View::render('vehicles/form', [
                'title' => 'Add vehicle', 'vehicle' => $r->input(), 'errors' => $errors,
                'drivers' => User::drivers(), 'action' => '/vehicles', 'method' => 'POST',
            ]);
            return;
        }
        Vehicle::create($clean);
        flash('success', 'Vehicle added. A GPS device key was generated.');
        Response::redirect('/vehicles');
    }

    public function edit(Request $r, array $p): void
    {
        $v = Vehicle::find((int)$p['id']) ?? Response::abort(404, 'Vehicle not found');
        View::render('vehicles/form', [
            'title' => 'Edit vehicle', 'vehicle' => $v, 'errors' => [],
            'drivers' => User::drivers(), 'action' => '/vehicles/' . $v['id'], 'method' => 'PUT',
        ]);
    }

    public function update(Request $r, array $p): void
    {
        $id = (int)$p['id'];
        $v = Vehicle::find($id) ?? Response::abort(404, 'Vehicle not found');
        [$clean, $errors] = Vehicle::validate($r->input(), $id);
        if ($errors) {
            http_response_code(422);
            View::render('vehicles/form', [
                'title' => 'Edit vehicle', 'vehicle' => $r->input() + $v, 'errors' => $errors,
                'drivers' => User::drivers(), 'action' => "/vehicles/$id", 'method' => 'PUT',
            ]);
            return;
        }
        Vehicle::update($id, $clean);
        flash('success', 'Vehicle updated.');
        Response::redirect('/vehicles');
    }

    public function destroy(Request $r, array $p): void
    {
        Vehicle::find((int)$p['id']) ?? Response::abort(404, 'Vehicle not found');
        Vehicle::delete((int)$p['id']);
        flash('success', 'Vehicle deleted.');
        Response::redirect('/vehicles');
    }
}
