# CargoTrace – System Architecture

## 1. Layered Architecture Diagram

```mermaid
flowchart LR
    Browser["Browser (Blade + Tailwind + Vanilla JS + Leaflet + Chart.js)"]
    ApiClient["API Client / Postman (JSON + Sanctum Bearer Token)"]

    Routes["Routes (web.php & api.php)"]
    Middleware["Middleware (auth, auth:sanctum, RoleMiddleware)"]
    Requests["Form Requests (Validation & Auth)"]
    Controllers["Thin Controllers (Web & API)"]
    Policies["Laravel Policies (Resource Authorization)"]

    Services["Service Layer: ShipmentService, TrackingService, EtaService, ExceptionService, DashboardService, AuditLogService, NotificationService, ExternalApiService"]
    Models["Eloquent ORM Models"]
    MySQL[("MySQL 8 / MariaDB")]
    External["External APIs (Nominatim Geocoding & Open-Meteo Weather via Laravel HTTP Client)"]

    Browser --> Routes
    ApiClient --> Routes
    Routes --> Middleware --> Requests --> Controllers
    Controllers --> Policies
    Controllers --> Services
    Services --> Models --> MySQL
    Services --> External
```

## 2. Layer Responsibilities

1. **Routes & Middleware (`routes/web.php`, `routes/api.php`, `RoleMiddleware`)**:
   - Separates web session routes from stateless Sanctum API routes.
   - Verifies authentication, account `is_active` state, and role membership before reaching controllers.
2. **Form Requests (`app/Http/Requests/*`)**:
   - Centralizes input validation rules and role preconditions.
3. **Controllers (`app/Http/Controllers/Web/*`, `app/Http/Controllers/Api/*`)**:
   - Strictly handle HTTP concerns (request parsing, policy authorization via `$this->authorize()`, delegating to services, returning Blade views or API Resources).
4. **Service Layer (`app/Services/*`)**:
   - **`ShipmentService`**: Role-scoped queries, search/filter/pagination, transactional creation/updates.
   - **`TrackingService`**: Enforces deterministic lifecycle state machine and chronological append-only history.
   - **`EtaService`**: Deterministic delay calculation using configurable thresholds (`system_settings` + `config/cargotrace.php`).
   - **`ExceptionService`**: Manages exception lifecycle (`OPEN → INVESTIGATING → RESOLVED`), timeline markers, and stakeholder alerts.
   - **`ExternalApiService`**: Uses Laravel `Http::timeout()` client for Nominatim Geocoding and Open-Meteo/OpenWeatherMap weather with graceful timeout/error/empty handling.
   - **`AuditLogService` & `NotificationService`**: Cross-cutting traceability and in-app notifications.
5. **Global Exception Handling (`bootstrap/app.php`)**:
   - Maps domain `BusinessRuleException`, `ValidationException`, `AuthenticationException`, `AuthorizationException`, and `ModelNotFoundException` to consistent JSON responses without leaking stack traces on API routes.
