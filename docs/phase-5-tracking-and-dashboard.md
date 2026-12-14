# QueueKH — Phase 5: Customer Queue Tracking & Owner Dashboard API

**Status:** Implemented & Verified  
**Timezone:** `Asia/Phnom_Penh` (UTC+7)  
**Scope Alignment:** Features 6 & 7 of `AGENTS.md` (Customer Tracking, Owner Dashboard, Staff & Settings Admin APIs)  

---

## 1. Objectives & Business Rules

Phase 5 completes the customer-facing queue tracking data pipeline and the backend-aggregated Owner Dashboard & Admin REST APIs:

1. **Backend-Owned Tracking Metrics:** Queue position (`queue_position`), people ahead (`people_ahead`), currently serving ticket (`currently_serving_number`), and estimated wait time (`estimated_wait_minutes`) are computed exclusively on the Laravel backend.
2. **Customer Data Privacy:** Customer tracking endpoints never expose other customers' names, emails, or phone numbers — only numeric queue numbers and aggregate wait calculations.
3. **Backend-Only Dashboard Aggregation:** All Owner Dashboard totals and queue activity metrics are aggregated via SQL queries in `DashboardService` (no frontend-calculated totals; no accounting/revenue scope creep).
4. **Strict Role Enforcement:**
   - Customer queue tracking (`GET /api/queue/my-status`) is restricted to `customer` role.
   - Admin endpoints (`/api/admin/*`) are restricted strictly to active `owner` accounts.
   - Deactivating a staff account immediately revokes all of its Sanctum personal access tokens.
5. **No WebSockets (MVP Scope):** Refresh uses standard REST API calls and explicit user refresh controls.

---

## 2. API Endpoint Specifications

All responses follow the standard envelope:
- Success: `{ "status": true, "message": "...", "data": ... }`
- Validation error (`422`): `{ "status": false, "message": "Validation failed.", "errors": { ... } }`
- Authorization errors: `401 Unauthenticated`, `403 Forbidden`, `404 Not Found`.

### 2.1 Customer Queue Tracking

#### `GET /api/queue/my-status`
- **Access:** Authenticated `customer` (`auth:sanctum`, `role:customer`)
- **Purpose:** Returns the customer's active daily queue entry for today (`Asia/Phnom_Penh`), currently serving queue number, people ahead, estimated wait time, and today's confirmed/pending appointment fallback if not yet checked in.

**Example Response (`200 OK`):**
```json
{
  "status": true,
  "message": "Customer queue status fetched successfully.",
  "data": {
    "date": "2026-12-11",
    "timezone": "Asia/Phnom_Penh",
    "last_updated_at": "2026-12-11T10:15:00+07:00",
    "currently_serving_number": 1,
    "active_entry": {
      "queue_number": 3,
      "queue_date": "2026-12-11",
      "queue_status": "waiting",
      "queue_position": 2,
      "people_ahead": 1,
      "estimated_wait_minutes": 60,
      "appointment": {
        "id": 12,
        "service_name": "Hair Wash & Blow Dry",
        "appointment_date": "2026-12-11",
        "start_time": "11:00",
        "end_time": "11:30",
        "status": "checked_in",
        "queue_number": 3,
        "queue_position": 2
      }
    },
    "confirmed_today": null,
    "pending_today": null
  }
}
```

#### Queue Status Mapping & Estimated Wait Calculation
- **Status mapping** (from `AppointmentStatus`):
  - `serving` → `serving`
  - `checked_in` with `called_at != null` → `called`
  - `checked_in` → `waiting`
  - `completed` (with `queue_number`) → `completed`
  - `no_show` (with `queue_number`) → `skipped`
- **Estimated wait minutes** (computed only when `queue_status === "waiting"`, `null` otherwise):
  1. Sum `service_duration_snapshot` of all `checked_in` appointments strictly ahead (`queue_number < customer.queue_number`) for today.
  2. If the number of currently `serving` appointments meets or exceeds `salon_settings.max_concurrent_bookings`, add the minimum remaining minutes across currently `serving` appointments (`max(5, duration - elapsed_minutes)`).
  3. Divide queued-ahead minutes by `max(1, max_concurrent_bookings)` (rounded up).
- **Updated Customer Appointments Endpoints:**
  - `GET /api/appointments` now batch-attaches `queue_position` (single grouped query, zero N+1) for all `checked_in` appointments.
  - `GET /api/appointments/{appointment}` attaches `queue_position` for `checked_in` appointments (`null` otherwise).

---

### 2.2 Owner Dashboard & Admin REST APIs

All `/api/admin/*` endpoints require `auth:sanctum` and `role:owner`.

