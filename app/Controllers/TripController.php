<?php
namespace App\Controllers;

use App\Core\{Auth, Request, View};
use App\Models\{Trip, Vehicle};

final class TripController
{
    public function index(Request $r, array $p): void
    {
        $user = Auth::user();
        $vid  = (int)$r->get('vehicle', 0);
        View::render('trips', [
            'title' => 'Trip history', 'vid' => $vid, 'vehicles' => Vehicle::options($user),
        ] + Trip::search($user, $vid, (int)$r->get('page', 1)));
    }
}
