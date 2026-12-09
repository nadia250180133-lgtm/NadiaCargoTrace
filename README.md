# NadiaCargoTrace — Global Freight Visibility & Logistics Management Platform

[![Laravel](https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.1%20%7C%208.2-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Leaflet](https://img.shields.io/badge/Leaflet-1.9.4-199900?style=for-the-badge&logo=leaflet&logoColor=white)](https://leafletjs.com)
[![Chart.js](https://img.shields.io/badge/Chart.js-4.x-FF6384?style=for-the-badge&logo=chart.js&logoColor=white)](https://www.chartjs.org)
[![Sanctum](https://img.shields.io/badge/Auth-Laravel_Sanctum-red?style=for-the-badge)](https://laravel.com/docs/10.x/sanctum)
[![License](https://img.shields.io/badge/License-MIT-blue.svg?style=for-the-badge)](LICENSE)
[![Live Hosting](https://img.shields.io/badge/Live_Hosting-Open_Project-0EA5E9?style=for-the-badge&logo=googlechrome&logoColor=white)](https://github.com/nadia250180133-lgtm/NadiaCargoTrace)

---

## 🌐 Live Hosting / Project Access

Open the **NadiaCargoTrace** project directly via the hosting link below:

🔗 **Hosting Link:** [https://github.com/nadia250180133-lgtm/NadiaCargoTrace](https://github.com/nadia250180133-lgtm/NadiaCargoTrace)

---

## 📌 Executive Summary

**NadiaCargoTrace** is an enterprise-grade **Global Shipment Visibility & Logistics Operations Management System** built on **Laravel 10**, designed to deliver real-time multi-modal freight monitoring, automated delay analytics, exception resolution, and auditable supply chain workflows. 

By combining interactive **Leaflet.js geospatial mapping**, a **Finite State Machine (FSM)** for shipment status lifecycle integrity, an automated **Deterministic ETA & Delay Engine**, real-time **weather telemetry** (via Open-Meteo API), and a secure **Sanctum-powered REST API**, NadiaCargoTrace bridges the visibility gap between logistics carriers, operations dispatchers, and end enterprise customers.

---

## 🚀 Key Features

### 1. Real-Time Shipment Visibility & Interactive Mapping
- **Geospatial Tracking:** Visualizes active cargo journeys across global ports and overland hubs using interactive Leaflet.js maps.
- **Dynamic Route Tracing:** Real-time polyline rendering connecting Origin, Waypoint tracking events, and Final Destination.
- **Waypoint History:** Granular chronological milestone logging with timestamps, GPS coordinates, handling facility, and status badges.

### 2. Finite State Machine (FSM) Lifecycle
- **Strict Business State Transition Rules:** Enforces strict state flow to prevent illegal logistics status changes (e.g., jumping from `CREATED` directly to `DELIVERED`).
- **Standard Lifecycle:**
  $$\text{CREATED} \longrightarrow \text{BOOKED} \longrightarrow \text{PICKED\_UP} \longrightarrow \text{IN\_TRANSIT} \longrightarrow \text{DELIVERED}$$
- **Disruption & Terminal States:** Supports `CUSTOMS_HOLD` during transit, and protects terminal states (`DELIVERED`, `CANCELLED`) against tampering.

### 3. Deterministic ETA & Delay Severity Engine
- **Automated Delay Calculation:** Automatically compares `expected_arrival` against `estimated_arrival` (ETA).
- **Three-Tier Threshold Grading:**
  - **LOW (0 – 6 Hours):** Minor transit delays, standard notification.
  - **MEDIUM (6 – 24 Hours):** Moderate disruption, operations alert.
  - **HIGH (> 24 Hours):** Critical operational delay, elevated severity and customer alert.
- **Automated Alert Generation:** Emits alerts and logs audit events whenever ETA shifts beyond operational thresholds.

### 4. Exception & Incident Management
- **Incident Categorization:** Classifies operational roadblocks (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `CARRIER_DELAY`, `DAMAGE_CARGO`, `DOCUMENTATION_ISSUE`).
- **Resolution Workflow:** Full audit loop with operator assignment, resolution notes, root cause logging, and resolution timestamps.

### 5. Multi-Tenant Role-Based Access Control (RBAC)
- **Role Isolation:** Built-in middleware (`CheckRole`) separating permissions across three organizational tiers:
  - **Administrator:** Global administration, carrier configuration, system settings, and complete immutable audit logs.
  - **Operator:** Dispatch management, shipment creation, tracking event entry, and exception resolution.
  - **Customer:** Self-service portal restricted strictly to their company's consignments and delivery statuses.

### 6. Live Weather Intelligence Integration
- **Open-Meteo Integration:** Fetches live weather conditions (temperature, wind speed, weather conditions) for any tracking waypoint.
- **Fail-Safe Design:** Configured with a 5-second timeout and fallback circuit breaker to prevent external API latency from blocking application execution.

### 7. Immutable Audit Trail
- Comprehensive enterprise change logging (`AuditLog`):
  - Captures Actor (User ID & Name), Action Type, Target Entity, Before & After JSON snapshots (attribute diffs), Client IP address, and timestamp.

### 8. Enterprise RESTful API (Laravel Sanctum)
- Full B2B integrations via token-authenticated API endpoints (`/api/*`) for third-party carrier integrations and ERP/WMS synchronization.

---

## 🏗️ System Architecture & Data Model

```
+-----------------------------------------------------------------------------------+
|                                 NadiaCargoTrace                                   |
+-----------------------------------------------------------------------------------+
       |                                       |                               |
       v                                       v                               v
 [ Web UI (Blade) ]                  [ REST API (Sanctum) ]           [ External Services ]
 - Tailwind CSS Modern Theme         - Token Authentication           - Open-Meteo Weather
 - Leaflet.js Mapping                - JSON Resources                 - Map Tile Servers
 - Chart.js Analytics                - Paginated Responses
       |                                       |
       +-------------------+-------------------+
                           |
                           v
           [ Service Layer (App\Services) ]
           - ShipmentService (FSM Validation)
           - EtaService (Delay Threshold Computation)
           - TrackingService (Waypoint Events & Geodata)
           - ExceptionService (Incident Resolution Loop)
           - ExternalApiService (HTTP Fallback Client)
                           |
                           v
             [ Eloquent Models & Database ]
             - Users (Roles: Admin, Operator, Customer)
             - Shipments <--- items (ShipmentItem)
             - TrackingEvents (Waypoints & Coordinates)
             - ShipmentExceptions (Disruptions)
             - Carriers & Locations
             - Notifications & AuditLogs
```

### Database Schema Highlights
| Table | Description |
| :--- | :--- |
| `users` | User credentials, contact info, and role assignment (`admin`, `operator`, `customer`). |
| `carriers` | Shipping lines and logistics freight forwarders with status codes and contact details. |
| `locations` | Ports, air hubs, and transit container yards with exact latitude/longitude coordinates. |
| `shipments` | Primary consignment record (cargo dimensions, status, schedule dates, delay metrics). |
| `shipment_items` | Itemized cargo contents, package descriptions, weights, and quantity. |
| `tracking_events`| Chronological GPS waypoints, transit statuses, location names, and milestone descriptions. |
| `shipment_exceptions` | Incident records detailing type, severity, status (`OPEN`, `INVESTIGATING`, `RESOLVED`), and resolution notes. |
| `audit_logs` | Immutable audit trail capturing JSON before-and-after change diffs and user attribution. |
| `notifications` | Internal alert notifications for delays, exception alerts, and shipment status changes. |

---

## 👥 Role-Based Access Control (RBAC) Matrix

| Feature / Action | Customer | Operator | Administrator |
| :--- | :---: | :---: | :---: |
| View Own Shipments & Status | ✅ | ✅ | ✅ |
| View All Shipments Across Carriers | ❌ | ✅ | ✅ |
| Interactive Map Tracking | ✅ (Own) | ✅ (All) | ✅ (All) |
| Create New Consignment / Shipment | ❌ | ✅ | ✅ |
| Post Waypoint Tracking Events | ❌ | ✅ | ✅ |
| Report & Resolve Exceptions | ❌ | ✅ | ✅ |
| Manage Logistics Carriers | ❌ | ❌ | ✅ |
| Access Full System Audit Logs | ❌ | ❌ | ✅ |
| Export Analytics & CSV Reports | ❌ | ✅ | ✅ |
| API Token Generation & Access | ✅ (Own Scope) | ✅ | ✅ |

---

## 💻 Tech Stack & Dependencies

- **Framework:** [Laravel 10.x](https://laravel.com)
- **Language:** [PHP 8.1+](https://php.net) (PHP 8.2 fully supported)
- **Database:** MySQL 5.7+ / 8.0+ or MariaDB 10.3+
- **Frontend Stack:** 
  - Blade Templating Engine
  - [Tailwind CSS](https://tailwindcss.com) (Modern Dark Navy Theme)
  - [Font Awesome 6](https://fontawesome.com)
  - [Leaflet.js 1.9.4](https://leafletjs.com) (Interactive OpenStreetMap Integration)
  - [Chart.js](https://www.chartjs.org) (Operational KPI & Delay Metrics)
- **API Authentication:** [Laravel Sanctum](https://laravel.com/docs/10.x/sanctum)
- **External Telemetry:** [Open-Meteo Weather Forecast API](https://open-meteo.com)

---

## ⚙️ Prerequisites & System Requirements

Before setting up NadiaCargoTrace, ensure your development or production environment has:

1. **PHP:** `^8.1` or `^8.2` with required extensions:
   - `BCMath`, `Ctype`, `cURL`, `DOM`, `Fileinfo`, `JSON`, `Mbstring`, `OpenSSL`, `PCRE`, `PDO`, `pdo_mysql`, `Tokenizer`, `XML`.
2. **Composer:** Version 2.x
3. **Database Server:** MySQL / MariaDB (e.g., included in XAMPP, Laragon, or standalone)
4. **Web Server:** Apache / Nginx or Laravel built-in server (`php artisan serve`)

---

## 🛠️ Step-by-Step Installation Guide

### Step 1: Clone or Navigate to the Project Directory
```bash
# If using XAMPP on Windows:
cd C:\xampp\htdocs\NadiaCargoTrace
```

### Step 2: Install Composer Dependencies
```bash
composer install
```

### Step 3: Setup Environment Configuration
Copy the `.env.example` file to create your active `.env`:
```bash
# Windows Command Prompt or PowerShell:
copy .env.example .env

# Or on Bash / Git Bash:
cp .env.example .env
```

### Step 4: Generate Application Encryption Key
```bash
php artisan key:generate
```

### Step 5: Configure the Database Connection
Open `.env` in your editor and configure your database settings:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nadiacargotrace
DB_USERNAME=root
DB_PASSWORD=
```
*(Make sure the database `nadiacargotrace` has been created in MySQL/phpMyAdmin beforehand if using default MySQL)*

### Step 6: Run Database Migrations and Seeders
Execute the database schema setup along with the realistic sample logistics data:
```bash
php artisan migrate:fresh --seed
```

This populates the database with:
- Standard system roles (`admin`, `operator`, `customer`).
- Master carrier profiles (Maersk, FastShip, CargoPro, Nusantara Freight).
- Major international ports (Tanjung Priok, Singapore, Shanghai, Rotterdam, Los Angeles).
- Realistic shipments with active waypoints, open exceptions, and historical audit logs.

### Step 7: Create Storage Symlink (Optional)
```bash
php artisan storage:link
```

### Step 8: Start the Local Development Server
```bash
php artisan serve
```
The application will be accessible at: **`http://127.0.0.1:8000`**

*(If running via XAMPP Apache virtual host, access via your configured vhost URL, e.g., `http://localhost/NadiaCargoTrace/public`)*

---

## 🔐 Default Demo Accounts

For evaluation and testing, the seeder provisions the following accounts:

| Role | Name | Email | Password | Access Level |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | Nadia Maulida | `admin@cargotrace.com` | `password` | Complete system access, audit logs, carrier master data |
| **Operator 1** | Sarah Johnson | `sarah@cargotrace.com` | `password` | Operations, shipment dispatch, tracking updates, exceptions |
| **Operator 2** | Budi Santoso | `budi@cargotrace.com` | `password` | Operations & exceptions handler |
| **Customer 1** | PT Global Industries | `procurement@globalind.com` | `password` | Client portal (Company A consignments only) |
| **Customer 2** | Tech Solutions Corp | `logistics@techsolutions.com` | `password` | Client portal (Company B consignments only) |

---

## 📡 REST API Reference

NadiaCargoTrace provides a RESTful API authenticated via **Laravel Sanctum Bearer Tokens**.

### 1. Authentication Endpoints

#### User Login (Obtain Bearer Token)
- **URL:** `POST /api/login`
- **Headers:** `Accept: application/json`
- **Request Body:**
```json
{
  "email": "sarah@cargotrace.com",
  "password": "password",
  "device_name": "API_Client"
}
```
- **Response (200 OK):**
```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "user": {
      "id": 2,
      "name": "Sarah Johnson",
      "email": "sarah@cargotrace.com",
      "role": "operator"
    },
    "token": "1|q5zY8Fv4N...bearer_token_string..."
  }
}
```

#### Get Authenticated User Profile
- **URL:** `GET /api/user`
- **Headers:** `Authorization: Bearer <token>`, `Accept: application/json`

#### User Logout (Revoke Token)
- **URL:** `POST /api/logout`
- **Headers:** `Authorization: Bearer <token>`, `Accept: application/json`

---

### 2. Shipments Endpoints

#### List All Shipments (With Filters & Pagination)
- **URL:** `GET /api/shipments`
- **Headers:** `Authorization: Bearer <token>`, `Accept: application/json`
- **Query Parameters:**
  - `status`: Filter by status (`CREATED`, `IN_TRANSIT`, `DELIVERED`, etc.)
  - `delay_status`: Filter by delay (`ON_TIME`, `DELAYED`)
  - `carrier_id`: Filter by specific carrier ID
  - `search`: Search shipment number or customer name
  - `per_page`: Number of records per page (default: `10`)

#### Create a New Shipment (Operator / Admin)
- **URL:** `POST /api/shipments`
- **Headers:** `Authorization: Bearer <token>`, `Content-Type: application/json`
- **Request Body:**
```json
{
  "shipment_number": "SHP-2026-9901",
  "customer_id": 4,
  "carrier_id": 1,
  "origin_id": 1,
  "destination_id": 4,
  "cargo_type": "Electronics & Precision Parts",
  "weight": 8500.50,
  "volume": 42.00,
  "expected_departure": "2026-12-01 08:00:00",
  "expected_arrival": "2026-12-20 18:00:00",
  "estimated_arrival": "2026-12-20 18:00:00",
  "items": [
    {
      "item_name": "Lithium Battery Cells",
      "quantity": 100,
      "package_type": "PALLET",
      "weight": 4000.00
    }
  ]
}
```

#### Get Shipment Details
- **URL:** `GET /api/shipments/{id}`
- **Headers:** `Authorization: Bearer <token>`, `Accept: application/json`

#### Update Shipment (Operator / Admin)
- **URL:** `PUT/PATCH /api/shipments/{id}`

#### Delete Shipment (Admin Only)
- **URL:** `DELETE /api/shipments/{id}`

---

### 3. Tracking & Milestones Endpoints

#### Add Tracking Waypoint Event
- **URL:** `POST /api/shipments/{id}/tracking`
- **Headers:** `Authorization: Bearer <token>`, `Content-Type: application/json`
- **Request Body:**
```json
{
  "status": "IN_TRANSIT",
  "location_name": "Suez Canal Transit Point",
  "latitude": 30.0444,
  "longitude": 31.2357,
  "description": "Vessel safely cleared northbound convoy passage.",
  "occurred_at": "2026-12-05 14:30:00"
}
```

---

### 4. Exceptions & Incident Management Endpoints

#### Report a Shipment Exception
- **URL:** `POST /api/shipments/{id}/exceptions`
- **Headers:** `Authorization: Bearer <token>`, `Content-Type: application/json`
- **Request Body:**
```json
{
  "type": "CUSTOMS_HOLD",
  "severity": "HIGH",
  "description": "Consignment detained at terminal customs for physical inspection of agricultural certificates."
}
```

#### Resolve an Exception
- **URL:** `PATCH /api/exceptions/{id}`
- **Headers:** `Authorization: Bearer <token>`, `Content-Type: application/json`
- **Request Body:**
```json
{
  "status": "RESOLVED",
  "resolution_notes": "Inspection completed successfully. Clean release document issued by authorities."
}
```

---

## 📂 Project Directory Structure

```
NadiaCargoTrace/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                     # Dedicated REST API Controllers
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── ResourceApiController.php
│   │   │   │   └── ShipmentApiController.php
│   │   │   ├── AuditLogController.php   # System audit log browser
│   │   │   ├── AuthController.php       # Web authentication (Login/Register/Logout)
│   │   │   ├── CarrierController.php    # Carrier directory
│   │   │   ├── DashboardController.php  # Main operational cockpit & KPI metrics
│   │   │   ├── ExceptionController.php  # Incident & exception management
│   │   │   ├── NotificationController.php # Alert notifications
│   │   │   ├── ReportController.php     # CSV exports & analytics
│   │   │   ├── ShipmentController.php   # Shipment lifecycle CRUD & detail view
│   │   │   └── TrackingController.php   # Geospatial map viewer
│   │   └── Middleware/
│   │       └── CheckRole.php            # RBAC authorization middleware
│   ├── Models/                          # Eloquent Data Models
│   │   ├── AuditLog.php
│   │   ├── Carrier.php
│   │   ├── Location.php
│   │   ├── Notification.php
│   │   ├── Shipment.php
│   │   ├── ShipmentException.php
│   │   ├── ShipmentItem.php
│   │   ├── TrackingEvent.php
│   │   └── User.php
│   └── Services/                        # Business Domain Logic
│       ├── EtaService.php               # Delay calculation & severity grading
│       ├── ExceptionService.php         # Incident creation & resolution loop
│       ├── ExternalApiService.php       # Open-Meteo Weather API integration
│       ├── ShipmentService.php          # FSM transitions & shipment management
│       └── TrackingService.php          # Waypoint sequencing & geolocation
├── config/
│   ├── cargotrace.php                   # Domain thresholds, units & route rules
│   └── ...
├── database/
│   ├── migrations/                      # Structured relational schemas
│   └── seeders/
│       └── DatabaseSeeder.php           # Realistic mock logistics dataset
├── resources/
│   └── views/                           # Blade templates (Tailwind CSS)
│       ├── audit_logs/                  # System audit log viewers
│       ├── auth/                        # Login & registration views
│       ├── carriers/                    # Carrier fleet directory
│       ├── dashboard/                   # High-level operational metrics
│       ├── exceptions/                  # Incident tracker
│       ├── layouts/                     # Master layout & navigation
│       ├── reports/                     # Report generation & exports
│       ├── shipments/                   # Shipment lists, detail & create views
│       └── tracking/                    # Interactive Leaflet live map
├── routes/
│   ├── api.php                          # REST API routes (Sanctum)
│   └── web.php                          # Web UI routes (Session Auth)
├── .env.example                         # Example environment variables
├── composer.json                        # PHP dependencies
└── README.md                            # Comprehensive project documentation
```

---

## 🧪 Maintenance & Useful Artisan Commands

### Clear Cache & Optimization
If configuration, route, or view changes do not take effect immediately, clear the application cache:
```bash
php artisan optimize:clear
```

### Re-seed Database
To reset all tables back to the clean baseline demonstration state:
```bash
php artisan migrate:fresh --seed
```

### Route Listing
View all registered Web and API endpoints:
```bash
php artisan route:list
```

---

## 🔒 Security Best Practices

- **Mass Assignment Protection:** Strict `$fillable` attribute definitions across all Eloquent models.
- **CSRF Token Verification:** Embedded CSRF tokens protect all state-modifying Web POST/PATCH/DELETE requests.
- **SQL Injection Prevention:** 100% parameter-bound queries via Eloquent ORM.
- **API Token Revocation:** Ephemeral, cryptographically secure personal access tokens via Laravel Sanctum.
- **Fail-Safe External Requests:** Strict 5-second timeouts with fallback handlers on external weather calls to prevent Denial of Service (DoS) caused by hanging sockets.

---

## 📄 License

The NadiaCargoTrace platform is open-source software licensed under the **[MIT License](LICENSE)**.

---

## 🤝 Support & Contribution

For inquiries, issue tracking, or operational contributions:
- Submit an issue on the repository issue tracker.
- Follow PSR-12 coding style guidelines when submitting Pull Requests.