#### `GET /api/admin/dashboard`
- **Query Params:** `?date=YYYY-MM-DD` (optional; defaults to today in `Asia/Phnom_Penh`).
- **Response (`200 OK`):**
```json
{
  "status": true,
  "message": "Owner dashboard summary fetched successfully.",
  "data": {
    "date": "2026-12-11",
    "timezone": "Asia/Phnom_Penh",
    "appointments": {
      "total": 7,
      "pending": 1,
      "confirmed": 1,
      "checked_in": 1,
      "serving": 1,
      "completed": 1,
      "cancelled": 1,
      "rejected": 0,
      "no_show": 1,
      "all_pending_requests": 2
    },
    "queue_activity": {
      "currently_serving_count": 1,
      "waiting_count": 1,
      "currently_serving_numbers": [1],
      "latest_queue_number": 3,
      "completed_from_queue_count": 1
    },
    "services": {
      "active_count": 5,
      "inactive_count": 0
    },
    "staff": {
      "active_count": 2,
      "inactive_count": 0
    }
  }
}
```

#### Staff Management APIs
| Method | Endpoint | Purpose | Key Rules |
|---|---|---|---|
| `GET` | `/api/admin/staff` | List all staff accounts | Returns users with `role = staff`, ordered by name. |
| `POST` | `/api/admin/staff` | Create staff account | Validates `name`, unique `email`, optional `phone`, confirmed `password` (min 8). Role is always forced to `staff` on the server. |
| `PATCH` | `/api/admin/staff/{user}/status` | Activate / deactivate staff | Accepts `{ "is_active": boolean }`. Rejects non-staff targets (`422`). Revokes all Sanctum tokens when deactivated. |

#### Salon Settings APIs
| Method | Endpoint | Purpose | Key Rules |
|---|---|---|---|
| `GET` | `/api/admin/settings` | Fetch salon settings | Returns singleton `SalonSetting` (`Asia/Phnom_Penh`). |
| `PUT` | `/api/admin/settings` | Update salon settings | Validates `salon_name`, `open_time` (`H:i`), `close_time` (`H:i`, strictly `after:open_time`), `slot_interval_minutes` (`5..120`), `max_concurrent_bookings` (`1..50`), `cancellation_cutoff_minutes` (`0..1440`). |

---

## 3. Architecture & Affected Files

### Backend (`backend/`)
- `app/Services/QueueService.php` — Added `attachQueuePositions()`, `getCustomerQueueStatus()`, and `estimateWaitMinutes()`.
- `app/Services/DashboardService.php` — Daily appointment totals, queue activity, service counts, and staff counts via SQL aggregation.
- `app/Http/Controllers/Api/AppointmentController.php` — Attaches backend `queue_position` on customer `index` and `show`.
- `app/Http/Controllers/Api/CustomerQueueController.php` — `GET /api/queue/my-status`.
- `app/Http/Controllers/Api/AdminDashboardController.php` — `GET /api/admin/dashboard`.
- `app/Http/Controllers/Api/AdminStaffController.php` — Staff account listing, creation, and status toggling.
- `app/Http/Controllers/Api/AdminSettingController.php` — Salon settings read and update.
- `app/Http/Requests/Admin/StoreStaffRequest.php`, `UpdateStaffStatusRequest.php`, `UpdateSalonSettingRequest.php`.
- `app/Http/Resources/SalonSettingResource.php`.
- `routes/api.php` — Registered customer queue and owner admin routes.

### Frontend (`frontend/`)
- `types/queue.ts` — Added `CustomerQueueApiResponse` and `AdminDashboardSummary`.
- `composables/useQueue.ts` — Connected directly to `GET /api/queue/my-status`, populating real `currentlyServingNumber`, `peopleAhead`, and `estimatedWaitMinutes` on `/queue`.
- `pages/admin/index.vue` — Upgraded Owner Dashboard with live date-selectable KPI cards and daily queue activity from `GET /api/admin/dashboard`.

---

## 4. Verification Coverage

- **Feature & Integration Tests:**
  - `tests/Feature/CustomerQueueTrackingTest.php` — Position & wait-time calculation, privacy (zero PII leak of other customers), all lifecycle states (`none`, `pending`, `confirmed`, `waiting`, `serving`, `completed`), `queue_position` on `/api/appointments`, and customer-only RBAC (`401`/`403`).
  - `tests/Feature/AdminDashboardTest.php` — Daily stats aggregation, date filtering, staff CRUD/deactivation token revocation, salon settings validation, owner-only RBAC (`401`/`403`), and full end-to-end lifecycle integration (`Customer Book → Staff Confirm & Check-In → Customer Track Queue → Staff Call Next & Complete → Owner Dashboard`).
- **Frontend Build:** Verified clean `npm run build` after connecting `useQueue.ts` and `/admin`.
