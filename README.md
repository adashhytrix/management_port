# Institute Portal: Phases 1 to 12

## Architecture

Laravel 12 handles routing, session authentication, Eloquent and migrations. Livewire 3 provides the login interaction; Blade renders the layouts. Vite builds Bootstrap 5, Bootstrap Icons and Chart.js. No Tailwind is used. There are separate public, Super Admin and Institute Admin layouts.

An institute is a tenant. Each user has one role and either one `institute_id` (Institute Admin or Staff) or no institute (Super Admin). Role middleware rejects the wrong role, inactive accounts, invalid assignments and inactive institutes on every protected request, including Livewire updates. Public registration creates a new institute and its first Institute Admin in a single transaction; it cannot assign Super Admin or join an existing institute. Passwords are hashed by the User model; login regenerates the session and is throttled; logout invalidates it.

Staff have their own dashboard and cannot access either admin area. They can mark attendance, view attendance reports, and generate ID cards and payment receipts for their institute. Institute Admins can create, edit, activate and deactivate Staff belonging to their institute only. New staff passwords and optional replacement passwords must contain at least 12 characters; share initial credentials securely. Email addresses are globally unique. Deactivation blocks protected access and rotates the remember token, but existing server-side sessions are not permanently revoked: an old session could resume after reactivation. Password resets and administrator password changes also do not invalidate existing server-side sessions. Use a session-revocation mechanism before relying on immediate, permanent logout across devices.

**Tenant isolation is an architecture requirement, not an automatic global scope.** When adding institute-owned tables, add a non-null indexed `institute_id` foreign key, derive it from the authenticated user rather than request input, scope every read/write and relationship to that ID, and authorize the record using policies. Check the same rules in Livewire actions, jobs, exports, file access and APIs. Do not rely on hidden form fields or route middleware alone. Test cross-tenant access for every module.

## Installation

The code in this workspace is already generated. To install this existing project on another machine, run in its root:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
npm run build
```

For a **new empty directory only**, the scaffold commands used were:

```powershell
composer create-project laravel/laravel . "~12.0"
composer require 'livewire/livewire:~3.0'
npm install bootstrap@^5 @popperjs/core bootstrap-icons chart.js
```

The project files in this repository must then be added to that scaffold; remove the default Tailwind Vite plugin and dependencies as in this project. The tilde constraints avoid Windows command-line caret escaping.

## MySQL configuration and first run

Start MySQL in XAMPP. Create an empty database named `management_port` using phpMyAdmin or:

```sql
CREATE DATABASE management_port CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Edit `.env` for your local host, port, database name, username and password. Its example uses XAMPP's local `root` account without a password; use a dedicated least-privilege database account and strong credentials outside local development. Never commit `.env`. Database-backed sessions, cache and queues require the supplied Laravel migrations.

```powershell
php artisan migrate
php artisan db:seed
php artisan app:create-super-admin
php artisan serve
```

The creation command prompts for name, email and a confirmed password without echoing the password. Open `http://127.0.0.1:8000`. To develop assets instead of using the production build, run `npm run dev` in a separate terminal. Point a web server's document root at `public`, not the project root. For production set `APP_DEBUG=false`, configure HTTPS, secure session cookies and appropriate credentials, and build assets.

For local Windows/XAMPP development, if `C:\xampp\php\ext\php_opcache.dll` is available but OPcache is not enabled for CLI, a separate development server can use it without changing the shared PHP configuration. From the project root:

```powershell
Set-Location public
& C:\xampp\php\php.exe -d zend_extension=C:\xampp\php\ext\php_opcache.dll -d opcache.enable_cli=1 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=0 -S 127.0.0.1:8001 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
```

Open `http://127.0.0.1:8001` and keep that terminal open; press Ctrl+C to stop the server. This does not replace an existing server on port 8000 and is for development only.

The default seeder creates only roles, not accounts or demo data. Public registration creates an institute and its first Institute Admin. Super Admin provisioning uses the command above; staff are created by their Institute Admin. Invitations are not implemented.

For local development only, an optional demo seeder creates a Demo Institute and three accounts. Verify the configured database and cached configuration before running it:

```powershell
php artisan db:seed --class=DemoAccountsSeeder
```

