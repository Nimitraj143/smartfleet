<?php
namespace App\Controllers;

use App\Core\{Auth, Request, View};
use App\Models\Vehicle;

final class DashboardController
{
    public function index(Request $r, array $p): void
    {
        $user = Auth::user();
        View::render('dashboard', [
            'title'   => 'Live Dashboard',
            'stats'   => Vehicle::stats($user),
            'leaflet' => true,
            'scripts' => ['assets/dashboard.js'],
        ]);
    }
}
