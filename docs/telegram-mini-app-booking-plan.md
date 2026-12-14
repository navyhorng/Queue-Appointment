# QueueKH booking in Telegram and web browsers

**Implemented locally · 14 December 2026 · Branch `main` · Live Telegram acceptance pending**

**Customer requirement** — A new customer can request an appointment using Telegram alone. Later, they can add an email and password to the same QueueKH account and open the same appointment in a browser. Browser registration and sign-in continue to work independently of Telegram.

**Implementation** — The Mini App and browser share the Nuxt customer interface, Laravel API and booking records. Staff, owner and Filament operations remain in the browser. Telegram notifications are outside this feature.

**Guide** — [Configuration](#configuration-and-rollout) · [Data and API changes](#data-and-api-changes) · [Task plan](#implementation-tasks) · [Acceptance checks](#acceptance-checklist)

## Configuration and rollout

1. Deploy the Nuxt frontend and Laravel API on HTTPS staging. Set `NUXT_PUBLIC_API_BASE` to the reachable API URL ending in `/api`. Use a same-origin proxy or allow the frontend origin for API requests, including the Authorization header. Do not use localhost URLs on a phone.
2. From `backend/`, run `php artisan migrate` on the intended database. Keep a persistent, shared cache such as the existing database cache. The launch replay check and request limits depend on it.
3. Configure `TELEGRAM_BOT_TOKEN` for the test bot in the Laravel environment only. Leave it blank to disable Telegram authentication. Refresh cached Laravel configuration after changes and keep production debugging off. Never put the token in Nuxt, the repository, a URL or logs.
4. In [BotFather](https://core.telegram.org/bots/webapps#launching-mini-apps-from-the-menu-button), select the test bot and configure its menu button using `/setmenubutton`. Use **Book appointment** and the frontend [HTTPS URL](https://core.telegram.org/bots/api#webappinfo) ending in `/telegram`. Opening the URL directly in a browser offers ordinary booking. Launch from Telegram for signed customer access.
5. Test on iOS and Android before enabling the salon bot. Use separate staging and production databases. The app requires no webhook or notification service.

**Session rules** — Laravel accepts signed launch data for five minutes with up to 30 seconds of clock skew into the future. Each successful launch can be exchanged once. The Mini App keeps its one-hour Sanctum token in memory. Add browser credentials within ten minutes of sign-in. For a fresh session, close and reopen the Mini App. Existing customer login on the website remains available.

**Disable or roll back** — Remove the menu button and clear the Laravel bot setting, then refresh configuration. Protected API requests reject Mini App tokens while disabled. Revoke outstanding `telegram-mini-app` tokens before re-enabling if needed. Keep the customer data in place. The migration refuses rollback while Telegram links or missing browser credentials remain. Customers without browser credentials need restored Telegram access to set them up.

## Customer journeys

| Starting point | What the customer does | Expected result |
| --- | --- | --- |
| New Telegram customer | Open **Book appointment** from the bot, choose **Continue with Telegram**, select a service and time, review and submit. | Laravel creates one customer from verified Telegram data. No email, password or phone is required to book. The request starts as **Pending**. |
| Returning Telegram customer | Open the Mini App again and continue with Telegram. | The same customer sees their appointments, cancellation options and queue status. No new account or automatic booking. |
| Telegram customer wants browser access | In the Mini App, open **Profile → Add browser sign-in**, enter an unused email and confirm a new password. Sign in on the website. | The customer ID, appointments and queue position stay the same. Telegram access continues. |
| Existing web customer visiting Telegram | Before creating a customer, choose **I already have a QueueKH account** and confirm the existing QueueKH credentials in the app. | Laravel verifies both identities and links them with explicit consent. Existing bookings appear immediately. |
| Browser visitor | Browse services and available times, then sign in or register at the existing booking step. | The full browser experience works without Telegram installed or its script available. |

**Account conflicts** — If an email or Telegram identity already belongs to a different record, leave both records and their appointments intact. Explain the conflict and provide a way back to sign-in. Never merge histories or match people by name, username, phone or a typed email. Customers who create two accounts would need help resolving that outside this release.

## What the project already supports

| Area reviewed | Finding and impact |
| --- | --- |
| [Laravel routes](../backend/routes/api.php) and [booking service](../backend/app/Services/AppointmentService.php) | Laravel 13 and Sanctum already protect customer bookings. Creation locks salon settings, rechecks availability, snapshots service details and saves the authenticated customer ID. Both clients should use this transaction. |
| [Telegram migration](../backend/database/migrations/2026_12_14_151348_add_telegram_identity_to_users_table.php) and [authentication](../backend/app/Http/Controllers/Api/AuthController.php) | Browser registration requires email and password. Telegram's [user data](https://core.telegram.org/bots/webapps#webappuser) includes an ID and name, with no email or phone in the standard object. |
| [Nuxt booking page](../frontend/pages/booking/index.vue) and [booking state](../frontend/composables/useBooking.ts) | The four steps already cover service, date/time, details and review. Step 3 checks sign-in. The selected slot and last booking live in Nuxt state. Handle expiry, account changes and resuming the app explicitly. |
| [API client](../frontend/composables/useApi.ts), [Pinia store](../frontend/stores/auth.ts) and [route guard](../frontend/middleware/auth.ts) | The browser uses a bearer token from `queuekh_token`. The layout, booking page and middleware can each initialize authentication. Coordinate startup so Telegram cannot inherit a browser account or suffer an early login redirect. |
| [Customer tracking](../backend/app/Services/QueueService.php) and [frontend queue](../frontend/composables/useQueue.ts) | Both clients use the Phase 5 endpoint `GET /api/queue/my-status`. Queue ordering and staff actions stay unchanged. |

### Baseline checks before implementation

- The Nuxt 3 production build passed with `npm run build`. The frontend has no test script in `package.json`.
- Local PHPUnit passed 39 of 42 tests. Three Filament tests could not complete because local PHP lacks `intl`. The project's Docker backend passed **42 of 42 tests with 382 assertions** using in-memory SQLite.
- These checks cover the current working tree. They do not establish MySQL concurrency behavior, live Telegram integration or browser interaction quality.

## Data and API changes

### One customer identity

Use one migration on `users`. A single Telegram identity per customer keeps the existing `appointments.customer_id → users.id` relationship and all ownership checks intact.

| Column | Change | Use and constraints |
| --- | --- | --- |
| `telegram_user_id` | Add nullable, unique unsigned BIGINT. | Look up the verified numeric [Telegram user ID](https://core.telegram.org/bots/webapps#webappuser). The unique index prevents duplicate links during concurrent launches. Keep it private. |
| `email` | Allow NULL and keep the unique index. | Telegram customers can book before adding browser credentials. [MySQL permits multiple NULLs in a unique index](https://dev.mysql.com/doc/refman/8.4/en/create-index.html#unique-indexes). |
| `password` | Allow NULL until browser credentials are set. | Store only Laravel-hashed passwords. Reject password login when credentials are absent. |
| `name`, `phone`, `role`, `is_active` | Keep the current columns. | Initialize the display name from validated Telegram data. Keep phone optional. Laravel assigns the customer role and checks active status. Preserve existing profile details when linking. |

Require either a Telegram identity or a complete browser credential pair on every account write. Browser registration, staff and owner accounts still require email and password. Review Filament user editing and role changes so they cannot create a privileged Telegram login. No appointment, queue or service schema changes are proposed.

### Laravel endpoints

Requests use JSON with `Accept: application/json`. Responses use the existing `status`, `message`, `data` and `errors` envelope. Send the [raw Telegram launch string](https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app) as `init_data` in the request body. Login and linking return `data.user` and `data.token`. Later requests send the token as a bearer token. Credential setup returns the updated customer as `data`.

| Method and route | Access and input | Successful result |
| --- | --- | --- |
| `POST /api/auth/telegram` | Explicit **Continue with Telegram** action. Laravel verifies raw `init_data`. | `201` for a new customer or `200` for an existing one. Return the customer and a short-lived Sanctum token. |
| `POST /api/auth/telegram/link` | Verified `init_data` plus proof of the existing active customer's email and password. Reuse the browser credential check. | `200` with the linked customer and Mini App token. Never replace a different link. |
| `POST /api/user/web-credentials` | Recently authenticated Telegram customer without browser credentials. Send `email`, `password` (at least 8 characters) and `password_confirmation`. | `200` with the updated customer. Set both fields together once. Keep the current email verification policy. |

Use `401` for invalid or expired authentication, `403` for disabled or disallowed accounts, `409` for conflicting identities or repeated setup, `422` for input errors and `429` for rate limits. Expose only a self-service flag such as `has_web_credentials` on the customer's own profile. Allow nullable email in customer and appointment responses.

**Reuse existing routes** — `GET /api/services`, `GET /api/services/{service}`, `GET /api/availability`, `GET` and `POST /api/appointments`, `GET /api/appointments/{appointment}`, `PATCH /api/appointments/{appointment}/cancel`, `GET /api/queue/my-status`, `GET /api/user` and `POST /api/logout`. Keep `POST /api/register` and `POST /api/login` for browsers.

An unconfigured bot returns `503` on launch. Login and linking share a limit of ten attempts per minute per IP. Credential setup allows five attempts per minute per customer.

## Implementation tasks

Estimates assume one engineer, an available test bot and HTTPS staging. Complete tasks in order. Each row includes the checks needed before moving on.

| ID | Work and affected files | Completion check | Days |
| --- | --- | --- | ---: |
| T1 | Prepare an [HTTPS Mini App URL](https://core.telegram.org/bots/api#webappinfo) and a [BotFather menu button](https://core.telegram.org/bots/webapps#launching-mini-apps-from-the-menu-button) on the test bot. Set `NUXT_PUBLIC_API_BASE` to the staging API and add server-only bot settings in `backend/config/services.php`. | The test bot opens the existing staging catalog on a phone. The API is reachable over HTTPS. Browser pages work with Telegram disabled. | 0.5 |
| T2 | Add the migration, update `User.php`, `AuthController.php`, API resources, factories and Filament user/appointment screens. Keep existing registration validation. | Existing accounts still sign in. Multiple Telegram-only users can coexist. Staff and owner screens handle missing customer email. | 1 |
| T3 | Add the three routes in `backend/routes/api.php`, a controller, Form Requests and a Telegram verification service. Handle first use, repeat visits, linking and credential setup transactionally. Add PHPUnit coverage. | Only verified active customers get Mini App access. Concurrent setup cannot create duplicate users, replace credentials or transfer bookings. | 1–1.5 |
| T4 | Add `frontend/pages/telegram.vue` and a typed client-side Telegram composable. Point the test bot at `/telegram`. Coordinate `stores/auth.ts`, `composables/useApi.ts`, route middleware and `layouts/customer.vue`. | One sign-in attempt per action. No account mix-up, server-rendering error, login loop or Telegram dependency on ordinary browser pages. | 1 |
| T5 | Adapt `pages/booking/`, `pages/profile/index.vue`, customer navigation, `types/auth.ts`, `types/appointment.ts` and English/Khmer translations. Add the existing-account choice and optional browser setup. | The customer can finish booking with Telegram alone, see **Pending**, then sign in on the web and find that appointment. | 0.5–1 |
| T6 | Run the acceptance checks below, document configuration and rollback, then pilot with the test bot before enabling the salon bot. | Record results for both clients, MySQL and all three roles. Release only after owner acceptance. | 1–2 |

**Estimated total — 5–7 engineering days.** This adds scope to the 30-day MVP. Phase 6 already reserves days 27–30 for testing and deployment. If the remaining schedule cannot accommodate the work, keep the browser launch on schedule and release Telegram afterward. Do not shorten acceptance testing.

### Details that matter during implementation

- **Trust and privacy.** Follow [Telegram's server validation procedure](https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app). Check the signature, user and `auth_date`, limit retries and reject replayed sign-ins. Never authorize from `initDataUnsafe`, a client-supplied ID or role. Keep the bot secret in Laravel. Exclude raw launch data, credentials and tokens from logs and redirects.
- **Session separation.** Use [per-token expiration](https://laravel.com/php/docs/13.x/sanctum#token-expiration) for Mini App access. Keep that token in memory, separate from the browser cookie. Revoke it on logout. On expiry or lost state, offer a fresh launch. Clear private data, drafts and cached confirmations when identities change. Never resubmit a booking on resume.
- **Mobile behavior.** Use [Telegram's client interface](https://core.telegram.org/bots/webapps#initializing-mini-apps) only at the Mini App entry. Support Back within booking steps, safe areas, keyboard resizing and compact screens. Refresh availability on resume. For a missing Telegram context offer normal browser booking. For invalid Telegram authentication show a retry or reopen action.
- **Salon operations.** A customer may have no phone or email. Staff can identify the booking by customer name and appointment reference. Customers check status in QueueKH. Bot messages, webhooks, notifications, additional booking rules and automatic account merging are outside this proposal.

## Acceptance checklist

- [ ] A new Telegram customer books on a real device without browser credentials, reopens the app, adds browser credentials and sees the same appointment ID and history on the website.
- [x] A web customer links before booking. Existing history is preserved. Duplicate email, conflicting links, repeated launches and simultaneous setup attempts leave one valid identity per link.
- [ ] Invalid, expired or repeated Telegram data, disabled accounts, staff and owners cannot obtain Telegram customer access. Customers cannot view or cancel each other's records. Signing out or switching users clears prior data.
- [x] On real MySQL, a Telegram customer and a browser customer request the last available slot simultaneously. One receives `201`, the other `409`.
- [ ] Check refreshed availability, repeated taps and interrupted responses on real devices without silently submitting again.
- [ ] Both clients respect `Asia/Phnom_Penh`, inactive services, backend prices, cancellation cutoffs and staff confirmation. Staff check-in and service completion appear in the same queue and history. Dashboard totals count each appointment once.
- [ ] Check Telegram on iOS and Android, mobile Safari/Chrome and desktop browsers. Cover Khmer and English, loading, empty states, slow network, keyboard, Back, resume and sign-out. Run the Docker PHPUnit suite and Nuxt production build again.
- [ ] Rehearse disabling the Telegram entry and endpoints, revoking Mini App tokens and keeping browser service available. Preserve the nullable schema and customer records while Telegram-only accounts exist. Document how affected customers regain access before any schema rollback.

## Verification and remaining work

- The final Docker run passed **54 tests and 494 assertions**. The Nuxt production build, Vue type check with temporary TypeScript tooling and Laravel Pint checks passed. The local QueueKH database has the migration applied.
- [Laravel feature coverage](../backend/tests/Feature/TelegramAuthTest.php) includes signed launches, repeated sign-in, booking, browser setup, linking, account conflicts, role and account restrictions, expiry, replay and validation. Run `php artisan test` in the backend container with PHP `intl`.
- Local MySQL checks used a separate test database. A simultaneous last-slot booking yielded one `201` and one `409`. Concurrent launches returned a single customer and concurrent browser setup accepted one change.
- Chrome used a simulated Telegram interface and signed test data with the real Nuxt and Laravel applications. Checks passed for mobile booking, Back and resume, switching to Khmer, adding browser credentials, matching appointment references, linking after an invalid password, separate sessions on reload and standalone desktop booking. Actual Telegram clients, HTTPS staging, the salon bot and production rollback still need acceptance checks.
