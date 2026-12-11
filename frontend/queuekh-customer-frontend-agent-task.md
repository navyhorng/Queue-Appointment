# QueueKH Customer Frontend UI --- Agent Task

## 1. Role

Act as a senior frontend engineer and product UI/UX designer. Implement
a polished, production-minded customer-facing interface for **QueueKH**,
an appointment and queue management application for a single salon in
Cambodia.

Your task is to design and implement the customer experience in the
existing Nuxt project. Prioritize usability, responsive behavior,
accessibility, maintainable components, and clear customer journeys.

Do not build an admin dashboard as part of this task.

## 2. Product context

QueueKH allows customers to:

-   Discover salon services and view prices and durations.
-   Book an appointment by selecting a service, date, and available
    time.
-   View booking details and appointment status.
-   Cancel an eligible appointment according to salon policy.
-   Check in and receive a queue number.
-   Track queue progress, current serving number, people ahead, and
    estimated waiting time.
-   View appointment history and manage their profile.

The app is intended for Cambodian customers. Support **Khmer and
English** in the UI from the beginning, with a clear language switcher.
Do not hardcode user-facing strings throughout components; centralize
them for localization.

## 3. Design direction

Create a **modern, minimal, friendly, mobile-first salon booking
experience**.

### Visual principles

-   Clean, calm, welcoming, and professional.
-   Prioritize the booking action and appointment information.
-   Use clear visual hierarchy and readable typography.
-   Avoid admin-dashboard styling, excessive gradients, decorative
    animations, and dense card grids.
-   Use generous spacing and large touch targets.
-   Use consistent status colors and accessible contrast.
-   Use real service imagery only where it adds value; provide graceful
    placeholders when images are unavailable.

### Suggested design tokens

Use these as starting points and adjust only when needed for
consistency:

  Token        Value
  ------------ -----------
  Primary      `#292524`
  Accent       `#D97757`
  Background   `#FAF8F5`
  Success      `#16A34A`
  Warning      `#D97706`
  Info         `#2563EB`
  Serving      `#7C3AED`
  Muted        `#64748B`
  Danger       `#DC2626`

-   Use Tailwind CSS for styling. Do not introduce custom CSS unless a
    genuine limitation requires it.
-   Use a consistent spacing scale based on 4px/8px increments.
-   Use approximately 12--16px card radii.
-   Use an existing project font if it supports Khmer well. Otherwise
    select a suitable Khmer-compatible font with a sensible Latin
    fallback.
-   Support light and dark mode only if the existing project already has
    a theme system or it can be added without distracting from the MVP.

## 4. Customer navigation and routes

Implement or adapt the following route structure to match the existing
project conventions:

``` text
pages/
├── index.vue
├── services/
│   ├── index.vue
│   └── [slug].vue
├── booking/
│   ├── index.vue
│   └── confirmation.vue
├── appointments/
│   ├── index.vue
│   └── [id].vue
├── queue/
│   └── index.vue
├── profile/
│   └── index.vue
└── auth/
    ├── login.vue
    └── register.vue
```

Main customer destinations:

1.  Home
2.  Services
3.  Booking
4.  My Queue
5.  Profile

On mobile, use a fixed bottom navigation with safe-area spacing. On
desktop, use a compact top navigation or a restrained sidebar. Do not
show both navigation patterns at the same breakpoint.

Ensure navigation does not cover page content and that the active
destination is visually clear.

## 5. Required screens

### 5.1 Customer home page

Purpose: help customers understand what the salon offers and start
booking quickly.

Include:

-   Friendly welcome message.
-   Salon name and location.
-   Prominent **Book an Appointment** call-to-action.
-   Featured or popular services.
-   Upcoming appointment summary when one exists.
-   A clear link to appointment history.
-   Useful empty state for customers with no upcoming appointment.

Keep the first screen focused. Do not overload it with statistics or
admin-style widgets.

### 5.2 Services list and service detail

Each service card should show:

-   Service image or placeholder.
-   Service name.
-   Short description.
-   Price.
-   Estimated duration.
-   Clear action to view or select the service.

Service detail should show the full description, price, duration, and a
booking action.

Handle loading, empty, unavailable, and API error states.

### 5.3 Booking flow

Create a simple, guided booking experience with these steps:

1.  Select service.
2.  Select date and available time.
3.  Enter or confirm customer details and optional note.
4.  Review booking details and submit.

Requirements:

-   Show clear step progress.
-   Allow customers to go back without losing valid selections.
-   Display dates and times in the salon timezone: `Asia/Phnom_Penh`.
-   Only display time slots returned as available by the backend.
-   Clearly distinguish unavailable slots.
-   Prevent duplicate submissions while a booking request is in
    progress.
-   Show validation errors beside the relevant fields.
-   Show a useful confirmation page with booking reference, service,
    date, time, and current status.
-   Do not invent availability or assume a booking is confirmed before
    the backend responds.

If the API is not yet available, use typed mock data behind a clearly
separated mock repository/service layer. Do not scatter hardcoded mock
values throughout page components.

### 5.4 My appointments

