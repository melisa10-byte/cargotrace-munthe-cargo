# Munthe Cargo (CargoTrace) – Global Shipment Visibility & Tracking Platform

**Munthe Cargo** (built for the *CargoTrace – Global Shipment Visibility & Tracking Platform* brief) is a full-stack logistics management and shipment visibility web application built with **Laravel 12**, **MySQL 8 / MariaDB**, **Blade Templates**, **Tailwind CSS**, **Vanilla JavaScript (Fetch API)**, **Leaflet.js + OpenStreetMap**, **Chart.js**, and **Laravel Sanctum**.

It enables logistics companies and their customers to manage shipments, enforce deterministic shipment lifecycle transitions, track chronological milestones on an interactive route map, detect delays using configurable rules, manage operational exceptions, and monitor KPIs on a real-time database-backed dashboard.

---

## Table of Contents

1. [Problem & Solution](#problem--solution)
2. [Features](#features)
3. [Tech Stack](#tech-stack)
4. [User Roles & Demo Accounts](#user-roles--demo-accounts)
5. [Windows XAMPP Installation Guide](#windows-xampp-installation-guide)
6. [Running Automated Tests](#running-automated-tests)
7. [REST API & Postman Collection](#rest-api--postman-collection)
8. [Architecture & Documentation](#architecture--documentation)
9. [Known Limitations & Future Work](#known-limitations--future-work)
10. [Attribution](#attribution)

---

## Problem & Solution

- **Problem**: Shipment updates are fragmented across carriers; customers lack real-time visibility into route progress and ETA; delays and exceptions are not tracked centrally for operator triage.
- **Solution**: CargoTrace centralizes shipments, cargo items, carriers, locations, append-only tracking events, deterministic ETA/delay evaluations, exception workflows, in-app notifications, and audit logging behind role-based access control.

---

## Features

- **Authentication & RBAC**: Session-based web auth + Laravel Sanctum token API auth for `admin`, `operator`, and `customer` roles, enforced by backend middleware and Laravel Policies.
- **Shipment Management (CRUD)**: Full lifecycle management with cargo items, search by shipment/reference number, multi-criteria filtering (status, carrier, origin, destination, date range, delay status), sorting, and server-side pagination.
- **Deterministic Shipment Lifecycle**: Enforces `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (`DELIVERED` is terminal; invalid jumps or backward transitions return HTTP `422`).
- **Append-Only Tracking Timeline**: Preserves full chronological history, validates event timestamps, distinguishes normal updates from exception markers, and derives current location from the latest valid event.
- **Configurable ETA & Delay Rules**: Compares `estimated_arrival` vs `expected_arrival` (`0–6h`: `LOW`, `>6–24h`: `MEDIUM`, `>24h`: `HIGH`) with administrator-configurable thresholds and transparent reason output.
- **Exception Management**: Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE` with `OPEN → INVESTIGATING → RESOLVED` transitions and detection/resolution timestamps.
- **Interactive Global & Route Maps + External APIs**:
  - **Global World Map (`/map`)**: Interactive world-wide shipment visibility map plotting all authorized shipment routes, current locations, delays, and exceptions with quick route focusing.
  - **Single-Shipment Route Map**: Leaflet.js + OpenStreetMap (with OpenFreeMap vector labels) showing Origin, Destination, and Tracking Event markers + popups.
  - **Geocoding API** (OpenStreetMap Nominatim) and **Weather API** (Open-Meteo / optional OpenWeatherMap) via Laravel HTTP Client with timeout, error, and empty-response handling.
- **Bilingual UI & Map (`EN | ID`)**: Instant switching between **English** and **Indonesian** across all pages, ETA explanations, weather widgets, and map labels (`name:en` / `name:id`).
- **Responsive Mobile Dashboard**: Fixed non-scrolling desktop sidebar, mobile hamburger drawer, and responsive card views for shipments and audit logs.
- **Real-Time Database Dashboard**: Live KPI counts, delay/exception rates, and Chart.js visualizations.
- **Notifications & Audit Logs**: In-app notifications for stakeholders and immutable audit log entries for critical actions.

---

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 12, Eloquent ORM, Laravel Sanctum, Laravel HTTP Client
- **Database**: MySQL 8+ (XAMPP MariaDB compatible)
- **Frontend**: Blade Templates, Tailwind CSS (CDN), Vanilla JavaScript + Fetch API, Leaflet.js + OpenStreetMap, Chart.js
- **Testing**: PHPUnit 11

---

## User Roles & Demo Accounts

Seeded by `CargoTraceSeeder` (`php artisan db:seed`):

| Role | Email | Password | Permissions Summary |
| :--- | :--- | :--- | :--- |
| **Administrator (Melisa Novianti)** | `admin@cargotrace.local` | `Admin@12345` | Manage users & delay thresholds, carriers, locations, view all shipments, dashboard, audit logs |
| **Logistics Operator** | `operator@cargotrace.local` | `Operator@12345` | Create/edit/delete shipments, append tracking events, report & resolve exceptions |
| **Customer 1** | `customer1@cargotrace.local` | `Customer@12345` | View own shipments, ETA, timeline, route map, notifications, and relevant exceptions |
| **Customer 2** | `customer2@cargotrace.local` | `Customer@12345` | View own shipments only (isolated from Customer 1) |

---

## Windows XAMPP Installation Guide

Follow these steps to run CargoTrace locally on Windows using XAMPP:

1. **Prepare PHP and Composer**
   - Install XAMPP with PHP 8.3+ (e.g., `C:\xamppbaru\php`).
   - Ensure `php` and `composer` are available in your Windows `PATH` (`php -v`, `composer --version`).
2. **Prepare XAMPP**
   - Open XAMPP Control Panel (or run `C:\xamppbaru\xampp-control.exe`).
3. **Start MySQL**
   - Start the **MySQL** module in XAMPP Control Panel (port `3306`).
4. **Create Database via phpMyAdmin**
   - Open `http://localhost/phpmyadmin`.
   - Create a new database named `cargotrace1` with collation `utf8mb4_unicode_ci`.
5. **Configure `.env`**
   - Copy `.env.example` to `.env` if it does not exist:
     ```powershell
     copy .env.example .env
     ```
   - Verify database settings in `.env`:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=cargotrace1
     DB_USERNAME=root
     DB_PASSWORD=
     ```
6. **Install Dependencies**
   ```powershell
   composer install
   ```
7. **Generate Application Key**
   ```powershell
   php artisan key:generate
   ```
8. **Run Database Migrations**
   ```powershell
   php artisan migrate
   ```
9. **Run Database Seeders**
   ```powershell
   php artisan db:seed
   ```
10. **Run Laravel Development Server**
    ```powershell
    php artisan serve
    ```
11. **Open in Browser**
    - Visit `http://127.0.0.1:8000` and sign in using one of the demo accounts above.

---

## Running Automated Tests

Automated tests run against an isolated SQLite `:memory:` database configured in `phpunit.xml` so your development MySQL database is never modified.

```powershell
php artisan test
```

See [docs/TEST_EVIDENCE.md](docs/TEST_EVIDENCE.md) for the test suite breakdown and verified execution results.

---

## REST API & Postman Collection

- API documentation: [docs/API.md](docs/API.md)
- Postman Collection (import directly into Postman): [docs/CargoTrace.postman_collection.json](docs/CargoTrace.postman_collection.json)

---

## Architecture & Documentation

- [ERD & Data Dictionary](docs/ERD.md)
- [System Architecture](docs/ARCHITECTURE.md)
- [REST API Reference](docs/API.md)
- [Test Evidence](docs/TEST_EVIDENCE.md)

---

## Known Limitations & Future Work

- **External Carrier EDI / Live GPS**: Tracking events are entered by logistics operators or via REST API; real-time AIS/ADS-B vessel or hardware GPS streams are outside the MVP scope.
- **Email & Webhook Alerts**: Notifications are delivered in-app (`notifications` table). Email/SMS/Webhook dispatchers can be added cleanly via Laravel Queues and Mailables.
- **Tailwind Build Pipeline**: Uses Tailwind CSS Play CDN to keep Windows XAMPP setup Node-free; switching to Vite + PostCSS is recommended for production minification.
- **Multi-Warehouse / Multi-Tenant Isolation**: Currently scoped per customer user; organization-level teams can be added via a `companies` entity.

---

## Attribution

- **Laravel Framework & Laravel Sanctum** (MIT License) – [laravel.com](https://laravel.com)
- **Tailwind CSS** (MIT License) – [tailwindcss.com](https://tailwindcss.com)
- **Leaflet.js** (BSD-2-Clause License) – [leafletjs.com](https://leafletjs.com)
- **MapLibre GL JS & `@maplibre/maplibre-gl-leaflet`** (BSD-3-Clause / ISC License) – [maplibre.org](https://maplibre.org)
- **OpenStreetMap, OpenFreeMap & Nominatim** (`© OpenStreetMap contributors`, ODbL) – [openstreetmap.org](https://www.openstreetmap.org), [openfreemap.org](https://openfreemap.org)
- **Open-Meteo API** (CC BY 4.0) – [open-meteo.com](https://open-meteo.com)
- **Chart.js** (MIT License) – [chartjs.org](https://www.chartjs.org)
