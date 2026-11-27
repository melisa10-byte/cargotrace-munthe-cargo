# CargoTrace REST API Documentation

Base URL: `http://127.0.0.1:8000/api`  
Authentication: **Laravel Sanctum** (`Authorization: Bearer <token>`)  
Content-Type / Accept: `application/json`

## Consistent Error Format

All API errors return JSON without stack traces:
- `401 Unauthenticated`: `{"success": false, "message": "Unauthenticated."}`
- `403 Forbidden`: `{"success": false, "message": "Forbidden. You do not have permission to perform this action."}`
- `404 Not Found`: `{"success": false, "message": "Requested resource was not found."}`
- `422 Validation / Business Rule Error`: `{"success": false, "message": "...", "errors": {...}}`

## Endpoints

### Authentication
| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Public | Register a new `customer` account & issue token (`201`) |
| `POST` | `/api/login` | Public | Authenticate user & issue Sanctum Bearer token (`200`) |
| `POST` | `/api/logout` | Bearer | Revoke current access token (`200`) |
| `GET` | `/api/user` | Bearer | Get authenticated user profile (`200`) |

### Shipments & Tracking
| Method | Endpoint | Roles | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments` | All (Customer scoped) | List shipments with search, filters, sorting, pagination |
| `POST` | `/api/shipments` | Admin, Operator | Create shipment + optional items (`201`) |
| `GET` | `/api/shipments/{id}` | Admin, Operator, Owner | Show shipment detail + deterministic `eta_analysis` |
| `PUT/PATCH` | `/api/shipments/{id}` | Admin, Operator | Update shipment & validate status transition |
| `DELETE` | `/api/shipments/{id}` | Admin, Operator | Delete shipment (`200`) |
| `GET` | `/api/shipments/{id}/tracking` | Admin, Operator, Owner | Get chronological tracking events |
| `POST` | `/api/shipments/{id}/tracking` | Admin, Operator | Append tracking event & advance lifecycle (`201`) |

### Exceptions
| Method | Endpoint | Roles | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/shipments/{id}/exceptions` | Admin, Operator, Owner | List exceptions for shipment |
| `POST` | `/api/shipments/{id}/exceptions` | Admin, Operator | Report exception (`201`) |
| `PATCH` | `/api/exceptions/{id}` | Admin, Operator | Update exception (`OPEN -> INVESTIGATING -> RESOLVED`) |

### Carriers, Locations, Dashboard, Notifications & External APIs
| Method | Endpoint | Roles | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/carriers` | All | List carriers (paginated) |
| `POST` | `/api/carriers` | Admin | Create carrier (`201`) |
| `GET/PUT/DELETE` | `/api/carriers/{id}` | All / Admin | View / update / delete carrier |
| `GET` | `/api/locations` | All | List locations (paginated) |
| `POST` | `/api/locations` | Admin | Create location (`201`) |
| `GET/PUT/DELETE` | `/api/locations/{id}` | All / Admin | View / update / delete location |
| `GET` | `/api/dashboard` | All (Customer scoped) | Dashboard KPIs & chart aggregations |
| `GET` | `/api/notifications` | All | List user notifications |
| `PATCH` | `/api/notifications/{id}/read` | Owner | Mark notification as read |
| `GET` | `/api/external/geocode?q=...` | All | Geocode query via Nominatim |
| `GET` | `/api/external/weather?lat=...&lon=...` | All | Current weather visibility via Open-Meteo |