Provide **Upcoming** and **History** tabs or filters.

Appointment cards should show:

-   Service name.
-   Booking reference.
-   Appointment date and time.
-   Status.
-   Price.
-   Action to view details.
-   Cancel action only when cancellation is allowed by backend policy.

Appointment detail should show relevant booking information and status
history when available.

Use clear empty states, loading states, and recoverable error states.

### 5.5 Queue tracking

This is a key QueueKH feature. Design it to be understandable at a
glance.

Show, when data is available:

-   Customer's queue number.
-   Queue date.
-   Queue status.
-   Currently serving number.
-   Number of people ahead.
-   Estimated waiting time.
-   Last updated time.
-   A clear explanation of what the customer should do next.

Queue statuses:

-   `waiting`
-   `called`
-   `serving`
-   `completed`
-   `skipped`

Use status-specific labels and colors. Do not show misleading progress
or estimated waiting times when the backend has not provided enough
information to calculate them. Clearly label estimates as estimates.

Include appropriate states for:

-   No active queue entry.
-   Waiting.
-   Customer has been called.
-   Currently being served.
-   Completed.
-   Skipped or missed turn.
-   Queue data temporarily unavailable.

If real-time updates are not implemented in the backend, use a
reasonable refresh strategy supported by the project. Do not pretend
updates are live.

### 5.6 Profile

Provide a simple customer profile screen for:

-   Name.
-   Email.
-   Phone number.
-   Preferred language.
-   Sign-out action.

Only implement profile editing if supported by the existing backend/API.

## 6. Appointment status presentation

Support these appointment statuses:

  Backend status   Customer-facing label
  ---------------- -----------------------
  `pending`        Pending confirmation
  `confirmed`      Confirmed
  `rejected`       Rejected
  `checked_in`     Checked in
  `serving`        In service
  `completed`      Completed
  `cancelled`      Cancelled
  `no_show`        Missed appointment

Use consistent semantic colors:

-   Pending: warning.
-   Confirmed: blue/info.
-   Checked in: teal or blue.
-   Serving: purple.
-   Completed: green.
-   Cancelled: muted gray.
-   Rejected and no-show: red/danger.

Do not rely on color alone; always include readable status text and,
where helpful, an icon.

## 7. Suggested component architecture

Follow the existing project structure if it differs. Avoid unnecessary
abstraction, but keep repeated UI reusable.

``` text
components/
├── customer/
│   ├── CustomerHeader.vue
│   ├── CustomerNavigation.vue
│   ├── CustomerBottomNavigation.vue
│   └── CustomerFooter.vue
├── services/
│   ├── ServiceCard.vue
│   ├── ServiceList.vue
│   └── ServiceDetail.vue
├── booking/
│   ├── BookingStepper.vue
│   ├── BookingDatePicker.vue
│   ├── BookingTimeSlots.vue
│   ├── BookingSummary.vue
│   └── BookingConfirmation.vue
├── appointments/
│   ├── AppointmentCard.vue
│   ├── AppointmentStatus.vue
│   └── AppointmentDetail.vue
└── queue/
    ├── QueueTicket.vue
    ├── QueueProgress.vue
    ├── QueueStatus.vue
    └── QueueWaitingInfo.vue
```

Suggested supporting structure, adapted to existing conventions:

``` text
composables/
├── useServices.ts
├── useAppointments.ts
├── useBooking.ts
└── useQueue.ts

types/
├── service.ts
├── appointment.ts
└── queue.ts

locales/
├── en.json
└── km.json
```

Use TypeScript types for API data and component props. Avoid `any`
unless there is a documented reason.

## 8. Technology and implementation constraints

-   Use the project's existing Nuxt version and conventions.
-   Use Vue 3 Composition API and TypeScript.
-   Use Tailwind CSS; do not write unnecessary custom CSS.
-   Reuse the project's existing UI library and icon library if
    installed.
-   If Nuxt UI is already installed, use it consistently where
    appropriate. Do not add a second competing component library.
-   Use Lucide icons if the project already supports them.
-   Use the existing API client, authentication, and state-management
    patterns.
-   Prefer Nuxt composables and server/API utilities already present in
    the codebase.
-   Do not add Pinia or another dependency unless shared state genuinely
    requires it and the project does not already have a suitable
    solution.
-   Do not change backend contracts or invent endpoints.
-   Do not modify unrelated admin/staff interfaces.
-   Do not put secrets or private API credentials in client-side code.
-   Keep accessibility in mind: semantic elements, labels, keyboard
    support, focus states, and appropriate contrast.

## 9. Responsive behavior

Test at minimum:

-   Mobile: 360px and 390px wide.
-   Tablet: 768px wide.
-   Desktop: 1280px and above.

Requirements:

-   Mobile is the primary design target.
-   Avoid horizontal overflow.
-   Use touch-friendly controls.
-   Keep booking actions easy to reach.
-   Ensure fixed navigation respects mobile safe areas.
-   On desktop, use available space without stretching content
    excessively.
-   Verify Khmer text wrapping and line height.

## 10. UX states and quality requirements

Every data-driven screen must account for:

