# CargoTrace Automated Test Evidence

**Test Runner**: PHPUnit 11.5.58 (`php artisan test`)  
**PHP Version**: 8.3.36  
**Framework**: Laravel 12.74.0  
**Database**: SQLite `:memory:` (configured in `phpunit.xml` for isolated deterministic test runs)

## Summary

- **Total Tests**: 13 passed (0 failed, 0 skipped)
- **Total Assertions**: 130 assertions

## Verified Test Cases

### `Tests\Unit\ExampleTest`
- `that true is true` — PASS

### `Tests\Feature\AuthAndAccessTest`
- `unauthenticated users cannot access protected web or api routes` — PASS (verifies `/dashboard`, `/shipments`, `/admin/users` redirect to `/login`, and `/api/user`, `/api/shipments` return `401`)
- `user can login with valid credentials and fails with invalid credentials` — PASS (verifies both web session and Sanctum API login/rejection)
- `api register assigns customer role and blocks privileged actions` — PASS (verifies server-enforced `customer` role and `403` on carrier/shipment creation)
- `operator cannot access admin only routes` — PASS (verifies `403` on `/admin/users`, `/admin/audit-logs`, `/carriers`, `/locations`, and `POST /api/carriers`)
- `customer can only view own shipments on web and api` — PASS (verifies owner `200` and non-owner `403` isolation on shipments and `/map`)

### `Tests\Feature\ShipmentAndTrackingTest`
- `operator can crud shipment via api and validation is enforced` — PASS (verifies `422` validation errors and full CRUD `201`/`200`)
- `lifecycle transitions are enforced and tracking events are append only` — PASS (verifies `CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`, rejects invalid skip `CREATED -> DELIVERED` and terminal transition out of `DELIVERED` with `422`, and preserves all 5 historical tracking events)

### `Tests\Feature\EtaAndExceptionTest`
- `deterministic eta and delay severity rules` — PASS (verifies `NONE`, `LOW` 0–6h, `MEDIUM` >6–24h, `HIGH` >24h, and configurable `delay_threshold_hours`)
- `exception reporting and resolution workflow` — PASS (verifies `OPEN -> INVESTIGATING -> RESOLVED`, `resolved_at` timestamp, ETA delay recalculation, and `422` on reopening `RESOLVED`)
- `external geocoding and weather apis handle success responses` — PASS (`Http::fake()` against Nominatim & Open-Meteo)
- `external geocoding and weather apis handle errors timeouts and empty data` — PASS (graceful `success: false` fallback on empty geocoding array and HTTP 500 weather response)

### `Tests\Feature\ExampleTest`
- `web pages render for authenticated roles` — PASS (verifies guest `/` redirect, `/login`, `/register`, `/dashboard` with `#hamburger-btn`, `/shipments`, `/shipments/create`, `/shipments/{id}`, `/shipments/{id}/edit`, `/shipments/{id}/timeline`, `/shipments/{id}/map`, `/map`, `/carriers`, `/locations`, `/exceptions`, `/notifications`, `/admin/users`, `/admin/audit-logs`, and `/lang/id` + `/lang/en` bilingual switching all work as expected)
