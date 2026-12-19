<div align="center">

# 📡 SmartFleet

**GPS Fleet Tracking & Management System** built with Core PHP 8, MySQL and a hand-written MVC framework.

![CI](https://github.com/Nimitraj143/smartfleet/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

</div>

A company tracks its vehicles on a **live map**, reviews **trip history**, gets **overspeed and geofence alerts**, and exports **CSV reports**.
GPS trackers send their position to a **REST API**; a built-in simulator plays the tracker and drives vehicles along real roads.

> Built as a PHP learning project with no framework, so every layer (router, auth, validation, database access) is plain, readable PHP.

## 📸 Screenshots

**Live dashboard**: vehicles move on the map in real time (pink = overspeeding)

![Live dashboard](docs/screenshots/dashboard.png)

**Trip history**: distance, max speed, driver, CSV export

![Trip history](docs/screenshots/trips.png)


## ✨ Features

| Area | What it does |
|---|---|
| **Live dashboard** | Map (Leaflet + OpenStreetMap) that updates every 5 s with AJAX, no page reload. Vehicle status: moving / stopped / offline. |
| **Trips** | A trip opens when a vehicle starts moving and closes when it stops. Distance (Haversine) and max speed are tracked. |
| **Alerts** | Overspeed and geofence-exit alerts, with a 5-minute cool-down so the same alert is not repeated. |
| **Vehicles** | Add, edit, delete, search, pagination. Every vehicle gets a GPS device with its own API key. |
| **Roles** | **Admin** manages everything · **Manager** monitors and exports · **Driver** sees only their own vehicle. |
| **Reports** | CSV export of trip history (spreadsheet-formula safe). |
| **REST API** | JSON endpoints with proper HTTP status codes. |

## 🧱 Tech stack

- **Backend:** PHP 8 (OOP, namespaces, strict types), custom MVC, PSR-4 autoloading with Composer
- **Database:** MySQL via **PDO prepared statements**, foreign keys, indexes, joins, transactions
- **Frontend:** HTML5, CSS3, vanilla JavaScript (`fetch` / AJAX), Leaflet
- **Auth & security:** sessions, "remember me" cookie, bcrypt, CSRF tokens, XSS escaping, role-based access
- **Quality:** automated tests, GitHub Actions CI, no framework dependencies

## 🏗️ Architecture

```mermaid
flowchart LR
    D[GPS device / simulator] -- "POST /api/v1/locations<br/>X-API-Key" --> R
    B[Browser] -- "pages + AJAX" --> R
    R["public/index.php<br/>Router + middleware<br/>(auth, role, CSRF)"] --> C[Controllers]
    C --> S[TrackingService]
    C --> M[Models - PDO]
    S --> M
    M --> DB[(MySQL)]
    C --> V[Views - HTML]
```

**What happens when a GPS reading arrives:** validate → (in one DB transaction) save ping → open / update / close trip → check speed limit and geofence → save alerts → JSON reply.

## 🗄️ Database

```mermaid
erDiagram
    users ||--o{ vehicles : "drives"
    vehicles ||--|| devices : "has"
    vehicles ||--o{ location_pings : "reports"
    vehicles ||--o{ trips : "makes"
    vehicles ||--o{ alerts : "raises"
    users {
        int id PK
        string email UK
        string password_hash
        enum role "admin, manager, driver"
    }
    vehicles {
        int id PK
        string plate UK
        int driver_id FK
        int speed_limit
        decimal fence_lat
        decimal fence_lng
        decimal fence_radius_km
    }
    devices {
        int id PK
        int vehicle_id FK
        string api_key UK
    }
    location_pings {
        bigint id PK
        int vehicle_id FK
        decimal lat
        decimal lng
        decimal speed
        datetime recorded_at
    }
    trips {
        int id PK
        int vehicle_id FK
        datetime started_at
        datetime ended_at
        decimal distance_km
        decimal max_speed
    }
    alerts {
        int id PK
        int vehicle_id FK
        enum type "overspeed, geofence"
        string message
        datetime created_at
    }
```

## 🚀 Getting started (XAMPP on Windows)

**Needs:** [XAMPP](https://www.apachefriends.org) (Apache + MySQL + PHP 8.1+) and [Composer](https://getcomposer.org).

1. Clone or download into `C:\xampp\htdocs\smartfleet`:
   ```bash
   git clone https://github.com/Nimitraj143/smartfleet.git C:\xampp\htdocs\smartfleet
   cd C:\xampp\htdocs\smartfleet
   composer install
   ```
2. Open **XAMPP Control Panel** → start **Apache** and **MySQL**.
3. Create the database and demo data (run once; running again resets the data):
   ```bash
   C:\xampp\php\php.exe database\setup.php
   ```
4. Open **http://localhost/smartfleet/public/** and sign in with a demo account:

   | Role | Email | Password |
   |---|---|---|
   | Admin | `admin@smartfleet.test` | `Admin@123` |
   | Manager | `manager@smartfleet.test` | `Manager@123` |
   | Driver | `ravi@smartfleet.test` | `Driver@123` |

   > These are **demo-only** accounts created by `setup.php`. Never use them in production.
5. Make the vehicles drive (needs internet for real road routes), in a **second** terminal:
   ```bash
   C:\xampp\php\php.exe simulator\simulate.php --url=http://localhost/smartfleet/public
   ```
   Options: `--steps=300` `--interval=2` `--speedup=10` (higher = vehicles move faster). Stop with `Ctrl+C`.

<details>
<summary><b>Troubleshooting</b></summary>

| Problem | Fix |
|---|---|
| MySQL won't start: "Port 3306 in use" | In XAMPP's MySQL `my.ini` change both `3306` to `3307`, then use `host=127.0.0.1;port=3307;dbname=smartfleet` in `config/config.php`. |
| `setup.php`: "Access denied" | Your MySQL has a password. Set it in `config/config.php` (`'pass'`). |
| `setup.php`: "could not find driver" | In `php.ini`, enable `extension=pdo_mysql` (remove the `;`), restart Apache. |
| Simulator: "Server not reachable" | `--url` must be exactly `http://localhost/smartfleet/public`. |
| Simulator: "Could not get road routes" | No internet or routing service blocked; vehicles move randomly instead. |
| 404 / blank page | Use the address with `/public/`. Apache `mod_rewrite` must be on (default in XAMPP). |
| Grey map | Map tiles need internet. |

No XAMPP? `php -S localhost:8000 -t public public/index.php` (MySQL and `setup.php` still needed).
</details>

## 🔌 REST API

Base path: `/api/v1`. Responses are JSON.

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `POST` | `/locations` | Device — `X-API-Key` header | Send a GPS reading `{"lat":28.54,"lng":77.39,"speed":42}` |
| `GET` | `/vehicles` | Logged-in | List vehicles (`?q=`, `?page=`) |
| `GET` | `/vehicles/latest` | Logged-in | Latest position + status of each vehicle (used by the map) |
| `GET` | `/vehicles/{id}` | Logged-in | One vehicle |
| `POST` | `/vehicles` | Admin + `X-CSRF-Token` | Create vehicle (and its device key) |
| `PUT` | `/vehicles/{id}` | Admin + `X-CSRF-Token` | Update vehicle |
| `DELETE` | `/vehicles/{id}` | Admin + `X-CSRF-Token` | Delete vehicle |

**Status codes:** `200` OK · `201` Created · `401` not logged in / bad key · `403` forbidden · `404` not found · `419` bad CSRF token · `422` validation error · `500` server error.

Example — send a reading as a device:

```bash
curl -X POST http://localhost/smartfleet/public/api/v1/locations \
  -H "X-API-Key: <device-key>" -H "Content-Type: application/json" \
  -d '{"lat": 28.5355, "lng": 77.3910, "speed": 72}'
# {"status":"ok","vehicle":"Delivery Truck 1","trip_id":1,"alerts":["Overspeed: 72 km/h (limit 60 km/h)"]}
```

## 📁 Project structure

```
public/index.php        Front controller: every request enters here, routes are declared here
app/Core/               Mini framework: Router, Request, Response, View, Auth, Csrf, Validator, Database (PDO), Geo
app/Models/             All SQL lives here (User, Vehicle, Trip, Alert, Ping)
app/Controllers/        Handle a request, call models, pick a view  (Api/ = JSON controllers)
app/Services/           TrackingService: business rules for one GPS reading
app/Views/              HTML templates (all output escaped)
database/               schema.sql (MySQL) · setup.php (tables + demo data)
simulator/simulate.php  Fake GPS tracker driving on real roads (OpenStreetMap routing)
tests/run.php           Automated tests (no extra libraries)
```

## 🔒 Security

- **SQL injection:** every query uses PDO prepared statements
- **Passwords:** `password_hash` / `password_verify` (bcrypt); session id regenerated on login
- **CSRF:** token required on every state-changing request (forms and API)
- **XSS:** all output escaped with `htmlspecialchars`
- **Access control:** role checks in router middleware **and** data scoping in models (a driver can't fetch another driver's vehicle, even by guessing an ID)
- **Brute force:** login locks for 60 s after 5 failed attempts
- **Remember me:** cookie holds a random token; only its hash is stored
- **CSV export:** cells starting with `= + - @` are neutralised (spreadsheet formula injection)

## 🧪 Tests

```bash
php tests/run.php        # or: composer test
```

30 checks covering the Haversine distance, validation rules, vehicle rules (duplicate plates, role scoping), and the trip / alert engine (trip open and close, overspeed, geofence, 5-minute alert cool-down). Tests run on an in-memory SQLite database, so your MySQL data is never touched. GitHub Actions runs them, plus a PHP syntax check, on every push.

## 🗺️ Roadmap

- [ ] User management page for admins
- [ ] Live updates with WebSockets / Server-Sent Events instead of polling
- [ ] Route replay for past trips on the map
- [ ] Docker Compose setup
- [ ] Email / SMS notifications for alerts

## 👤 Author

**Nimit Raj** — Computer Science student, Galgotias University
[LinkedIn](https://www.linkedin.com/in/nimit-raj-377b0b296/) · [GitHub](https://github.com/Nimitraj143) · nimitraj16@gmail.com

Released under the [MIT License](LICENSE).
