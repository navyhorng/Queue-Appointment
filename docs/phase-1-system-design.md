# QueueKH — Phase 1: Requirements & System Design

**Status:** Draft for Project Owner Review & Approval  
**Target Salon:** Single Beauty Salon, Phnom Penh, Cambodia  
**Timezone:** `Asia/Phnom_Penh` (UTC+7)  
**MVP Timeline:** 30 Days  

---

## 1. Project Proposal & Problem Statement

### Problem Statement
A single beauty salon in Phnom Penh currently handles appointment requests and walk-in/checked-in waiting queues manually (via phone calls, chat messages, or paper logs). This causes double-bookings, unclear waiting times for customers, missed or forgotten booking requests, and no reliable daily summary for the salon owner.

### Project Proposal
Build **QueueKH**, a focused web-based appointment booking and daily queue management MVP using a **Laravel REST API (MySQL + Sanctum)** and a **Nuxt 3 (Vue 3 + TypeScript + Tailwind CSS)** frontend. It gives customers self-service booking and queue tracking, gives staff a deterministic daily queue console, and gives the owner control over services, staff accounts, and daily business metrics.

---

## 2. Requirements Summary

### 2.1 Business Requirements
- **BR-1:** All salon schedules, booking dates, queue dates, and daily statistics operate in `Asia/Phnom_Penh` (UTC+7).
- **BR-2:** Only active services can be booked; historical appointments preserve the price and duration agreed at booking time.
- **BR-3:** Concurrent booking requests must never create conflicting appointments beyond salon capacity.
- **BR-4:** Appointment status changes must follow explicit, server-enforced state transitions.
- **BR-5:** Daily queue ordering must be deterministic and protected against concurrent `call-next` race conditions.
- **BR-6:** Customers may only view and cancel their own appointments.

### 2.2 Functional Requirements
- **FR-1 (Auth & RBAC):** Customer registration, login, logout, current user endpoint, role-based access (`customer`, `staff`, `owner`).
- **FR-2 (Services):** Public active service listing/details; Owner CRUD and activate/deactivate toggle.
- **FR-3 (Booking):** Availability check endpoint, appointment request creation with backend re-verification, customer cancellation.
- **FR-4 (Appointment Management):** Staff confirm, reject, check-in, no-show, cancel; Owner full visibility.
- **FR-5 (Daily Queue):** Daily queue list, check-in entry into queue, `call-next`, `start` serving, `complete`, `no-show`.
- **FR-6 (Customer Tracking):** Current appointment status, live-refreshed queue position (polling/manual refresh, no WebSockets), appointment history.
- **FR-7 (Owner Dashboard & Settings):** Backend-aggregated daily totals by status, daily queue activity, staff management, basic salon settings (hours, slot interval, capacity).

### 2.3 Non-Functional Requirements
- **Security:** Sanctum token/session auth, server-side role & ownership policies, hashed passwords, Form Request validation, no mass-assignment, no stack traces in production.
- **Data Integrity:** InnoDB transactions + `SELECT ... FOR UPDATE` row locking on booking creation and queue `call-next`.
- **Usability:** Responsive mobile-first customer views and fast desktop/tablet staff queue console.
- **Maintainability:** Clear separation of Controllers, Form Requests, Services, Policies, Enums, and API Resources; strict TypeScript on Nuxt 3.

---

## 3. User Roles & Use Cases

| Role | Key Capabilities |
|---|---|
| **Customer** | Register/login, browse active services, check available slots, book appointment, track status & queue position, cancel eligible appointment, view history. |
| **Staff** | Login, view daily/pending appointments, confirm/reject requests, check in arrived customers, view daily queue, call next customer, start serving, complete service, mark no-show/cancel. |
| **Owner** | All Staff capabilities + manage services (create/update/activate/deactivate), manage staff accounts, manage salon settings, view backend-aggregated daily dashboard stats. |

