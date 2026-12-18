# QueueKH booking in Telegram and web browsers

**Mini App and private bot implemented locally · 17 December 2026 · Branch `main` · Live Telegram acceptance pending**

**Customer requirement** — A new customer can request an appointment using Telegram alone. Later, they can add an email and password to the same QueueKH account and open the same appointment in a browser. Browser registration and sign-in continue to work independently of Telegram.

**Implementation** — The Mini App and browser share the Nuxt customer interface, Laravel API and booking records. Staff, owner and Filament operations remain in the browser. Linked customers can receive [automatic Telegram notifications](#automatic-telegram-notifications).

**Guide** — [Configuration](#configuration-and-rollout) · [Private bot setup](#private-bot-setup) · [Staff group alerts](#staff-group-alerts) · [Data and API changes](#data-and-api-changes) · [Task plan](#implementation-tasks) · [Acceptance checks](#acceptance-checklist)

## Configuration and rollout

1. Deploy the Nuxt frontend and Laravel API on HTTPS staging. Set `NUXT_PUBLIC_API_BASE` to the reachable API URL ending in `/api`. Use a same-origin proxy or allow the frontend origin for API requests, including the Authorization header. Do not use localhost URLs on a phone.
2. From `backend/`, run `php artisan migrate` on the intended database. Keep a persistent, shared cache such as the existing database cache. The launch replay check and request limits depend on it.
3. Configure `TELEGRAM_BOT_TOKEN` for the test bot in the Laravel environment only. Leave it blank to disable Telegram authentication. Refresh cached Laravel configuration after changes and keep production debugging off. Keep the token out of Nuxt, the repository, logs and public URLs. Redact outgoing Telegram API request paths in monitoring tools.
4. In [BotFather](https://core.telegram.org/bots/webapps#launching-mini-apps-from-the-menu-button), select the test bot and configure its menu button using `/setmenubutton`. Use **Book appointment** and the frontend [HTTPS URL](https://core.telegram.org/bots/api#webappinfo) ending in `/telegram`. Opening the URL directly in a browser offers ordinary booking. Launch from Telegram for signed customer access.
5. Test on iOS and Android before enabling the salon bot. Use separate staging and production databases and bots. The Mini App works independently of the optional chat webhook.

## Private bot setup

The salon bot answers customer requests in one-to-one chats. No database migration or extra worker is needed for chat. Keep the existing shared Laravel cache enabled across all instances.

### Test with two public addresses

Keep test credentials and temporary tunnel URLs in the ignored environment files. Only the API address belongs in Nuxt.

| File | Setting | Value |
| --- | --- | --- |
| `backend/.env` | `APP_URL` | Public HTTPS Laravel origin, without `/api` |
| `backend/.env` | `TELEGRAM_MINI_APP_URL` | Public HTTPS Nuxt origin followed by `/telegram` |
| `backend/.env` | `APP_DEBUG` | `false` for a public API |
| `.env` in the project root | `NUXT_PUBLIC_API_BASE` | Public HTTPS Laravel origin followed by `/api` |
| `.env` in the project root | `QUEUEKH_FRONTEND_MODE` | `preview` builds and serves Nuxt on port 3000. The default `dev` uses hot reload. |
| `frontend/.env` | `NUXT_PUBLIC_API_BASE` | Same API address for a standalone Nuxt process |

1. Route the frontend hostname to port 3000 and the API hostname to port 8000. All replicas of the same Cloudflare tunnel must serve the same application for that hostname. Routing one connector to a different site can make the Mini App fail intermittently.
2. Run `docker compose up -d --no-deps --force-recreate frontend` from the project root after changing the API address or preview code. Restart the worker with `docker compose restart telegram-worker`. Wait for Nuxt to finish the build.
3. Visit the public frontend URL ending in `/telegram` on your phone. It should show QueueKH's browser fallback when opened outside Telegram. Check the API URL ending in `/api/services` for a JSON response. Resolve redirects to another site or 404 errors before using real customer accounts.
4. Follow the registration steps below. In [@BotFather](https://t.me/BotFather), send `/setmenubutton`, select the same bot as the backend, enter the frontend URL ending in `/telegram` and use **Book appointment** as the label. The menu button opens Nuxt. The webhook goes to Laravel.
5. Open the bot in a private chat and tap **Start**. Try `/services`, `/language` and `/book`. Use **Continue with Telegram** for a new test customer or link an existing customer first. After booking, run `/appointments`, then follow the [notification test](#automatic-telegram-notifications).

When a [Cloudflare Quick Tunnel](https://developers.cloudflare.com/cloudflare-one/networks/connectors/cloudflare-tunnel/do-more-with-tunnels/trycloudflare/) URL changes, update the affected settings, rebuild the Nuxt preview and repeat `php artisan telegram:setup` from the backend. Update BotFather if the frontend address changed.

| Command | What the customer sees |
| --- | --- |
| `/start` | A menu with tap targets for all six other actions. Opening it leaves customer accounts unchanged. |
| `/services` | Active services, prices and durations, five per page. |
| `/book` | A button that launches the signed Mini App booking flow. Staff still confirm requests. |
| `/appointments` | The linked customer's upcoming bookings in Phnom Penh time, five per page. **Manage appointments** opens the Mini App for details, history and eligible cancellations. |
| `/queue` | Today's status and a refresh button. Waiting customers can see their position, people ahead, current serving number and estimated wait when available. |
| `/language` | Khmer and English buttons. Bot replies, Mini App links and alerts default to Khmer (`km`) regardless of the phone's language. An explicit choice is saved for 90 days per chat. |
| `/help` | Command list and guidance on using the Mini App. Unknown text also opens help. |

### Register the test bot

1. Set Laravel's `APP_URL` to the public HTTPS backend root, without `/api`. Set `TELEGRAM_MINI_APP_URL` to the HTTPS frontend URL ending in `/telegram`, without a query string or fragment. Use the same `TELEGRAM_BOT_TOKEN` as the Mini App.
2. Set `TELEGRAM_WEBHOOK_SECRET` to a separate random secret, for example the output of `openssl rand -hex 32`. Keep it in the backend environment. Ensure the reverse proxy passes the `X-Telegram-Bot-Api-Secret-Token` header. Exclude the header and raw update bodies from logs.
3. Refresh any cached configuration. In `backend/`, run `php artisan telegram:setup --check` to validate local settings offline. This checks URL formats and required settings. Connectivity and credentials require the following live test.
4. Confirm the target bot belongs to this deployment. Run `php artisan telegram:setup` once to register the default English and Khmer [private command lists](https://core.telegram.org/bots/api#setmycommands) and [webhook](https://core.telegram.org/bots/api#setwebhook). This replaces the bot's previous webhook and those command lists. It requests only messages and callback queries and leaves the existing Mini App menu button in place. Run it again after changing the webhook address, secret or command descriptions.
5. In a private chat, try `/start`, change language and check the catalog. Open an unlinked account's appointment button and verify the link option. Book, check the pending status, then confirm and check in through the staff browser. Tap **Refresh** to check queue changes. Use a second customer to verify privacy. Verify cancellation in the Mini App and check that the booking leaves the upcoming list. Repeat on Android and iOS.

### Switching to a new bot

Each bot has its own webhook, command lists and [menu button](https://core.telegram.org/bots/features#menu-button). Update `TELEGRAM_BOT_TOKEN` in `backend/.env` and generate a fresh `TELEGRAM_WEBHOOK_SECRET` so updates from the previous bot cannot trigger replies through the new one. Repeat the registration steps above, including `php artisan telegram:setup` from `backend/`. The `--check` option only validates local settings. Restart the notification worker from the project root with `docker compose restart telegram-worker`.

Verify the new bot's menu button opens the frontend URL ending in `/telegram`. When the button launches the Mini App, type `/` in the private chat to see commands or send `/start` for the interactive buttons. Check [getWebhookInfo](https://core.telegram.org/bots/api#getwebhookinfo) for the expected URL, pending updates and delivery errors.

### Webhook behavior

Telegram sends a JSON [Update](https://core.telegram.org/bots/api#update) to `POST /api/telegram/webhook`. Laravel verifies the secret and matches the private chat ID with the sender. Only the sender's linked active customer can read personal results. The bot never collects passwords or issues Sanctum tokens. Signing out of the Mini App ends that session and preserves the Telegram account link, so private chat commands remain available.

Responses follow QueueKH's JSON envelope. Success returns `200` with `status: true` and `data: null`. Groups, unsupported updates, blocked chats, repeated deliveries and excess requests above 30 per sender per minute are acknowledged without another message. A missing or incorrect header returns `403`, malformed JSON updates return `422` and missing configuration or a retryable delivery failure returns `503`. A cache lock prevents simultaneous handling of one update. Successfully handled IDs are cached for one day. Delivery can still repeat if Telegram receives a reply but the HTTP response is lost.

**Disable chat only.** Use Telegram's [deleteWebhook](https://core.telegram.org/bots/api#deletewebhook) and remove the registered private commands with [deleteMyCommands](https://core.telegram.org/bots/api#deletemycommands) for the default language and `km`. Clear `TELEGRAM_WEBHOOK_SECRET` and refresh Laravel configuration. Keep the bot token and menu button for Mini App sign-in.

## Automatic Telegram notifications

The [appointment](../backend/app/Services/AppointmentService.php) and [queue](../backend/app/Services/QueueService.php) services dispatch an [event](../backend/app/Events/AppointmentStatusChanged.php) after the database commits. An [encrypted queued listener](../backend/app/Listeners/SendTelegramAppointmentNotification.php) sends private messages through the same Telegram bot. No additional endpoint, migration or WebSocket server is required.

| Action | Customer message |
| --- | --- |
| Staff or owner confirms or rejects a request | Confirmation or rejection, appointment reference, booked service and Phnom Penh schedule |
| Staff, owner or customer cancels | Cancellation and appointment details |
| Staff or owner checks in the customer | Check-in confirmation and queue number |
| Staff or owner uses **Call next** or starts service for an uncalled customer | Turn alert with the queue number and directions to reception |

Only an active customer linked at the time of the change can receive the message. Customers should [start a private chat](https://core.telegram.org/bots#how-do-bots-work) with the salon bot or allow [Mini App write access](https://core.telegram.org/bots/webapps#webappuser). The Mini App may be closed. The worker uses Khmer by default and respects the customer's saved `/language` choice. Signing out of the Mini App preserves the link. The messages omit notes, cancellation reasons and contact information.

### Start and monitor delivery

1. Use the same `TELEGRAM_BOT_TOKEN`, `APP_KEY`, shared cache and database in Laravel and its worker. Set `QUEUE_CONNECTION=database`. Notifications default to enabled when the token is present. The chat webhook is separate from outgoing delivery.
2. For Docker, start the stack normally or add the worker to an existing stack with `docker compose up -d --no-deps telegram-worker`. Outside Docker, supervise `php artisan queue:work --queue=telegram --sleep=1 --timeout=15` from `backend/`. Restart workers after deploying code or changing cached settings.
3. Check queue depth with `php artisan queue:monitor database:telegram` and inspect failures with `php artisan queue:failed`. The worker tries a job up to three times, using 5- and 20-second delays for temporary errors and Telegram's [retry delay](https://core.telegram.org/bots/api#responseparameters) for rate limits. Blocked or unknown chats are skipped. Queue insertion failures are logged and leave the committed appointment intact.
4. To disable private customer notifications, set `TELEGRAM_NOTIFICATIONS_ENABLED=false`, refresh cached configuration and restart the worker. Jobs processed while disabled are discarded. Commands, sign-in and the separate staff setting remain available.

The worker rechecks ownership, Telegram identity, role and status before sending. It drops superseded statuses, past appointment dates and turn alerts older than five minutes. A shared cache lock and a one-day delivery marker suppress duplicate jobs. A network failure after Telegram accepts a message can still cause a repeat. Do not repeat staff actions to resend an alert.

**Live acceptance.** Use a staging bot and consenting test accounts. Close the Mini App, confirm a booking, check in and call the customer. Verify delivery in the selected language and check that a second customer receives nothing. Use separate appointments for rejection and cancellation. Test blocked bot behavior and worker restart before enabling the salon deployment.

## Staff group alerts

The [staff listener](../backend/app/Listeners/SendTelegramStaffNotification.php) uses the existing bot and `telegram` worker. It serves one private staff group and starts disabled. The owner controls membership in Telegram. Remove departing staff from the group when disabling their QueueKH accounts. A private group check cannot establish each member's QueueKH role.

| Customer action | Group alert |
| --- | --- |
| A browser or Mini App booking is saved as pending | New appointment request |
| A customer cancels their own pending or confirmed appointment | Appointment cancelled by customer |

Alerts include the booking reference, booked service, Phnom Penh time, duration and agreed price. They omit names, contact details, notes and cancellation reasons. **View appointments** opens the protected Nuxt `/staff/appointments` page on the frontend configured by `TELEGRAM_MINI_APP_URL`. Staff and owners confirm or reject requests there. Staff actions never trigger these group alerts.

### Configure and test the destination

1. Add the existing salon bot to a private group where it can send messages. Keep [Telegram privacy mode](https://core.telegram.org/bots/faq#what-messages-will-my-bot-get) enabled. Use a standalone group without public usernames or a linked channel.
2. If the numeric chat ID is unknown, run `docker compose exec backend php artisan telegram:staff-group discover`. Paste the generated command into that group. Within ten minutes run `docker compose exec backend php artisan telegram:staff-group show`. Check the title and ID. The authenticated webhook records only the first matching candidate for this temporary code. Discovery requires the backend and command to share the cache. It sends no reply and cannot change the configured destination.
3. In `backend/.env` set `TELEGRAM_STAFF_GROUP_CHAT_ID` to the verified negative number and leave `TELEGRAM_STAFF_NOTIFICATIONS_ENABLED=false`. Refresh any cached Laravel configuration. Keep real group IDs and bot credentials out of version control.
4. Run `docker compose exec backend php artisan telegram:staff-group check` to verify the configured destination and see whether alerts are enabled. This reads [Telegram chat information](https://core.telegram.org/bots/api#getchat) without posting.
5. With the owner's permission, run `docker compose exec backend php artisan telegram:staff-group test` once. This sends a protected test message without customer data even when automatic staff alerts are off. It leaves the configuration unchanged.

### Enable or pause automatic alerts

After verifying the test in the intended group, set `TELEGRAM_STAFF_NOTIFICATIONS_ENABLED=true` only when the owner wants live alerts. Use `false` to pause them. Refresh cached Laravel configuration if applicable, run `docker compose restart telegram-worker` and repeat the read-only `check`. If Telegram changes the group ID, verify the replacement and update the setting manually.

Laravel queues encrypted jobs after commit. The worker checks the configured destination, current appointment status and group privacy again before sending. It skips stale bookings and jobs for a previous destination. Duplicate jobs share a one-day delivery marker. A lost response after Telegram accepts a message can still cause a repeat. Check failed jobs if the bot loses access or the group becomes public. A delivery failure leaves the booking intact.

## Mini App sessions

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
- **Salon operations.** A customer may have no phone or email. Staff can identify the booking by customer name and appointment reference. Customers can request status in private chat and receive appointment and queue updates. Booking and cancellation remain in the Mini App. Automatic account merging remains outside this release.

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

### Staff group checks on 18 December 2026

- The Docker suite passed 145 tests with 1,041 assertions. The [group setup tests](../backend/tests/Feature/TelegramStaffGroupTest.php) and [staff alert tests](../backend/tests/Feature/TelegramStaffNotificationTest.php) use simulated Telegram responses. They cover private group selection, message privacy, customer actions, transaction rollback, duplicate jobs, changed destinations and retries.
- Telegram accepted one customer-free test message for the verified private group. The public staff link redirected a signed-out request to login. Automatic group delivery remained off. Actual booking and cancellation alerts were tested only with simulated Telegram responses.

### Automatic notification checks on 17 December 2026

- The complete Docker suite passed **104 tests with 826 assertions**. The 22 [notification tests](../backend/tests/Feature/TelegramNotificationTest.php) run the Laravel database queue against isolated SQLite with simulated Telegram API responses. They cover the five notification types, commit and rollback, recipient checks, stale and duplicate jobs, language, throttling and failures. Delivery to a real Telegram device remains unverified.

### Private bot checks on 17 December 2026

- The complete Docker PHPUnit suite passed **82 tests with 704 assertions**, including 28 [chat](../backend/tests/Feature/TelegramBotTest.php) and [registration](../backend/tests/Feature/SetupTelegramBotTest.php) cases. Laravel Pint and the Nuxt production build passed.
- In a 390 × 844 Chrome viewport, the production build opened appointments, the Khmer queue page and booking after sign-in. An invalid destination fell back to booking. Cancellation required confirmation. These checks used a simulated Telegram client and API responses. They verified that requests carried the Mini App token and left the browser token cookie unset.
- The local settings check passed with temporary HTTPS test values. Live bot registration, HTTPS reachability and real Telegram phone testing remain pending.

### Original Mini App checks on 14 December 2026

- The initial Docker run passed **54 tests and 494 assertions**. The Nuxt production build, Vue type check with temporary TypeScript tooling and Laravel Pint checks passed. The local QueueKH database has the migration applied.
- [Laravel feature coverage](../backend/tests/Feature/TelegramAuthTest.php) includes signed launches, repeated sign-in, booking, browser setup, linking, account conflicts, role and account restrictions, expiry, replay and validation. Run `php artisan test` in the backend container with PHP `intl`.
- Local MySQL checks used a separate test database. A simultaneous last-slot booking yielded one `201` and one `409`. Concurrent launches returned a single customer and concurrent browser setup accepted one change.
- Chrome used a simulated Telegram interface and signed test data with the real Nuxt and Laravel applications. Checks passed for mobile booking, Back and resume, switching to Khmer, adding browser credentials, matching appointment references, linking after an invalid password, separate sessions on reload and standalone desktop booking. Actual Telegram clients, HTTPS staging, the salon bot and production rollback still need acceptance checks.
