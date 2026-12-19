<?php
namespace App\Controllers;

use App\Core\{Auth, Request};
use App\Models\Trip;

final class ReportController
{
    public function tripsCsv(Request $r, array $p): void
    {
        $rows = Trip::all(Auth::user(), (int)$r->get('vehicle', 0));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="trips-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Trip ID', 'Vehicle', 'Plate', 'Driver', 'Started', 'Ended', 'Distance (km)', 'Max speed (km/h)']);
        foreach ($rows as $t) {
            // Prefix risky cells so spreadsheet apps never run them as formulas
            $safe = fn($s) => preg_match('/^[=+\-@]/', (string)$s) ? "'" . $s : $s;
            fputcsv($out, [$t['id'], $safe($t['vehicle_name']), $t['plate'], $safe($t['driver_name'] ?? '-'),
                $t['started_at'], $t['ended_at'] ?? 'In progress', $t['distance_km'], $t['max_speed']]);
        }
        fclose($out);
        exit;
    }
}