```mermaid
flowchart LR
  C["Customer"] -->|Register / Login| Auth
  C -->|Browse & Book| Appt["Appointments"]
  C -->|Track Status & Queue| Queue["Daily Queue"]
  S["Staff"] -->|Confirm / Reject / Check-in| Appt
  S -->|Call Next / Start / Complete / No-Show| Queue
  O["Owner"] -->|Manage Services, Staff, Settings| Admin["Salon Admin"]
  O -->|View Daily Stats| Dash["Owner Dashboard"]
```

---

## 4. Database Design (ERD & Table Specifications)

```mermaid
erDiagram
  USERS ||--o{ APPOINTMENTS : "books (customer_id)"
  USERS ||--o{ APPOINTMENTS : "handles (handled_by)"
  SERVICES ||--o{ APPOINTMENTS : "booked for (service_id)"
  SALON_SETTINGS ||--|| USERS : "configured by (optional)"

  USERS {
    bigint id PK
    string name
    string email UK
    string phone
    string password
    enum role "customer|staff|owner"
    boolean is_active
    timestamps created_at_updated_at
  }

  SERVICES {
    bigint id PK
    string name
    string name_km "nullable"
    text description
    text description_km "nullable"
    decimal price "10,2"
    int duration_minutes
    boolean is_active
    timestamps created_at_updated_at
  }

  APPOINTMENTS {
    bigint id PK
    bigint customer_id FK
    bigint service_id FK
    bigint handled_by FK "nullable"
    string service_name_snapshot
    string service_name_km_snapshot "nullable"
    decimal service_price_snapshot "10,2"
    int service_duration_snapshot
    date appointment_date
    time start_time
    time end_time
    enum status "pending|confirmed|checked_in|serving|completed|cancelled|rejected|no_show"
    int queue_number "nullable"
    timestamp checked_in_at "nullable"
    timestamp called_at "nullable"
    timestamp started_at "nullable"
    timestamp completed_at "nullable"
    timestamp cancelled_at "nullable"
    string cancellation_reason "nullable"
    string rejection_reason "nullable"
    text notes "nullable"
    timestamps created_at_updated_at
  }

  SALON_SETTINGS {
    bigint id PK
    string salon_name
    time open_time
    time close_time
    int slot_interval_minutes
    int max_concurrent_bookings
    int cancellation_cutoff_minutes
    timestamps created_at_updated_at
  }
```

### Table Explanations (Required Before Migrations)

#### 4.1 `users`
1. **Business requirement:** Stores Customers, Staff, and Owner accounts with role-based access control.
2. **Relationships:** `hasMany(Appointment::class, 'customer_id')`, `hasMany(Appointment::class, 'handled_by')`.
3. **Required columns:** `id`, `name`, `email`, `phone` (nullable for owner/staff if needed, recommended for customers), `password`, `role` (`customer`, `staff`, `owner`), `is_active` (allows owner to deactivate staff), `created_at`, `updated_at`.
4. **Indexes/Constraints:** Unique index on `email`; index on `role`, `is_active`.
5. **App usage:** Sanctum authentication, Policy role checks, Staff account management by Owner.

#### 4.2 `services`
1. **Business requirement:** Catalog of salon services with pricing and estimated duration.
2. **Relationships:** `hasMany(Appointment::class)`.
3. The table stores `id`, `name`, `name_km` (nullable), `description` (nullable), `description_km` (nullable), `price` (`decimal(10,2)`), `duration_minutes` (`unsignedSmallInteger`), `is_active` (`boolean`), `created_at` and `updated_at`.
4. **Indexes/Constraints:** Index on `is_active`.
5. **App usage:** Public browsing (active only), Owner service management, booking price/duration lookup.