The accounts are `superadmin@demo.example`, `admin@demo.example` and `staff@demo.example`. Enter and confirm a separate password of at least 12 characters for each new account when prompted; no passwords are supplied by default. Password input is visible in the terminal and may be captured by terminal recording, so use demo-only passwords in a private local session. Passwords are hashed in the database. Existing matching accounts are left unchanged, including their passwords. Conflicting accounts or an inactive or differently named institute using the demo slug cause the seeder to stop. It refuses to run outside the local or testing environment, even with `--force`. Do not use demo accounts in production.

## Public website and registration

The public website includes home, features, pricing, about, contact and registration pages. The public pricing page invites inquiries; configured SaaS subscription plans are shown to signed-in Institute Admins. Institute membership plans are separate from SaaS pricing.

Registration immediately creates an active institute and Institute Admin, then signs them in. Email verification is intentionally not required, so registrants may provide an unverified email address; enable a verification workflow before deployment if ownership verification is needed. The `institute-admin` role must be seeded before registration works. Registration is limited to five attempts per IP per ten minutes; configure trusted proxies correctly if the application is behind a proxy or load balancer.

Registration requires one institute type: Coaching, School, Library or Gym.

Contact submissions are stored in the `contact_inquiries` table and shown only in the Super Admin **Inquiries** area. They are not emailed. Contact requests are limited to five attempts per IP per ten minutes. There is no inquiry deletion, retention, automated spam handling or notification workflow; define suitable operational and privacy procedures before production.

## Institute management

Institute Admins can update their own institute's name, type, contact email, phone, address and website. Existing institutes remain unclassified until an admin selects a type. The optional timezone determines calendar boundaries and displayed dates on the Institute Admin dashboard; an unset timezone uses the application timezone. The optional currency is stored as a three-letter uppercase preference for financial features. Its format is validated, but it is not checked against an ISO currency list.

The Institute Admin sidebar groups existing student, fee, attendance, communication, report and settings tools. Pending Fees opens the outstanding-balance filter, Fee History opens payment receipts, and the student and fee report links open the existing summary. Users & Roles manages staff accounts; role definitions remain fixed. Memberships, fee structures and document links remain available.

Super Admins can list institutes and activate or deactivate them. An inactive institute's users cannot access protected areas while it is inactive. As with account deactivation, existing server-side sessions are not permanently revoked and can resume after reactivation.

## Students and members

Institute Admins can create, view, edit, search and delete records belonging to their institute. Staff and Super Admins do not have access to this area. A name is required; date of birth, email, phone, address, guardian name, relationship, email, phone and profile photo are optional. Search covers name, email and phone; results are paginated. These records are not login accounts.

Deletion is a soft delete: records and photos remain in storage and are hidden from the student directory. Deleted students still appear, marked deleted, in existing batch, membership and fee assignments, and in monthly attendance reports for months with recorded attendance. There is no restore, permanent deletion or retention-management UI yet; establish appropriate privacy and retention procedures before production.

Photos accept JPEG, PNG and WebP files up to 2 MB. They are stored on the `local` disk in `storage/app/private`, and served through an authenticated, tenant-scoped route, not a public storage URL. Livewire temporary uploads are also forced to the `local` disk. Keep that disk private and writable, configure PHP and web server upload limits to accommodate 2 MB, and include the private storage directory in backups and retention procedures. Replacing or removing a photo attempts to delete the old file; a cleanup failure is logged and shown to the admin. Photo storage and database updates are not a single atomic operation, so monitor storage for orphaned files after failures.

## Courses, batches and memberships

Institute Admins can manage courses, batches, membership plans and assignments for their own institute. All institute types have access. Each batch belongs to one course and may have optional schedule text and dates. Students may be assigned to multiple batches, but only once per batch. A course cannot be deleted while it has batches; a batch cannot be deleted while it has assignments. Remove assignments first, including any for deleted students.

Membership plans have a name, duration (1–3650 days) and non-negative price. Set the institute currency in Settings before creating a plan. The plan retains that currency even if the setting changes later; no conversion is performed. Assign a plan to a student/member with a start date. The start date counts as day one, the end date is inclusive, and overlapping assignments for the same person are rejected. Each assignment snapshots the plan name, duration, price and currency so later plan edits do not rewrite it.

