<?php
// Front controller: every request enters here (see .htaccess).
declare(strict_types=1);

// php -S (built-in server): let real files (css/js) be served directly
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) return false;
}

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\{AlertController, AuthController, DashboardController, ReportController, TripController, VehicleController};
use App\Controllers\Api\{LocationController, VehicleApiController};
use App\Core\{Auth, Config, Request, Response, Router};

date_default_timezone_set('Asia/Kolkata');
Auth::start();

set_exception_handler(function (Throwable $e) {
    error_log($e);
    $msg = Config::get('debug') ? $e->getMessage() : 'Something went wrong.';
    (new Request())->isApi() ? Response::json(['error' => $msg], 500) : Response::abort(500, $msg);
});

$router = new Router();
// --- Auth
$router->add('GET',  '/login',  [AuthController::class, 'showLogin']);
$router->add('POST', '/login',  [AuthController::class, 'login'],  ['csrf']);
$router->add('POST', '/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);
// --- Pages
$router->add('GET', '/',          [DashboardController::class, 'index'], ['auth']);
$router->add('GET', '/vehicles',  [VehicleController::class, 'index'],   ['auth']);
$router->add('GET', '/trips',     [TripController::class, 'index'],      ['auth']);
$router->add('GET', '/alerts',    [AlertController::class, 'index'],     ['auth']);
$router->add('GET', '/reports/trips.csv', [ReportController::class, 'tripsCsv'], ['auth', 'staff']);
// --- Vehicle admin pages (admin only)
$router->add('GET',    '/vehicles/create',    [VehicleController::class, 'create'],  ['auth', 'admin']);
$router->add('POST',   '/vehicles',           [VehicleController::class, 'store'],   ['auth', 'admin', 'csrf']);
$router->add('GET',    '/vehicles/{id}/edit', [VehicleController::class, 'edit'],    ['auth', 'admin']);
$router->add('PUT',    '/vehicles/{id}',      [VehicleController::class, 'update'],  ['auth', 'admin', 'csrf']);
$router->add('DELETE', '/vehicles/{id}',      [VehicleController::class, 'destroy'], ['auth', 'admin', 'csrf']);
// --- REST API
$router->add('POST',   '/api/v1/locations',         [LocationController::class, 'store']);               // device (API key)
$router->add('GET',    '/api/v1/vehicles',          [VehicleApiController::class, 'index'],   ['auth']);
$router->add('GET',    '/api/v1/vehicles/latest',   [VehicleApiController::class, 'latest'],  ['auth']);
$router->add('GET',    '/api/v1/vehicles/{id}',     [VehicleApiController::class, 'show'],    ['auth']);
$router->add('POST',   '/api/v1/vehicles',          [VehicleApiController::class, 'store'],   ['auth', 'admin', 'csrf']);
$router->add('PUT',    '/api/v1/vehicles/{id}',     [VehicleApiController::class, 'update'],  ['auth', 'admin', 'csrf']);
$router->add('DELETE', '/api/v1/vehicles/{id}',     [VehicleApiController::class, 'destroy'], ['auth', 'admin', 'csrf']);

$router->dispatch(new Request());
