# CargoTrace – Entity Relationship Diagram (ERD) & Data Dictionary

## 1. Entity Relationship Diagram

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (hasMany)"
    users ||--o{ shipments : "created_by (hasMany)"
    users ||--o{ tracking_events : "created_by (hasMany)"
    users ||--o{ shipment_exceptions : "reported_by / resolved_by"
    users ||--o{ notifications : "user_id (hasMany)"
    users ||--o{ audit_logs : "actor_id (hasMany)"

    carriers ||--o{ shipments : "carrier_id (hasMany)"
    locations ||--o{ shipments : "origin_location_id (hasMany)"
    locations ||--o{ shipments : "destination_location_id (hasMany)"
    locations ||--o{ tracking_events : "location_id (hasMany)"

    shipments ||--o{ shipment_items : "shipment_id (hasMany)"
    shipments ||--o{ tracking_events : "shipment_id (hasMany)"
    shipments ||--o{ shipment_exceptions : "shipment_id (hasMany)"
    shipments ||--o{ notifications : "shipment_id (hasMany)"
```

## 2. Cardinality & Design Decisions

- **`users` → `shipments` (1:N)**: A customer owns zero or more shipments (`customer_id`), and staff create shipments (`created_by`). Foreign key `customer_id` uses `RESTRICT ON DELETE` to preserve logistics history.
- **`carriers` → `shipments` (1:N)**: Each shipment is assigned to one carrier; a carrier handles many shipments.
- **`locations` → `shipments` (1:N, dual FK)**: Each shipment references distinct `origin_location_id` and `destination_location_id` rows in `locations`.
- **`shipments` → `shipment_items` (1:N)**: One shipment may carry multiple itemized cargo lines (`CASCADE ON DELETE`).
- **`shipments` → `tracking_events` (1:N)**: Append-only chronological history (`CASCADE ON DELETE`). Historical rows are never overwritten when status advances.
- **`shipments` → `shipment_exceptions` (1:N)**: Operational incidents tied to a shipment (`OPEN → INVESTIGATING → RESOLVED`) with `detected_at` and `resolved_at`.
- **`users` / `shipments` → `notifications` (1:N)**: In-app alerts for customers and operators.
- **`users` → `audit_logs` (1:N)**: Immutable trace of security and operational actions (`NULL ON DELETE` on actor so logs survive user removal).
- **`system_settings`**: Stores configurable ETA delay thresholds (`delay_threshold_hours`, `low_delay_max_hours`, `medium_delay_max_hours`) modifiable by Administrators.

## 3. Data Dictionary

### `users`
| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Primary user identifier |
| `name` | VARCHAR(255) | NOT NULL | Full name |
| `email` | VARCHAR(255) | UNIQUE, NOT NULL | Login email |
| `role` | VARCHAR(30) | INDEX, DEFAULT 'customer' | `admin`, `operator`, `customer` |
| `phone` | VARCHAR(30) | NULL | Contact phone |
| `company_name` | VARCHAR(255) | NULL | Customer or org name |
| `is_active` | BOOLEAN | INDEX, DEFAULT true | Account active status |
| `password` | VARCHAR(255) | NOT NULL | Bcrypt hashed password |
| `timestamps` | TIMESTAMP | NULL | `created_at`, `updated_at` |

### `carriers`
| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK | Carrier ID |
| `name` | VARCHAR(255) | NOT NULL | Carrier name |
| `code` | VARCHAR(30) | UNIQUE, NOT NULL | Standard carrier code |
| `service_type` | VARCHAR(30) | INDEX, DEFAULT 'SEA' | `SEA`, `AIR`, `LAND`, `MULTIMODAL` |
| `contact_email` | VARCHAR(255) | NULL | Support email |
| `contact_phone` | VARCHAR(40) | NULL | Support phone |
| `tracking_url_template` | VARCHAR(255) | NULL | External carrier reference URL |
| `is_active` | BOOLEAN | INDEX, DEFAULT true | Availability flag |

### `locations`
| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK | Location ID |
| `name` | VARCHAR(255) | NOT NULL | Hub/Port/Warehouse name |
| `code` | VARCHAR(30) | UNIQUE, NOT NULL | UN/LOCODE or hub code |
| `city` | VARCHAR(255) | NOT NULL | City name |
| `country` | VARCHAR(255) | INDEX, NOT NULL | Country name |
| `type` | VARCHAR(30) | INDEX, DEFAULT 'PORT' | `PORT`, `AIRPORT`, `WAREHOUSE`, `HUB` |
| `latitude` | DECIMAL(10,7) | NULL | Geographic latitude |
| `longitude` | DECIMAL(10,7) | NULL | Geographic longitude |

### `shipments`
| Column | Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK | Shipment ID |
| `shipment_number` | VARCHAR(50) | UNIQUE, NOT NULL | Public tracking number |
| `reference_number` | VARCHAR(60) | INDEX, NULL | Customer PO/Reference number |
| `customer_id` | BIGINT UNSIGNED | FK -> `users.id` | Owning customer |
| `carrier_id` | BIGINT UNSIGNED | FK -> `carriers.id` | Assigned carrier |
| `origin_location_id` | BIGINT UNSIGNED | FK -> `locations.id` | Origin location |
| `destination_location_id` | BIGINT UNSIGNED | FK -> `locations.id` | Destination location |
| `cargo_type` | VARCHAR(100) | NOT NULL | Cargo classification |
| `weight` | DECIMAL(10,2) | NOT NULL | Weight in kg |
| `volume` | DECIMAL(10,2) | NULL | Volume in m³ |
| `expected_departure` | DATETIME | NOT NULL | Planned departure |
| `expected_arrival` | DATETIME | INDEX, NOT NULL | Planned arrival (baseline) |
| `estimated_arrival` | DATETIME | NULL | Current ETA |
| `actual_departure` | DATETIME | NULL | Actual pickup/departure |
| `actual_arrival` | DATETIME | NULL | Actual delivery timestamp |
| `current_status` | VARCHAR(30) | INDEX, DEFAULT 'CREATED' | Lifecycle state |
| `current_location` | VARCHAR(255) | NULL | Derived from latest tracking event |
| `is_delayed` | BOOLEAN | INDEX, DEFAULT false | Deterministic delay flag |
| `delay_hours` | DECIMAL(8,2) | DEFAULT 0 | Calculated delay hours |
| `delay_severity` | VARCHAR(20) | DEFAULT 'NONE' | `NONE`, `LOW`, `MEDIUM`, `HIGH` |
| `delay_reason` | TEXT | NULL | Human-readable rule explanation |
| `created_by` | BIGINT UNSIGNED | FK -> `users.id`, NULL | Creating staff user |

### `shipment_items`, `tracking_events`, `shipment_exceptions`, `notifications`, `audit_logs`, `system_settings`
- **`shipment_items`**: `id`, `shipment_id` (FK), `item_name`, `sku`, `quantity`, `unit`, `weight`, `volume`, `description`, `timestamps`.
- **`tracking_events`**: `id`, `shipment_id` (FK), `event_type` (`STATUS_UPDATE`/`EXCEPTION`), `status`, `occurred_at`, `location_id` (FK nullable), `location_name`, `latitude`, `longitude`, `description`, `created_by` (FK), `timestamps`. Indexed on `(shipment_id, occurred_at)`.
- **`shipment_exceptions`**: `id`, `shipment_id` (FK), `exception_type`, `severity`, `status` (`OPEN`/`INVESTIGATING`/`RESOLVED`), `title`, `description`, `detected_at`, `resolved_at`, `resolution_notes`, `reported_by` (FK), `resolved_by` (FK), `timestamps`.
- **`notifications`**: `id`, `user_id` (FK), `shipment_id` (FK nullable), `type`, `title`, `message`, `is_read`, `read_at`, `timestamps`.
- **`audit_logs`**: `id`, `actor_id` (FK nullable), `action`, `entity_type`, `entity_id`, `description`, `old_values` (JSON), `new_values` (JSON), `ip_address`, `user_agent`, `timestamps`.
- **`system_settings`**: `id`, `key` (UNIQUE), `value`, `description`, `updated_by` (FK), `timestamps`.
