# 📡 SmartFleet – GPS Fleet Tracking & Management System

Core PHP 8 • MVC • OOP • PDO • MySQL • REST/JSON • AJAX • Sessions & Cookies • Composer • Git

A web app where a company tracks its vehicles on a live map, sees trip history, gets overspeed and
geofence alerts, and exports reports. GPS devices send data to a REST API (a simulator plays the device).

## Run it (XAMPP, Windows)
1. Copy this folder to `C:\xampp\htdocs\smartfleet`. Start **Apache** and **MySQL** in XAMPP.
2. Open a terminal in the folder and run:
   ```
   composer install        (skip if the vendor folder is already there)
   php database/setup.php  (creates database "smartfleet", tables, demo data)
   ```
   (Or import `database/schema.sql` in phpMyAdmin, then run setup.php for demo data.)
3. Open **http://localhost/smartfleet/public/** and log in:

   | Role | Email | Password |
   |---|---|---|
   | Admin | admin@smartfleet.test | Admin@123 |
   | Manager | manager@smartfleet.test | Manager@123 |
   | Driver | ravi@smartfleet.test | Driver@123 |

4. Make vehicles move – in a second terminal:
   ```
   php simulator/simulate.php --url=http://localhost/smartfleet/public
   ```
   Watch the dashboard map, Trips and Alerts pages update.

No XAMPP? `php -S localhost:8000 -t public public/index.php` then `php simulator/simulate.php`.
DB password is not empty? Edit `config/config.php`.

## Folder map (MVC)
```
public/index.php        Front controller: ALL requests enter here, routes are defined here
app/Core/               Mini-framework: Router, Request, Response, View, Auth, Csrf, Validator, Database (PDO)
app/Models/             Database logic (User, Vehicle, Trip, Alert, Ping) – only place with SQL
app/Controllers/        Handle a request, call models, choose a view (+ Api/ for JSON)
app/Services/           TrackingService: the business rules for one GPS reading
app/Views/              HTML templates (always escaped with e())
database/               schema.sql (MySQL), setup.php (tables + demo data)
simulator/simulate.php  Fake GPS device
```

## How one GPS reading flows
`simulate.php` → `POST /api/v1/locations` (header `X-API-Key`) → `LocationController` validates →
`TrackingService` (in a DB transaction): saves ping → starts/updates/ends trip → checks speed limit and
geofence (Haversine distance) → saves alerts → JSON reply. Dashboard JS polls `GET /api/v1/vehicles/latest`
every 5 s and moves the markers.

## REST API
| Method | URL | Who |
|---|---|---|
| POST | /api/v1/locations | Device (X-API-Key) |
| GET | /api/v1/vehicles, /api/v1/vehicles/{id}, /api/v1/vehicles/latest | Logged-in users |
| POST / PUT / DELETE | /api/v1/vehicles, /api/v1/vehicles/{id} | Admin + `X-CSRF-Token` header |

Status codes used: 200, 201, 401, 403, 404, 419 (bad CSRF), 422 (validation), 500.

## Security features (good interview talking points)
- PDO **prepared statements** everywhere → no SQL injection
- `password_hash` / `password_verify` (bcrypt); `session_regenerate_id` on login
- **CSRF tokens** on every state-changing request
- Output escaping with `htmlspecialchars` → no XSS
- Role-based access (admin / manager / driver) in router middleware + data scoping in models
- Login lock after 5 failed tries; "remember me" stores only a hashed token
- CSV export neutralises spreadsheet formula injection

## Interview Q&A cheat-sheet
- **Why MVC?** Separates SQL (models), request logic (controllers) and HTML (views), so each can change independently.
- **Why PDO?** Prepared statements stop SQL injection; same API for many databases.
- **Sessions vs cookies?** Session data lives on the server; the browser only holds the session id cookie. "Remember me" uses a second cookie with a random token whose hash is in the DB.
- **Why a transaction in TrackingService?** Ping, trip and alerts must all save together or not at all.
- **What does Composer do here?** PSR-4 autoloading: class `App\Models\Vehicle` loads from `app/Models/Vehicle.php`.
- **Join example?** Trips JOIN vehicles LEFT JOIN users (driver) – see `Trip::search()`.
