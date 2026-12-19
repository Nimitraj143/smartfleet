# 📡 SmartFleet – GPS Fleet Tracking & Management System

Core PHP 8 • MVC • OOP • PDO • MySQL • REST/JSON • AJAX • Sessions & Cookies • Composer • Git

A web app where a company tracks its vehicles on a live map, sees trip history, gets overspeed and
geofence alerts, and exports reports. GPS devices send data to a REST API (a simulator plays the device).

## Run it (XAMPP, Windows) – step by step
**Needs:** XAMPP (Apache + MySQL + PHP 8.1 or newer) from https://www.apachefriends.org

1. Copy the `smartfleet` folder to `C:\xampp\htdocs\` so you have `C:\xampp\htdocs\smartfleet\public\index.php`.
2. Open **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL** (both turn green).
3. Open **Command Prompt** and create the database + demo data (run once):
   ```
   cd C:\xampp\htdocs\smartfleet
   C:\xampp\php\php.exe database\setup.php
   ```
   You should see "Setup complete (MySQL)". (Running it again resets all data.)
4. Open **http://localhost/smartfleet/public/** in Chrome and log in:

   | Role | Email | Password |
   |---|---|---|
   | Admin | admin@smartfleet.test | Admin@123 |
   | Manager | manager@smartfleet.test | Manager@123 |
   | Driver | ravi@smartfleet.test | Driver@123 |

5. Make the vehicles drive (needs internet for real road routes). Open a **second** Command Prompt:
   ```
   cd C:\xampp\htdocs\smartfleet
   C:\xampp\php\php.exe simulator\simulate.php --url=http://localhost/smartfleet/public
   ```
   Keep it open. The dashboard map, Trips and Alerts update every few seconds. Stop with Ctrl+C.
   Options: `--steps=300` `--interval=2` `--speedup=10` (higher = vehicles move faster).

## Troubleshooting
| Problem | Fix |
|---|---|
| MySQL will not start: "Port 3306 in use" | Edit XAMPP MySQL `my.ini`: change both `3306` to `3307`. Then in `config/config.php` use `host=127.0.0.1;port=3307;dbname=smartfleet`. |
| `setup.php`: "Access denied" | Your MySQL has a password. Put it in `config/config.php` (`'pass'`). |
| `setup.php`: "could not find driver" | In `C:\xampp\php\php.ini` make sure `extension=pdo_mysql` has no `;` in front. Restart Apache. |
| Simulator says "Server not reachable" | The `--url` is wrong. It must be exactly `http://localhost/smartfleet/public` |
| Simulator says "Could not get road routes" | No internet, or the routing service is blocked. Vehicles then move randomly. |
| Page shows 404 / blank | Use the `/smartfleet/public/` address (with `public`). Apache `mod_rewrite` must be on (default in XAMPP). |
| Map is grey | The map tiles need internet. |

No XAMPP? `php -S localhost:8000 -t public public/index.php` then
`php simulator/simulate.php --url=http://localhost:8000` (still needs MySQL and `setup.php`).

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