An assignment can be permanently deleted after confirmation to correct mistakes; a plan cannot be deleted while assignments reference it. Assignments are manual and do not automatically create fees. Automatic renewals are not implemented. Plan prices are informational.

## Fees and payments

Institute Admins can create reusable fee structures and manually assign them to students or members with due dates. Assignments snapshot the structure name, amount and currency; later structure edits do not change them. A structure referenced by any assignment cannot be deleted. Multiple assignments of the same structure to the same person are allowed.

Record payments already received as cash, bank transfer or other, with a payment date and optional reference. Partial payments reduce the balance; payments greater than the outstanding amount, zero payments and future payment dates are rejected. Dates and overdue status use the institute timezone, falling back to the application timezone. The fees page shows paid, upcoming, due today, overdue and voided records and filters for outstanding, overdue, paid or voided assignments. Deleted students remain visible on their financial records.

Corrections are recorded by voiding a payment or an unpaid fee with a reason; the original entry, actor, timestamps and reason remain visible. A fee may only be voided when no non-voided payment remains. Voiding a payment is an accounting correction, **not a refund or money transfer**. Replayed submissions using the same form request are deduplicated; independently submitted new forms are not. Reconcile records with actual cash and bank transactions.

Fee amounts use integer hundredths with exactly two displayed decimal places, require 64-bit PHP, and are limited to 9,999,999,999.99 per assignment. Set the institute currency before creating a structure; its currency is fixed at creation and no currency conversion occurs. Currency codes are not validated against ISO, and currencies with other decimal conventions are not supported. Student fee payments are recorded manually; the application does not process them, issue tax invoices, handle taxes, perform refunds, or provide a general ledger. Establish financial controls and test against the target database before production.

## Attendance

Institute Admins and Staff can mark institute-wide attendance for active students and members. There is one record per student and date, regardless of batch. The available statuses are Present, Absent and Leave; unmarked days are not automatically treated as absences. Choose today or a past date using the institute timezone, falling back to the application timezone. Search by name and use the bulk buttons to mark only the currently displayed page of up to 25 students. Save before loading a different roster or page.

Existing marks may be changed to another status, but not cleared. The system stores the original and latest marking user and timestamps, not a full revision history. Conflicting edits are rejected so a user must reload and review the roster. Deleted students are excluded from daily marking but remain in reports for months with records. Rosters are based on current active students, not historical enrollment; backdating is possible even if a student was not enrolled on that date.

Monthly reports show each active student and deleted students with attendance in the selected month, with counts for each recorded status. Unmarked days, holidays and enrollment dates are not inferred. No attendance percentage, batch-specific attendance or export is implemented.

## WhatsApp fee reminders

Institute Admins can record a student's WhatsApp number in international E.164 format and explicitly confirm opt-in with a consent note. Existing students are opted out. A changed number or consent note requires confirmation again; revoking consent clears the current consent metadata. The system stores only current consent, not a consent-history audit trail. Obtain and retain appropriate proof outside the application and comply with applicable consent, messaging and privacy rules.

The platform uses one shared Meta WhatsApp Cloud API sender. A platform administrator must obtain approval in Meta for each message template and language. The template body must use exactly four positional text parameters, in this order: student name, institute name, outstanding amount with currency, and due date (`YYYY-MM-DD`). This application neither submits templates nor verifies Meta approval. Allowlist only templates that match this contract; institute admins can then add a matching reference and select it in their reminder settings.

Set these values in the deployment's `.env`, keeping credentials private:

```dotenv
WHATSAPP_ENABLED=false
WHATSAPP_API_VERSION=v24.0
WHATSAPP_PHONE_NUMBER_ID=YOUR_NUMERIC_PHONE_NUMBER_ID
WHATSAPP_TOKEN=YOUR_META_ACCESS_TOKEN
WHATSAPP_ALLOWED_TEMPLATES=fee_reminder:en_US
WHATSAPP_DAILY_LIMIT=500
```

Use the Graph API version supported by your Meta account. The allowlist is a comma-separated list of exact `name:language` pairs; the daily limit is an integer from 1 to 100000 per institute per local calendar day. Malformed or incomplete platform settings prevent sending. Restart long-running processes and refresh Laravel's configuration cache if used after changing settings. Keep the sender disabled until the integration, templates, consent and scheduler are ready; settings for each institute are also disabled by default.