#### 4.3 `appointments`
1. **Business requirement:** Core booking and daily queue lifecycle record. Storing queue fields (`queue_number`, `checked_in_at`, `called_at`, `started_at`, `completed_at`) directly on `appointments` avoids redundant tables and guarantees atomic status + queue consistency in one row lock.
2. **Relationships:** `belongsTo(User::class, 'customer_id')`, `belongsTo(Service::class)`, `belongsTo(User::class, 'handled_by')`.
3. The table stores `id`, `customer_id`, `service_id`, `handled_by` (nullable), `service_name_snapshot`, `service_name_km_snapshot` (nullable), `service_price_snapshot` (`decimal(10,2)`), `service_duration_snapshot` (`unsignedSmallInteger`), `appointment_date` (`date`), `start_time` (`time`), `end_time` (`time`), `status` (enum), `queue_number` (`unsignedInteger`, nullable), `checked_in_at`, `called_at`, `started_at`, `completed_at`, `cancelled_at`, `cancellation_reason`, `rejection_reason`, `notes`, `created_at` and `updated_at`.
4. **Indexes/Constraints:** Composite index `(appointment_date, status, start_time)` for availability & daily queue queries; index `(customer_id, appointment_date)` for customer history; unique `(appointment_date, queue_number)` (MySQL allows multiple `NULL`s so un-queued appointments don't collide).
5. **App usage:** Availability conflict checks, booking creation, status transitions, daily queue ordering, owner dashboard aggregation.

#### 4.4 `salon_settings`
1. **Business requirement:** Single-row configuration for the Phnom Penh salon's operating hours, slot granularity, concurrent capacity, and cancellation window.
2. **Relationships:** Standalone singleton configuration table.
3. **Required columns:** `id`, `salon_name`, `open_time` (`time`), `close_time` (`time`), `slot_interval_minutes` (`unsignedSmallInteger`), `max_concurrent_bookings` (`unsignedSmallInteger`), `cancellation_cutoff_minutes` (`unsignedSmallInteger`), `created_at`, `updated_at`.
4. **Indexes/Constraints:** Primary key `id` (seeded with 1 row).
5. **App usage:** Availability slot generation, booking validation, owner settings management.

---

## 5. Appointment & Queue Workflows

### 5.1 Appointment Status State Machine

```mermaid
stateDiagram-v2
  [*] --> pending : Customer books
  pending --> confirmed : Staff confirms
  pending --> rejected : Staff rejects
  pending --> cancelled : Customer/Staff cancels
  confirmed --> checked_in : Staff checks in customer
  confirmed --> cancelled : Customer/Staff cancels
  confirmed --> no_show : Staff marks no-show
  checked_in --> serving : Staff calls/starts service
  checked_in --> cancelled : Staff cancels (with reason)
  checked_in --> no_show : Staff marks no-show (if called & absent)
  serving --> completed : Staff completes service
```

- **Terminal states:** `completed`, `cancelled`, `rejected`, `no_show`. No transitions out of terminal states.
- **Customer cancellation rule:** Allowed only when status is `pending` or `confirmed` (and before `cancellation_cutoff_minutes` prior to `start_time` in `Asia/Phnom_Penh`).
- **Staff cancellation rule:** Allowed for `pending`, `confirmed`, or `checked_in` (if customer must leave after check-in).

### 5.2 Daily Queue Workflow & Deterministic Ordering
1. **Entering the Queue:** Only `confirmed` appointments for **today** (`Asia/Phnom_Penh`) can be checked in (`checked_in`).
2. **Queue Number Assignment:** On check-in inside a DB transaction (`lockForUpdate` on today's appointments), assign `queue_number = MAX(queue_number for today) + 1` and set `checked_in_at = now()`.
3. **Deterministic Queue Order:** Active queue (`status IN ('checked_in', 'serving')` for today) is ordered by:
   - `serving` first, then `checked_in`
   - `queue_number ASC` (tie-breaker: `checked_in_at ASC`, `id ASC`).
4. **Call Next (`POST /api/staff/queue/call-next`):**
   - Runs inside `DB::transaction()`.
   - Locks today's `checked_in` rows (`lockForUpdate()`).
   - Selects the first `checked_in` appointment by `queue_number ASC`.
   - Transitions it to `serving` (or marks `called_at` + `started_at` — see decision #4 below), sets `handled_by = auth()->id()`, and returns the updated record.
   - If two staff members click "Call Next" simultaneously, the row lock serializes the requests so the second staff member gets the *next* waiting customer (or a `409 Conflict` / empty queue message if none remain).
5. **Customer Queue Position:** Computed on the backend as `1 + COUNT(today's checked_in appointments with queue_number < customer's queue_number)`.

---

## 6. API Endpoint Specification

All responses use the standard envelope:
- Success: `{ "status": true, "message": "...", "data": ... }`
- Validation Error (`422`): `{ "status": false, "message": "Validation failed.", "errors": { ... } }`
- Auth/Permission Errors: `401 Unauthorized`, `403 Forbidden`, `404 Not Found`, `409 Conflict` (for slot conflicts or invalid state transitions).

### Authentication
| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| `POST` | `/api/register` | Public | Register customer account |
| `POST` | `/api/login` | Public | Authenticate & issue Sanctum token |
| `POST` | `/api/logout` | Auth | Revoke current token |
| `GET` | `/api/user` | Auth | Get authenticated user profile & role |

### Services
| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| `GET` | `/api/services` | Public | List active services (Owner can pass `?include_inactive=1`) |
| `GET` | `/api/services/{id}` | Public | View service details |
| `POST` | `/api/services` | Owner | Create service |
| `PUT` | `/api/services/{id}` | Owner | Update service |
| `PATCH` | `/api/services/{id}/status` | Owner | Activate / deactivate service |

Service responses include English `name` and `description` plus optional `name_km` (255 characters) and `description_km` (2,000 characters). Owners can set both translations when creating or editing a service. An update preserves omitted Khmer fields and clears a translation sent as `null`. The customer catalog searches both languages. Missing Khmer text falls back to English.

Availability, appointment and queue responses include `service_name_km` alongside `service_name`. Bookings save both names with the agreed price and duration. Telegram uses the customer's language for the catalog, appointment history and alerts.

### Customer Appointments & Availability
| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| `GET` | `/api/availability` | Public | Query available slots for `?service_id=&date=YYYY-MM-DD` |
| `GET` | `/api/appointments` | Customer | List own appointments (paginated, filterable by status/upcoming/past) |
| `POST` | `/api/appointments` | Customer | Create booking request (re-checks availability inside transaction) |
| `GET` | `/api/appointments/{id}` | Customer (owner of record) | View appointment details & queue position |
| `PATCH` | `/api/appointments/{id}/cancel` | Customer (owner of record) | Cancel eligible appointment |

### Staff Appointments & Queue
| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| `GET` | `/api/staff/appointments` | Staff, Owner | List salon appointments (filterable by date, status) |
| `PATCH` | `/api/staff/appointments/{id}/confirm` | Staff, Owner | Confirm `pending` appointment |
| `PATCH` | `/api/staff/appointments/{id}/reject` | Staff, Owner | Reject `pending` appointment |
| `PATCH` | `/api/staff/appointments/{id}/check-in` | Staff, Owner | Check in `confirmed` appointment for today & assign `queue_number` |
| `PATCH` | `/api/staff/appointments/{id}/cancel` | Staff, Owner | Cancel eligible appointment |
| `GET` | `/api/staff/queue` | Staff, Owner | Get today's ordered queue (`serving` + `checked_in`) |
| `POST` | `/api/staff/queue/call-next` | Staff, Owner | Atomically lock & start next `checked_in` customer |
| `PATCH` | `/api/staff/queue/{id}/start` | Staff, Owner | Explicitly start serving a specific `checked_in` customer |
| `PATCH` | `/api/staff/queue/{id}/complete` | Staff, Owner | Complete `serving` appointment |
| `PATCH` | `/api/staff/queue/{id}/no-show` | Staff, Owner | Mark `confirmed` or `checked_in` appointment as `no_show` |

### Owner Admin
| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| `GET` | `/api/admin/dashboard` | Owner | Daily aggregated stats (`?date=YYYY-MM-DD`, defaults to today) & queue summary |
| `GET` | `/api/admin/staff` | Owner | List staff accounts |
| `POST` | `/api/admin/staff` | Owner | Create staff account |
| `PATCH` | `/api/admin/staff/{id}/status` | Owner | Activate / deactivate staff account |
| `GET` | `/api/admin/settings` | Owner | View salon settings |
| `PUT` | `/api/admin/settings` | Owner | Update salon settings |

---

## 7. Initial UI Wireframes (Layout & Key Screens)

### 7.1 Customer Portal (Mobile-First)
- **Top Bar:** `QueueKH` logo | `Services` | `My Appointments` | `Login / Register` (or user menu).
- **Services Page (`/services`):** Responsive grid of service cards (Name, Duration badge, Price in USD/KHR, Description, "Book Now" button).
- **Book Appointment (`/book?service_id=...`):**
  1. Selected Service summary.
  2. Date picker (today onward, `Asia/Phnom_Penh`).
  3. Time slot grid fetched from `/api/availability` (disabled if full/past).
  4. Optional notes + "Request Appointment" button.
- **My Appointments & Tracking (`/appointments`):**
  - **Active/Current Card:** Status badge (`Pending`, `Confirmed`, `Checked-in`, `Serving`), Queue Position banner when `Checked-in` (e.g., `Queue #4 — 2 ahead of you`), Cancel button when eligible, manual Refresh button.
  - **History Table/List:** Past `Completed`, `Cancelled`, `Rejected`, `No-show` appointments.

### 7.2 Staff Console (Desktop / Tablet)
- **Sidebar / Nav:** `Daily Queue` | `Appointments` | `Logout`.
- **Daily Queue (`/staff/queue`):**
  - Top action bar: Today's date (`Asia/Phnom_Penh`), **"Call Next Customer"** primary button, Refresh button.
  - **Now Serving** section: Active `serving` cards with Customer Name, Service, Started At, and **"Complete"** button.
  - **Waiting Queue** table: `Queue #`, Customer Name & Phone, Service, Scheduled Time, Checked-in At, Actions (`Start`, `No-Show`, `Cancel`).
- **Appointments (`/staff/appointments`):**
  - Filter tabs: `Pending`, `Today`, `All`.
  - Action buttons per row: `Confirm` / `Reject` (for Pending), `Check In` / `No-Show` / `Cancel` (for Confirmed).

### 7.3 Owner Dashboard (`/admin`)
- **KPI Summary Cards (Today):** Total Appointments | Pending | Confirmed | Completed | Cancelled | No-Show.
- **Queue Activity Panel:** Currently Serving count, Waiting in Queue count, Average/Latest Queue #.
- **Management Pages:** `/admin/services` (CRUD + Active toggle), `/admin/staff` (Create + Active toggle), `/admin/settings` (Hours, capacity, slot interval, cutoff).

---

## 8. Business Decisions Requiring Owner Approval

Before we begin **Phase 2 (Foundation & Authentication)**, please confirm these 4 operational defaults:

1. **Salon Operating Hours & Slot Interval:** Default `09:00` – `20:00` (`Asia/Phnom_Penh`), `30`-minute booking intervals?
2. **Concurrent Booking Capacity (`max_concurrent_bookings`):** Should the salon allow `1` appointment per overlapping time window (single-chair) or `N` concurrent appointments (e.g., `2` or `3` chairs/staff)?
3. **Customer Cancellation Cutoff:** Can customers cancel up to `60` minutes before `start_time` (or any time while `pending`/`confirmed`)?
4. **`Call Next` Behavior:** When staff clicks **Call Next**, should it immediately transition the next `checked_in` customer to `serving` (setting both `called_at` and `started_at`), keeping the state machine strictly within the 8 statuses in `AGENTS.md`?