-   Initial loading.
-   Empty result.
-   Successful result.
-   API error.
-   Validation error.
-   Disabled/unavailable action.
-   Pending submission.

Use skeletons or restrained loading indicators where appropriate. Avoid
blank screens and generic browser alerts.

Confirm destructive actions such as cancellation with a clear
confirmation dialog. Display actionable error messages without exposing
stack traces or internal server details.

## 11. Scope and exclusions

### In scope

-   Customer-facing responsive layout.
-   Customer navigation.
-   Home page.
-   Service browsing and detail.
-   Appointment booking UI.
-   Appointment list and detail.
-   Queue tracking UI.
-   Customer profile UI.
-   Khmer/English localization foundation.
-   Reusable components and typed data models.
-   Integration with existing backend endpoints where available.

### Out of scope for this task

-   Owner/admin dashboard.
-   Staff dashboard.
-   Backend migrations or API implementation.
-   Payment gateway.
-   Multi-branch or multi-salon support.
-   Loyalty points, promotions, or inventory.
-   Fake real-time queue behavior.
-   Unrequested redesign of unrelated application areas.

## 12. Implementation sequence

Work in small, reviewable stages:

### Stage 1 --- Inspect the project

Before coding:

1.  Inspect the repository structure and current Nuxt version.
2.  Inspect Tailwind configuration and existing design tokens.
3.  Identify installed UI and icon libraries.
4.  Inspect current layouts, routing, authentication, API client, and
    localization setup.
5.  Identify existing customer endpoints and response types.
6.  Report the implementation plan and any API gaps.

Do not replace existing project conventions without a clear reason.

### Stage 2 --- Foundation

1.  Establish the customer layout.
2.  Implement responsive navigation.
3.  Establish typography, colors, spacing, and shared UI patterns.
4.  Add localization structure for Khmer and English.
5.  Create shared status badges and common loading/empty/error states.

### Stage 3 --- Customer discovery

1.  Implement home page.
2.  Implement service list.
3.  Implement service detail.
4.  Connect to existing API or isolated mock data if endpoints are
    unavailable.

### Stage 4 --- Booking

1.  Implement booking stepper.
2.  Implement service selection.
3.  Implement date and time selection.
4.  Implement customer details and review.
5.  Implement submission and confirmation.
6.  Handle validation, API errors, and duplicate submission prevention.

### Stage 5 --- Appointment and queue

1.  Implement upcoming appointments and history.
2.  Implement appointment detail and cancellation rules.
3.  Implement queue ticket and queue status.
4.  Implement refresh behavior supported by the backend.

### Stage 6 --- Verification

1.  Run linting and type checking using the project's available scripts.
2.  Run the production build.
3.  Test all required responsive widths.
4.  Test Khmer and English rendering.
5.  Test loading, empty, error, and success states.
6.  Verify navigation and booking interactions.
7.  Report what was actually tested and the results.

## 13. Acceptance criteria

The task is complete only when:

-   [ ] Customer layout is responsive and consistent.
-   [ ] Mobile bottom navigation works and does not cover content.
-   [ ] Desktop navigation is appropriate and usable.
-   [ ] Home page clearly exposes the booking action.
-   [ ] Services display name, description, price, and duration.
-   [ ] Booking flow preserves selections when navigating between steps.
-   [ ] Only backend-provided available time slots are selectable.
-   [ ] Booking submission handles loading, validation, success, and
    failure.
-   [ ] Appointment list supports upcoming and historical bookings.
-   [ ] Cancellation is only offered when allowed by backend policy.
-   [ ] Queue screen clearly communicates the current customer state.
-   [ ] No fake queue position, availability, or waiting-time claims are
    shown.
-   [ ] Khmer and English UI strings are centralized.
-   [ ] No horizontal overflow at required viewport widths.
-   [ ] Type checking and production build pass, or failures are
    documented.
-   [ ] No unrelated admin/staff functionality is broken.

## 14. Agent working rules

-   First inspect; then plan; then implement.
-   Do not assume an endpoint, response field, or business rule exists.
    Verify it in the codebase or document it as an API gap.
-   Do not silently change backend contracts.
-   Do not claim a feature is complete without testing it.
-   Keep changes focused and avoid unnecessary dependencies.
-   Prefer complete, working flows over decorative mockups.
-   If blocked by missing backend functionality, finish the UI with
    typed, isolated mock data and clearly document what must be
    connected later.
-   At the end, provide:
    1.  Summary of implemented screens and components.
    2.  Files created or modified.
    3.  API endpoints integrated.
    4.  Mock data or assumptions still present.
    5.  Commands executed and actual test/build results.
    6.  Known issues and recommended next task.

## 15. First task for the agent

**Start with Stage 1 only.** Inspect the existing Nuxt repository and
report:

-   Nuxt and Vue versions.
-   Tailwind and UI library setup.
-   Existing layouts and route structure.
-   Authentication and API integration patterns.
-   Existing customer-related endpoints and types.
-   Localization support.
-   Recommended implementation plan based on the actual repository.

Do not start a broad rewrite before reporting the findings and proposed
plan.