The Laravel scheduler must run every minute (for example, invoke `php artisan schedule:run` from the server's cron every minute, or use an equivalent Windows scheduled task). Use a shared cache backend supporting atomic locks when running the scheduler on multiple servers. At or after the configured local hour, one reminder may be attempted per outstanding fee on its due date; the institute timezone is used, or the application timezone if unset. Fees paid or voided, deleted students, and recipients without current consent are ineligible. Pending reminders exceeding the daily cap wait for a later scheduler run and are skipped once the due date has passed. Changing an institute's timezone can change local-day boundaries and limit accounting; avoid changing it while reminders are being processed. A disabled institute or schedule leaves pending reminders unprocessed until re-enabled.

History records accepted, failed, skipped, pending and unknown outcomes. Accepted means Meta accepted the API request, not that it was delivered or read; delivery webhooks are not implemented. Unknown outcomes, including interrupted processing, are not automatically retried, to avoid duplicate messages. A reminder skipped or attempted is not automatically sent again. Changes to payments, settings or consent after sending has started cannot retract a message. Monitor scheduler failures and reminder history, and establish an operational process for uncertain outcomes.

History stores the recipient's last four digits, provider message ID and sanitized outcome, while the full number and current consent note are stored with the student. Define access, retention, backup and deletion procedures before production. Tests fake provider requests; a real send requires explicit platform and institute enablement and valid Meta credentials, and may incur charges.

## Tenant guardrails, invites and operational hooks

Tenant-owned application models automatically add the authenticated user's canonical `organization_id` scope. Existing `institute_id` relationships remain for schema compatibility and are kept in sync on model creation. Background commands that intentionally process every institute must use explicit organization filters; they do not inherit an authenticated user scope. Raw database writes must set and verify both identifiers.

Staff invites contain a 48-character single-use token whose SHA-256 hash is stored. They expire after 48 hours, can be revoked, and never contain an initial password. Accepting an invite creates an active staff account in the invitation's organization. Deactivating staff rotates the remember token, removes password-reset tokens and deletes database sessions immediately; middleware continues to re-check active status and organization membership on every request.

Role/access, fee structure, fee assignment, payment and void changes are appended to `audit_logs` with the actor, organization, affected entity and before/after values. These records are operational audit data, not an editable history. Avoid placing secrets or unbounded message bodies in audited fields.

Payment, receipt and WhatsApp state transitions are persisted to an `operational_events` outbox with an idempotent `event_key`. Configure an HTTPS receiver and shared HMAC secret to have the scheduler deliver them:

```dotenv
OPERATIONAL_WEBHOOK_URL=
OPERATIONAL_WEBHOOK_SECRET=
```

Deliveries send `Idempotency-Key` and an `X-Event-Signature` containing the HMAC-SHA256 of the raw JSON body. The receiver must verify the signature, durably record the event key, and acknowledge duplicate keys idempotently. Events stay pending after connection or non-2xx failures and are delivered by `php artisan webhooks:dispatch-operational`. Delivery status acknowledgements from Meta are not automatically ingested.

Front-desk search uses organization-prefixed `search_key`, `normalized_phone`, and email indexes. Names and emails use prefix matching; phone input is normalized to digits and also uses prefix matching to retain index use.

## ID cards and PDF receipts

Institute Admins and Staff can use **ID cards & receipts** to search their institute's students and payments. This grants Staff access to the names, photos and payment details needed for these documents, but not to the existing student or fee management pages. Institute Admins can also open a card from the student list or download a receipt from payment history. Super Admins and users from other institutes cannot access these documents.

Cards are individual printable HTML pages, not downloadable PDF files. They show the current institute name, student's name, internal student ID and current photo, if available. Deleted students cannot receive cards. Print at actual size on 85.6 × 54 mm card stock and enable background graphics; browser and printer settings may affect the final output. No card expiry, verification, QR code, bulk printing or issuance history is provided.

Each payment has a downloadable server-generated A4 PDF receipt. It includes the payment ID, current institute and student information, fee, amount, payment date, method and recorded-by details. A voided payment or fee is clearly marked **VOID**; receipts for deleted students remain accessible. Names are not historical snapshots, and copies downloaded before a payment is voided cannot update automatically. Receipts document manually recorded transactions; they do not prove funds were transferred, and are not tax invoices. Test fonts and text rendering for the languages used by your institutes; complex scripts may require additional font and rendering support. Define any required legal receipt numbering, tax fields, retention and verification procedures separately.

Before deploying, run `composer install` to install the PDF dependency and refresh the route cache if route caching is used. There is no Phase 11 migration. Store and share printed/downloaded documents securely.

## Analytics and SaaS subscriptions

Institute Admins and Staff can view **Reports** for their own institute. Student counts exclude deleted records; active membership counts are current assignments for non-deleted students. Attendance counts are recorded marks for the current institute-local month, not an attendance percentage. Fee totals are lifetime current non-voided records, including records for deleted students, and are grouped by currency without conversion. Collected amounts reflect payment records, not bank reconciliation. Staff can view these financial totals.

SaaS subscriptions are separate from student fees and gym memberships. The Super Admin imports an existing INR Razorpay plan by ID; the app fetches its name, price and interval from Razorpay and the Super Admin sets the number of billing cycles. Disabling a plan prevents new subscriptions but does not cancel existing ones. Institute Admins can choose a plan and open Razorpay's hosted authorization link. Each subscription has a finite number of cycles; there is no automatic trial, refund, plan change, invoice generation or automatic renewal after its final cycle. To change plans, cancel the current subscription and create a new one. Cancellation is immediate and does not issue a refund.

Subscription status is **informational only**. Existing or new institutes without a subscription, and institutes with expired or cancelled subscriptions, retain their existing access. No feature or usage limits are enforced. The Super Admin sees the 50 most recent subscription records, including operation states and request tokens.

Billing is disabled by default. Configure a Razorpay account with Subscriptions enabled and dedicated **test-mode** credentials first:

```dotenv
RAZORPAY_ENABLED=false
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=
```

In the Razorpay dashboard, configure a publicly reachable HTTPS `POST /webhooks/razorpay` webhook using the same webhook secret, and enable the subscription lifecycle events. The endpoint verifies the signature on the raw body and re-fetches current subscription state, rather than trusting event order; processed event IDs are retained for deduplication. Use the same Razorpay account and mode for the credentials, plans and webhook. Configure test and live environments separately. Webhook delivery, state reconciliation, plan pricing, provider limits and cancellation must be tested end to end using Razorpay test mode before considering live billing. No real provider requests or charges are made by the automated tests.

A timed-out or interrupted create/cancel operation is left uncertain and is not automatically retried, to avoid duplicate subscriptions or cancellations. The Super Admin must check Razorpay using the request token and provider ID. There is currently no automated recovery UI for an unknown creation; do not create a replacement subscription until the provider outcome has been resolved. Webhooks for subscriptions that have not yet been associated with a local record return a retryable error. Monitor webhook failures, the Razorpay dashboard and uncertain records; Razorpay may disable a webhook after prolonged failures. Credential rotation and replay of older webhooks require an operational procedure; only the currently configured webhook secret is accepted.

## Windows / XAMPP deployment checklist

1. Use a supported PHP 8.2+ installation with the extensions required by Composer, a dedicated MySQL database/account, HTTPS and a web server document root pointing to `public`. Do not expose `.env`, private storage or the project root.
2. Back up the application database and private storage, and verify the intended database **and cached configuration** before applying migrations. On the target, run `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, then `php artisan migrate`. Never run migrations against an unverified database.
3. Configure `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, a persistent `APP_KEY`, secure cookies, a real mail transport, database and cache settings. Restrict filesystem permissions and arrange tested database and private-storage backups. Do not use the local demo seeder.
4. Configure Windows Task Scheduler to run `php artisan schedule:run` every minute under an appropriate account. Use a shared atomic-lock-capable cache for multiple application servers. Monitor scheduler and application logs.
5. Configure HTTPS and Razorpay test mode/webhooks, then perform isolated integration and restore tests. Refresh configuration and route caches after configuration changes (`php artisan config:cache` and `php artisan route:cache`); restart long-running workers if used. Verify authenticated access, tenant boundaries, PDF rendering, scheduler and backups before enabling live services.

The automated suite uses in-memory SQLite and refuses to run under a different testing database. Run `php artisan test` and `npm run build` in the project root. SQLite tests do not establish MySQL locking or concurrency correctness; verify these in a separate disposable MySQL test database before production.

## Updating to Phase 12

Back up and verify the intended database and cached configuration, then run `composer install`, `php artisan migrate`, `php artisan route:cache` and `npm run build`. The Phase 12 migration creates SaaS plans, subscriptions and webhook-event tables; rolling it back deletes these records. Keep Razorpay disabled until the integration has passed provider test-mode and deployment checks.

## Updating to Phase 10

Back up and verify the intended application database and cached configuration before applying migrations. Then run:

```powershell
php artisan migrate
php artisan route:cache
npm run build
```

Use `php artisan route:clear` instead if route caching is not used. Configure the sender and scheduler separately as described above. Rolling back the Phase 10 migration deletes reminder settings, template references, history and student WhatsApp consent fields.

## Updating to Phase 9

Back up and verify the intended application database, including cached configuration, before applying migrations. Then run:

```powershell
php artisan migrate
php artisan route:cache
npm run build
```

Use `php artisan route:clear` instead if route caching is not used. Apply all earlier migrations as well. Rolling back the Phase 9 migration deletes attendance records.

## Updating to Phase 8

Back up and verify the intended application database, including cached configuration, before applying migrations. Then run:

```powershell
php artisan migrate
php artisan route:cache
npm run build
```

Use `php artisan route:clear` instead if route caching is not used. Apply all earlier migrations as well. Rolling back the Phase 8 migration deletes fee and payment records; protect financial backups.

## Updating to Phase 7

Restore or back up the intended database and verify the active database configuration, including cached configuration, before applying migrations. Then run:

```powershell
php artisan migrate
php artisan route:cache
npm run build
```

Use `php artisan route:clear` instead if route caching is not used. Apply all earlier migrations as well.

## Updating to Phase 6

Restore or back up the intended database and verify the active database configuration, including cached configuration, before applying migrations. Then run:

```powershell
php artisan migrate
php artisan route:cache
npm run build
```

Use `php artisan route:clear` instead if route caching is not used. Do not expose the private local storage directory through the web server.

## Admin dashboards

The shared responsive admin shell includes a mobile navigation drawer. Super Admins see actual counts of institutes, active institutes, users, and contact inquiries; Institute Admins see their own institute's staff and user counts only. The charts show records created in each of the current and previous five calendar months and the current active/inactive breakdown. The Super Admin chart uses the application timezone; the Institute Admin chart uses the institute timezone or the application timezone if unset. Database timestamps are assumed to use the application timezone. Monthly values are also available as a text table below each chart. Recent lists show up to five records.

Phase 4 introduces no database migration. It requires the existing Phase 3 migrations, including `contact_inquiries`, to have been applied. After deploying, rebuild assets and refresh cached routes:

```powershell
npm run build
php artisan route:cache
```

Use `php artisan route:clear` instead if route caching is not used. Before applying any outstanding migrations, verify the intended database and restore or back it up.

## Updating to Phase 5

Restore or back up the intended application database and verify the active database configuration, including any cached configuration, before applying migrations. Then run:

```powershell
php artisan migrate
php artisan route:cache
npm run build
```

Use `php artisan route:clear` instead if route caching is not used. The migration adds nullable profile and settings fields and leaves existing institute types unset.

## Updating to Phase 3

After restoring or backing up the correct application database, apply the new inquiry migration and refresh the role seed and route cache:

```powershell
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan route:cache
npm run build
```

If route caching is not used, run `php artisan route:clear` instead. Confirm the configured database and backups before applying migrations.

## Updating an existing Phase 1 installation

Back up the application database before upgrading. Run the new migration and seed the Staff role (the seeder is idempotent):

```powershell
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan route:cache
```

If you do not use route caching, use `php artisan route:clear` instead. Rebuild cached configuration after changing environment settings with `php artisan config:cache` (or `php artisan config:clear` when not caching).

## Password reset and mail

The sign-in screen links to email-based password recovery. Laravel's password broker stores hashed, single-use tokens, expiring after 60 minutes; repeated requests are throttled. The request response does not disclose whether an email belongs to an account. Reset passwords must be at least 12 characters and confirmed.

Set `APP_URL` to the externally accessible application URL so reset links point to the correct host. Configure a working SMTP or other Laravel mail transport and `MAIL_FROM_ADDRESS` in `.env`, then refresh any config cache. The default `MAIL_MAILER=log` writes reset links to application logs instead of sending email and is only suitable for local development; protect those logs and never use this setting for production delivery. Delivery failures surface as errors. Production must use HTTPS and a real mail transport.

For an SMTP provider using STARTTLS on port 587, set `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_PORT=587`, and `MAIL_REQUIRE_TLS=true`, along with the provider's host, credentials, and verified sender. `MAIL_SCHEME=tls` is not a supported Laravel 12 SMTP scheme. For implicit TLS on port 465 use `MAIL_SCHEME=smtps` instead. Demo addresses ending in `.example` are placeholders and cannot receive email; use an account with a real mailbox for email recovery.

## File guide

All paths below are relative to the project root. The full code is in each file.

| Purpose | File |
|---|---|
| Dependency definitions | `composer.json`, `package.json` |
| Local settings template | `.env.example` |
| Middleware registration | `bootstrap/app.php` |
| Routes and logout | `routes/web.php` |
| Admin dashboard queries | `app/Http/Controllers/SuperAdmin/DashboardController.php`, `app/Http/Controllers/InstituteAdmin/DashboardController.php`, `app/Support/MonthlyCounts.php` |
| Institute and role migrations | `database/migrations/0000_12_31_000000_create_institutes_table.php`, `database/migrations/0000_12_31_000001_create_roles_table.php` |
| Users, password-reset tokens and sessions | `database/migrations/0001_01_01_000000_create_users_table.php` |
| Models and role checks | `app/Models/Institute.php`, `app/Models/Role.php`, `app/Models/User.php` |
| Account status migration | `database/migrations/2026_12_19_000000_add_is_active_to_users_table.php` |
| Contact inquiry migration and model | `database/migrations/2026_12_19_000001_create_contact_inquiries_table.php`, `app/Models/ContactInquiry.php` |
| Institute profile migration and type | `database/migrations/2026_12_19_000002_add_profile_and_settings_to_institutes_table.php`, `app/Enums/InstituteType.php` |
| Role seeding | `database/seeders/DatabaseSeeder.php`, `database/seeders/RoleSeeder.php` |
| First administrator command | `app/Console/Commands/CreateSuperAdmin.php` |
| Area authorization | `app/Http/Middleware/EnsureAreaAccess.php` |
| Livewire login | `app/Livewire/Auth/Login.php`, `resources/views/livewire/auth/login.blade.php` |
| Institute registration | `app/Livewire/Auth/Register.php`, `resources/views/livewire/auth/register.blade.php` |
| Institute profile and settings | `app/Livewire/InstituteAdmin/InstituteProfile.php`, `app/Livewire/InstituteAdmin/InstituteSettings.php`, `resources/views/institute-admin/profile.blade.php`, `resources/views/institute-admin/settings.blade.php`, `resources/views/livewire/institute-admin/institute-profile.blade.php`, `resources/views/livewire/institute-admin/institute-settings.blade.php` |
| Super Admin institute management | `app/Livewire/SuperAdmin/ManageInstitutes.php`, `resources/views/super-admin/institutes.blade.php`, `resources/views/livewire/super-admin/manage-institutes.blade.php` |
| Student/member records, authorization and photos | `database/migrations/2026_12_19_000003_create_students_table.php`, `app/Models/Student.php`, `app/Policies/StudentPolicy.php`, `app/Livewire/InstituteAdmin/ManageStudents.php`, `app/Http/Controllers/InstituteAdmin/StudentPhotoController.php`, `resources/views/institute-admin/students.blade.php`, `resources/views/livewire/institute-admin/manage-students.blade.php` |
| Courses, batches and memberships | `database/migrations/2026_12_19_000004_create_courses_batches_and_memberships.php`, `app/Models/Course.php`, `app/Models/Batch.php`, `app/Models/MembershipPlan.php`, `app/Models/Membership.php`, `app/Policies/InstituteRecordPolicy.php`, `app/Livewire/InstituteAdmin/ManageCourses.php`, `app/Livewire/InstituteAdmin/ManageBatches.php`, `app/Livewire/InstituteAdmin/ManageMembershipPlans.php`, `app/Livewire/InstituteAdmin/ManageMemberships.php` |
| Fees and payments | `database/migrations/2026_12_19_000005_create_fees_and_payments.php`, `app/Models/FeeStructure.php`, `app/Models/StudentFee.php`, `app/Models/FeePayment.php`, `app/Support/Money.php`, `app/Livewire/InstituteAdmin/ManageFeeStructures.php`, `app/Livewire/InstituteAdmin/ManageFees.php`, `resources/views/institute-admin/fees.blade.php`, `resources/views/institute-admin/fee-structures.blade.php`, `resources/views/livewire/institute-admin/manage-fees.blade.php`, `resources/views/livewire/institute-admin/manage-fee-structures.blade.php` |
| Attendance and monthly reports | `database/migrations/2026_12_19_000006_create_attendances_table.php`, `app/Enums/AttendanceStatus.php`, `app/Models/Attendance.php`, `app/Policies/AttendancePolicy.php`, `app/Livewire/Attendance/DailyAttendance.php`, `app/Livewire/Attendance/MonthlyAttendanceReport.php`, `resources/views/attendance/index.blade.php`, `resources/views/livewire/attendance/daily-attendance.blade.php`, `resources/views/livewire/attendance/monthly-attendance-report.blade.php` |
| Contact form and Super Admin inbox | `app/Livewire/Contact.php`, `resources/views/livewire/contact.blade.php`, `app/Livewire/SuperAdmin/Inquiries.php`, `resources/views/livewire/super-admin/inquiries.blade.php`, `resources/views/super-admin/inquiries.blade.php` |
| Password reset | `app/Livewire/Auth/ForgotPassword.php`, `app/Livewire/Auth/ResetPassword.php`, `resources/views/livewire/auth/forgot-password.blade.php`, `resources/views/livewire/auth/reset-password.blade.php` |
| Staff management | `app/Livewire/InstituteAdmin/ManageStaff.php`, `resources/views/institute-admin/staff.blade.php`, `resources/views/livewire/institute-admin/manage-staff.blade.php` |
| Staff layout and dashboard | `resources/views/layouts/staff.blade.php`, `resources/views/staff/dashboard.blade.php` |
| Reusable Livewire welcome card | `app/Livewire/WorkspaceWelcome.php`, `resources/views/livewire/workspace-welcome.blade.php` |
| Shared and area layouts | `resources/views/layouts/public.blade.php`, `resources/views/layouts/admin.blade.php`, `resources/views/layouts/super-admin.blade.php`, `resources/views/layouts/institute-admin.blade.php` |
| Public pages and admin dashboards | `resources/views/welcome.blade.php`, `resources/views/features.blade.php`, `resources/views/pricing.blade.php`, `resources/views/about.blade.php`, `resources/views/super-admin/dashboard.blade.php`, `resources/views/institute-admin/dashboard.blade.php` |
| Dashboard cards and charts | `resources/views/components/dashboard-stat.blade.php`, `resources/views/components/dashboard-trend.blade.php`, `resources/views/components/dashboard-status.blade.php`, `resources/js/dashboard.js` |
| Reusable form, card, table and modal | `resources/views/components/form-input.blade.php`, `resources/views/components/card.blade.php`, `resources/views/components/table.blade.php`, `resources/views/components/modal.blade.php` |
| Asset entry points and Vite | `resources/css/app.css`, `resources/js/app.js`, `vite.config.js` |
| Isolated SQLite tests | `phpunit.xml`, `tests/TestCase.php`, `tests/Feature/AccessTest.php`, `tests/Feature/DashboardTest.php`, `tests/Feature/PasswordResetTest.php`, `tests/Feature/StaffManagementTest.php`, `tests/Feature/PublicWebsiteTest.php`, `tests/Feature/InstituteManagementTest.php`, `tests/Feature/StudentManagementTest.php`, `tests/Feature/CoursesAndMembershipsTest.php`, `tests/Feature/FeeManagementTest.php`, `tests/Feature/AttendanceManagementTest.php` |

Chart.js is available as `window.Chart` for future dashboards. Bootstrap JavaScript is available as `window.bootstrap`.

## Validation

```powershell
npm run build
php artisan test
```

Tests require an in-memory SQLite database; the base test case refuses to run with another database or environment, including when a cached configuration exists. MySQL should also be migrated and tested on the target environment before deployment.



key rzp_test_nXnlR2vCKCOpCb
scret id   JfjUVywATB16KfVZFrND00NC



