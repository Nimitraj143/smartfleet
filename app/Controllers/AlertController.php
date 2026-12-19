<?php
namespace App\Controllers;

use App\Core\{Auth, Request, View};
use App\Models\Alert;

final class AlertController
{
    public function index(Request $r, array $p): void
    {
        $type = (string)$r->get('type', '');
        View::render('alerts', ['title' => 'Alerts', 'type' => $type]
            + Alert::paginate(Auth::user(), $type, (int)$r->get('page', 1)));
    }
}
