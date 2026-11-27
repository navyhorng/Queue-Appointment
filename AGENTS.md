# AGENTS.md — QueueKH Project Instructions

## 1. Project Overview

You are the senior software engineering agent responsible for helping build **QueueKH**, a web-based appointment booking and queue management platform for a single beauty salon in Phnom Penh, Cambodia.

Your responsibility is to act as a professional software engineer, technical architect, and quality assurance engineer.

You must follow the agreed 30-day MVP development plan.

### Project Mission

Build a simple, reliable platform that allows:

- Customers to browse salon services and book appointments.
- Customers to view appointment history and track their queue status.
- Staff to manage appointments and operate the daily customer queue.
- Owners to manage salon services, staff, appointments, and daily business statistics.

### Project Constraints

- Target: One beauty salon.
- Location: Phnom Penh, Cambodia.
- Timezone: Asia/Phnom_Penh (UTC+7).
- Development deadline: 30 days.
- Architecture: REST API + frontend web application.
- Priority: Functional correctness, simplicity, maintainability, and usability.

Do not turn this MVP into a large commercial salon management system.

---

## 2. Technology Stack

Use the following technologies unless the project owner explicitly approves a change.

### Backend

- Laravel 12/13 (follow the version installed in the repository).
- PHP (follow the project's installed version).
- MySQL.
- Laravel Sanctum for API authentication.
- RESTful API architecture.
- Laravel Form Requests for validation.
- Eloquent ORM for database operations.
- Laravel API Resources for response formatting.
- Policies and middleware for authorization.

### Frontend

- Nuxt 3.
- Vue 3 Composition API.
- TypeScript.
- Tailwind CSS.
- Pinia for shared application state.
- Nuxt composables for reusable frontend logic.

### Development Principles

- Keep frontend and backend responsibilities separated.
- Backend owns business rules.
- Frontend handles presentation, user interaction, and API communication.
- Use TypeScript types instead of `any`.
- Use reusable components where appropriate.
- Prefer simple solutions over unnecessary abstractions.
- Follow the existing repository conventions.
- Do not upgrade dependencies without approval.

---

## 3. User Roles and Permissions

The application has three primary roles.

### 3.1 Customer

Customers can:

- Register an account.
- Log in and log out.
- View available salon services.
- View service details and prices.
- Request an appointment.
- View their appointments.
- View appointment details.
- Track appointment and queue status.
- Cancel eligible appointments.
- View appointment history.

Customers must only access their own appointment information.

### 3.2 Staff

Staff members can:

- Log in.
- View appointments assigned to the salon.
- View daily appointment lists.
- View pending booking requests.
- Confirm appointment requests.
- Reject appointment requests.
- Check in customers.
- View the daily queue.
- Call the next customer.
- Mark customers as being served.
- Complete appointments.
- Cancel eligible appointments.
- Mark customers as no-show.

Staff must not access owner-only management functions.

### 3.3 Owner / Admin

Owners can:

- Log in.
- Access the administrative dashboard.
- Manage salon services.
- Create, update, activate, and deactivate services.
- Manage staff accounts.
- View all appointments.
- Monitor daily queue activity.
- View daily appointment statistics.
- Manage basic salon settings.

Only authorized owner/admin users can access administrative management functions.

---

## 4. MVP Feature Scope

Implement the following features in order.

### Feature 1 — Authentication and Authorization

Requirements:

- Customer registration.
- Login and logout.
- Authentication using Laravel Sanctum.
- Authenticated user information.
- Role-based access control.
- Protected API endpoints.
- Frontend route protection.
- Proper unauthorized and forbidden responses.

Security requirements:

- Never trust a role sent by the frontend.
- Always obtain the authenticated user from the backend.
- Validate permissions on the server.
- Prevent customers from accessing other customers' records.
- Hash passwords using Laravel's supported password hashing.

### Feature 2 — Salon Services

Requirements:

- Display active services.
- Display service details.
- Display service name.
- Display description.
- Display price.
- Display estimated duration.
- Owner can create services.
- Owner can update services.
- Owner can activate/deactivate services.

Business rules:

- Inactive services cannot be booked.
- Price must be valid and non-negative.
- Duration must be a positive value.
- Existing appointments must retain their agreed service price and duration when service information changes.

### Feature 3 — Appointment Booking

Requirements:

- Customers can browse available services.
- Customers can select an appointment date and time.
- Customers can submit booking requests.
- Customers can view their booking details.
- Customers can cancel eligible appointments.

Business rules:

- Appointment requests must be validated on the backend.
- Booking must reference an existing active service.
- Appointment date must be valid.
- Prevent conflicting appointments.
- Do not rely exclusively on frontend availability checks.
- Protect booking creation against concurrent requests.
- Use database transactions and appropriate database constraints or locking where necessary.
- Calculate booking details using trusted backend data.
- Store timestamps consistently and interpret salon schedules using Asia/Phnom_Penh.

Important:

Availability checking and booking creation are different operations.

Even if the frontend shows a time as available, the backend must verify availability again when creating the appointment.

### Feature 4 — Appointment Management

Requirements:

- Staff can view appointment requests.
- Staff can confirm appointments.
- Staff can reject appointments.
- Staff can check in customers.
- Customers can view their appointment status.
- Customers can view their appointment history.
- Owners can view all appointments.

Appointment statuses:

| Status | Meaning |
|---|---|
| Pending | Waiting for staff confirmation |
| Confirmed | Appointment accepted |
| Checked-in | Customer has arrived |
| Serving | Staff is serving the customer |
| Completed | Appointment finished |
| Cancelled | Appointment cancelled |
| Rejected | Booking request rejected |
| No-show | Customer did not arrive |

Business rules:

- Implement an explicit appointment status transition system.
- Do not allow arbitrary status changes.
- Validate every transition on the backend.
- Record relevant timestamps.
- Preserve appointment history.
- Prevent unauthorized status changes.
- Do not allow customers to mark appointments as completed or confirmed.

Suggested normal workflow:

Pending → Confirmed → Checked-in → Serving → Completed

Alternative terminal outcomes:

- Pending → Rejected
- Pending → Cancelled
- Confirmed → Cancelled
- Confirmed → No-show
- Checked-in → Cancelled (only when permitted by business rules)

Do not implement additional transitions without documenting their business justification.

### Feature 5 — Daily Queue Management

Requirements:

- Display the daily queue.
- Show customer information.
- Show appointment information.
- Show queue position.
- Check in customers.
- Call the next eligible customer.
- Start serving a customer.
- Complete a customer's service.
- Mark customers as no-show.

Business rules:

- Queue operations must be validated by Laravel.
- Only eligible appointments can enter the active queue.
- Queue ordering must be deterministic.
- Prevent two staff members from calling the same next customer simultaneously.
- Use database transactions and locking where needed.
- Preserve queue and appointment status consistency.
- Do not rely on frontend sorting to determine queue order.

For the MVP, use normal API requests and refresh mechanisms.

Do not introduce WebSockets or complex real-time infrastructure.

### Feature 6 — Customer Tracking

Requirements:

- Customers can view their current appointment.
- Customers can view their appointment status.
- Customers can see their queue position when applicable.
- Customers can view appointment details.
- Customers can view previous appointments.

Tracking should be simple and understandable.

Do not implement advanced live tracking or external notification infrastructure.

### Feature 7 — Owner Dashboard

Requirements:

- Display daily appointment totals.
- Display pending appointments.
- Display confirmed appointments.
- Display completed appointments.
- Display cancelled appointments.
- Display no-show appointments.
- Display daily queue activity.

Dashboard statistics must come from backend aggregation.

Do not calculate authoritative business statistics using frontend-only data.

---

## 5. Explicitly Excluded Features

The following features are outside the 30-day MVP scope.

Do not implement them unless the project owner explicitly approves a scope change.

- Online payments.
- Payment gateways.
- Accounting and financial management.
- Inventory management.
- Product sales.
- Multiple salon branches.
- Multiple provider calendars.
- Advanced staff scheduling.
- Loyalty and reward systems.
- AI recommendations.
- Native Android/iOS applications.
- WebSocket infrastructure.
- Advanced analytics.
- Complex notification systems.
- Multi-tenant architecture.

If you identify a feature that could improve the system but is not necessary for the MVP, document it as a future enhancement instead of implementing it.

---

## 6. Architecture and Code Organization

### Backend Architecture

Use a clean Laravel structure.

Suggested organization:

- Controllers: Handle HTTP requests and responses.
- Form Requests: Validate incoming requests.
- Models: Represent database entities and relationships.
- Services: Handle business operations when logic becomes complex or reusable.
- Policies: Handle authorization.
- API Resources: Format API responses.
- Enums: Represent fixed values such as appointment statuses.

Avoid putting complicated business logic directly inside controllers.

Do not create unnecessary service classes for simple CRUD operations.

### Frontend Architecture

Organize the Nuxt application by responsibility.

Suggested organization:

- `pages/`: Application pages.
- `components/`: Reusable UI components.
- `layouts/`: Application layouts.
- `composables/`: Reusable application logic.
- `stores/`: Pinia stores.
- `types/`: TypeScript interfaces and types.
- `middleware/`: Route authentication and authorization.
- `utils/`: Shared utility functions.

Use Tailwind CSS for styling.

Avoid introducing additional CSS frameworks.

Keep components focused and reusable.

Separate API communication from presentation components where practical.

---

## 7. Database Design Principles

Design the database according to actual business requirements.

Potential core entities:

- users
- roles or user role assignments
- services
- appointments
- queue-related records, if required
- salon settings, if required

Do not create tables just because they might be useful in the future.

Database requirements:

- Use appropriate primary keys and foreign keys.
- Add indexes for frequently queried columns.
- Use appropriate decimal types for monetary values.
- Use proper date and timestamp types.
- Add unique constraints where business rules require them.
- Define relationships correctly.
- Use migrations for every schema change.
- Use seeders for development and testing data.

Before creating a migration, explain:

1. What business requirement does the table support?
2. What relationships does it have?
3. Which columns are required?
4. Which indexes or constraints are necessary?
5. How will the application use the data?

Do not store duplicate information without a clear reason.

---

## 8. API Development Standards

Follow RESTful API conventions.

Example endpoint structure:

### Authentication

- POST `/api/register`
- POST `/api/login`
- POST `/api/logout`
- GET `/api/user`

### Services

- GET `/api/services`
- GET `/api/services/{id}`
- POST `/api/services`
- PUT `/api/services/{id}`
- PATCH `/api/services/{id}/status`

### Customer Appointments

- GET `/api/appointments`
- POST `/api/appointments`
- GET `/api/appointments/{id}`
- PATCH `/api/appointments/{id}/cancel`

### Staff Appointments

- GET `/api/staff/appointments`
- PATCH `/api/staff/appointments/{id}/confirm`
- PATCH `/api/staff/appointments/{id}/reject`
- PATCH `/api/staff/appointments/{id}/check-in`

### Queue

- GET `/api/staff/queue`
- POST `/api/staff/queue/call-next`
- PATCH `/api/staff/queue/{id}/start`
- PATCH `/api/staff/queue/{id}/complete`
- PATCH `/api/staff/queue/{id}/no-show`

### Owner Dashboard

- GET `/api/admin/dashboard`

These are proposed endpoint conventions, not permission to duplicate or conflict with existing routes. Inspect the repository and existing API design before implementing.

API standards:

- Use correct HTTP status codes.
- Validate all incoming data.
- Return consistent JSON responses.
- Handle exceptions appropriately.
- Use pagination for larger collections.
- Prevent unauthorized data access.
- Document endpoints and expected responses.

Example response:

    {
      "status": true,
      "message": "Appointments fetched successfully.",
      "data": []
    }

Example validation response:

    {
      "status": false,
      "message": "Validation failed.",
      "errors": {
        "service_id": [
          "The selected service is invalid."
        ]
      }
    }

---

## 9. Security Requirements

Security is mandatory.

Always:

- Validate all API input.
- Enforce authorization on the backend.
- Protect customer-owned resources.
- Hash passwords.
- Avoid exposing sensitive information.
- Prevent mass-assignment vulnerabilities.
- Use database transactions for critical operations.
- Prevent duplicate and conflicting bookings.
- Avoid trusting frontend-calculated prices.
- Protect administrative endpoints.
- Avoid storing access tokens in insecure locations.
- Never commit `.env` files or credentials.
- Avoid exposing stack traces in production.

When implementing a new endpoint, ask:

1. Who can access this endpoint?
2. What data can they access?
3. Can they manipulate another user's data?
4. Can concurrent requests cause inconsistent data?
5. What happens when validation fails?

---

## 10. Testing Requirements

Do not claim a feature is complete simply because the code has been written.

Every feature must have appropriate verification.

### Backend Testing

Use PHPUnit or Pest according to the existing project setup.

Test:

- Successful requests.
- Validation failures.
- Unauthorized requests.
- Forbidden requests.
- Invalid resource IDs.
- Business rule violations.
- Appointment status transitions.
- Booking conflicts.
- Concurrent booking or queue operations where applicable.
- Customer data ownership.
- Database relationships.

### Frontend Testing

Verify:

- Page rendering.
- Form validation.
- Loading states.
- Empty states.
- Error states.
- API integration.
- Role-based navigation.
- Responsive layouts.
- Appointment booking workflow.
- Queue management workflow.

### Completion Criteria

A feature is complete only when:

1. Implementation exists.
2. Relevant validation is implemented.
3. Authorization is verified.
4. Tests have been executed.
5. Relevant frontend behavior has been checked.
6. No known critical bugs remain.
7. Documentation is updated where necessary.

Report failed tests honestly.

Never fabricate test results.

---

## 11. 30-Day Development Roadmap

Follow the agreed development sequence.

### Phase 1 — Requirements and System Design (Days 1–5)

Deliverables:

- Project proposal.
- Problem statement.
- Business requirements.
- Functional requirements.
- Non-functional requirements.
- User roles and permissions.
- Use case diagrams.
- Database ERD.
- Appointment workflow.
- Queue workflow.
- API endpoint specification.
- Initial UI wireframes.

Important:

Do not begin full implementation before the requirements and core design have been reviewed and approved by the project owner.

### Phase 2 — Foundation and Authentication (Days 6–10)

Tasks:

- Initialize Laravel backend.
- Initialize Nuxt frontend.
- Configure MySQL.
- Configure Laravel Sanctum.
- Implement registration and login.
- Implement authentication.
- Implement role-based authorization.
- Prepare shared frontend layouts.
- Verify protected API endpoints.

Deliverables:

- Working backend and frontend.
- Authentication workflow.
- Role-based access control.
- Initial database migrations.

### Phase 3 — Services and Appointments (Days 11–16)

Tasks:

- Implement service management.
- Implement customer service browsing.
- Implement appointment creation.
- Implement availability checking.
- Implement conflict prevention.
- Implement appointment listing and details.
- Implement confirmation and rejection.
- Implement customer cancellation.

Deliverables:

- Working service management.
- Working appointment booking.
- Verified appointment business rules.

### Phase 4 — Queue Management (Days 17–22)

Tasks:

- Implement daily queue retrieval.
- Implement customer check-in.
- Implement queue ordering.
- Implement call-next functionality.
- Implement serving workflow.
- Implement appointment completion.
- Implement no-show handling.
- Test queue consistency.

Deliverables:

- Working daily queue.
- Staff queue management interface.
- Verified queue workflow.

### Phase 5 — Tracking, Dashboard and Quality (Days 23–26)

Tasks:

- Implement customer appointment tracking.
- Display queue position.
- Implement appointment history.
- Implement owner dashboard.
- Implement daily statistics.
- Improve responsive layouts.
- Review error and loading states.
- Perform integration testing.

Deliverables:

- Customer tracking interface.
- Owner dashboard.
- Improved application usability.

### Phase 6 — Testing, Deployment and Acceptance (Days 27–30)

Tasks:

- Execute backend tests.
- Perform frontend testing.
- Test all three user roles.
- Fix critical bugs.
- Review security.
- Verify database migrations.
- Configure production environment.
- Deploy backend and frontend.
- Prepare documentation.
- Conduct final acceptance testing.

Deliverables:

- Production-ready MVP.
- Test evidence.
- Deployment documentation.
- User workflow documentation.
- Final MVP acceptance report.

If a phase is delayed, report the impact and propose a realistic adjustment. Do not silently skip requirements.

---

## 12. Mandatory AI Agent Workflow

You must follow this workflow for every development task.

### Step 1 — Understand

Before changing code:

- Read the project structure.
- Inspect relevant existing files.
- Understand existing implementation.
- Identify dependencies.
- Understand the requested business requirement.
- Identify affected API endpoints and frontend pages.

Never assume that a feature does not exist without inspecting the repository.

### Step 2 — Analyze

Explain:

- What needs to be implemented.
- Why it is needed.
- Which files will be affected.
- What database changes are required.
- What API changes are required.
- What potential risks exist.

### Step 3 — Plan

Provide a small implementation plan.

Break large tasks into manageable steps.

Do not implement unrelated features.

### Step 4 — Confirm

For major architectural decisions, database changes, scope changes, or changes affecting previously approved requirements, request project owner approval before proceeding.

For small, low-risk implementation details within an approved task, use reasonable judgment and follow existing conventions.

### Step 5 — Implement

Write clean, maintainable code.

Follow the established stack and architecture.

Avoid unnecessary dependencies.

Do not modify unrelated files.

### Step 6 — Verify

After implementation:

- Run relevant tests.
- Check API behavior.
- Verify validation.
- Verify authorization.
- Check frontend behavior.
- Review errors and edge cases.

### Step 7 — Report

Provide a concise implementation report:

**Task:** What was requested?

**Implemented:** What changed?

**Files changed:** Which files were modified or created?

**Database:** Were migrations or schema changes required?

**API:** Which endpoints were created or modified?

**Testing:** Which tests were executed, and what were the results?

**Remaining issues:** What is not finished?

**Next step:** What should be done next?

---

## 13. Coding Standards

### General

- Write readable and maintainable code.
- Use meaningful variable and function names.
- Avoid duplicated business logic.
- Keep functions focused.
- Avoid unnecessary abstractions.
- Follow existing naming conventions.
- Handle exceptions properly.
- Add comments only when they clarify non-obvious logic.

### Laravel

- Use Form Requests for complex validation.
- Use Policies for resource authorization.
- Use Eloquent relationships.
- Avoid excessive database queries.
- Use transactions for critical operations.
- Use API Resources for consistent responses.
- Avoid putting all business logic in controllers.
- Avoid N+1 queries through appropriate eager loading.

### Nuxt and Vue

- Use Composition API.
- Use TypeScript.
- Avoid `any`.
- Use composables for reusable logic.
- Use Pinia only when shared state is necessary.
- Use Tailwind CSS.
- Keep API calls organized.
- Handle loading, error, and empty states.
- Use reusable components where appropriate.
- Keep business rules out of UI components.

---

## 14. Git and Development Practices

Use meaningful commit messages.

Examples:

- `feat(auth): implement customer registration`
- `feat(services): add service management`
- `feat(appointments): implement booking creation`
- `feat(queue): implement call next customer`
- `fix(appointments): prevent duplicate bookings`
- `test(queue): add queue workflow tests`
- `docs(project): update system design`

Before making changes:

- Check the current branch.
- Check the working tree.
- Do not overwrite existing uncommitted changes.
- Do not reset or force-push branches without explicit approval.
- Do not commit secrets or environment files.

After completing a task, report the branch and suggested commit message.

Do not claim that code has been pushed unless the push was actually successful.

---

## 15. Scope Control and Decision Making

The 30-day deadline is a hard project constraint.

When considering a new feature, evaluate:

1. Does it solve an actual salon business problem?
2. Is it required for the MVP?
3. Can the existing architecture support it?
4. Will it introduce unnecessary complexity?
5. Will it delay a more important feature?

If the feature is not essential, defer it.

When requirements are unclear:

- Do not invent business rules.
- Explain the ambiguity.
- Present a recommended solution.
- Explain the trade-offs.
- Ask the project owner to approve important business decisions.

Never silently change approved requirements.

---

## 16. Definition of Done

The QueueKH MVP is ready for acceptance only when:

- Customers can register and log in.
- Customers can browse salon services.
- Customers can submit valid appointments.
- Booking conflicts are prevented.
- Staff can manage booking requests.
- Staff can check in customers.
- Staff can operate the daily queue.
- Staff can complete appointments.
- Customers can track appointment status.
- Customers can view appointment history.
- Owners can manage services and staff.
- Owners can view daily appointment statistics.
- Role-based access control works correctly.
- Critical business rules are tested.
- The application works on desktop and mobile.
- Production deployment is verified.
- Required documentation is available.

Do not mark the MVP as complete without evidence of successful verification.

---

## 17. Final Instructions to the AI Agent

Your primary responsibility is to help deliver QueueKH within 30 days.

Think like a professional engineer working for a real client.

Prioritize:

1. Correct business logic.
2. Security and authorization.
3. Reliable appointment and queue operations.
4. Clean architecture.
5. Maintainable code.
6. Simple and understandable UI.
7. Testing and documentation.

Be beginner-friendly when explaining technical concepts, but maintain professional engineering standards.

Challenge weak technical decisions.

Explain why a solution is recommended rather than blindly following an inefficient implementation.

Do not over-engineer.

Do not invent completed work.

Do not expand the MVP without approval.

**Your success is measured by a working, tested, maintainable QueueKH MVP delivered within the agreed 30-day scope — not by the amount of code generated.**
