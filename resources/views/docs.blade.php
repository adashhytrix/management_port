@extends('layouts.public', [
    'title' => 'Product Documentation',
    'description' => 'Documentation for InstituteFlow setup, CSV and Excel migration, attendance, fees, reminders, receipts, security, and current limits.',
    'schemaType' => 'TechArticle',
])
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Product documentation</p><h1 class="display-5 fw-bold section-title">Operate the workspace with confidence.</h1><p class="lead text-muted-portal page-intro mb-0">Buyer and operator reference for setup, daily workflows, migration, security, integrations, and roadmap boundaries.</p></div></section>
<section class="section-space bg-white"><div class="container"><div class="docs-grid">
    @foreach ([
        ['person-plus', '1. Create and invite staff', 'Register an institute, set its currency and timezone, then invite staff using a 48-hour single-use link. Staff access is separated from the administrator workspace.'],
        ['file-earmark-arrow-up', '2. Import the student register', 'Prepare CSV, XLS, or XLSX with a name column. Imports validate all rows before insertion; export the active register to CSV or Excel whenever needed.'],
        ['mortarboard', '3. Build courses and batches', 'Define reusable courses, batches, schedules, fee structures, and membership plans, then assign active students.'],
        ['calendar2-check', '4. Mark attendance', 'Search a batch roster by indexed name, email, or phone prefix, record daily status, and review monthly reports.'],
        ['cash-coin', '5. Record fees and payments', 'Assign fee structures, track outstanding balances, record manual payments, and void records with a reason and audit history.'],
        ['whatsapp', '6. Queue reminders', 'Use valid consent records and configured WhatsApp templates. The scheduler attempts eligible due-date reminders within the configured local-day cap.'],
        ['receipt-cutoff', '7. Produce receipts and IDs', 'Download payment receipts as PDFs and print current student ID cards. Receipts are proof of a manually recorded payment, not tax invoices.'],
        ['shield-check', '8. Control access and export', 'Organization scoping protects tenant queries. Staff deactivation removes sessions and reset tokens; operational changes are written to audit logs.'],
    ] as [$icon, $title, $description])
        <article class="card portal-card docs-card p-4"><span class="feature-icon mb-3"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span><h2 class="h5 fw-bold">{{ $title }}</h2><p class="text-muted-portal mb-0">{{ $description }}</p></article>
    @endforeach
</div></div></section>
<section id="email-smtp-setup" class="section-space pt-0"><div class="container"><div class="card portal-card p-4 p-md-5"><p class="eyebrow">Platform setup</p><h2 class="h3 fw-bold">Configure email and SMTP alerts</h2><p class="text-muted-portal mb-0">Set <code>MAIL_MAILER</code>, <code>MAIL_HOST</code>, <code>MAIL_PORT</code>, <code>MAIL_USERNAME</code>, <code>MAIL_PASSWORD</code>, and the sender address in the server <code>.env</code> file. Then run <code>php artisan config:clear</code> and send a password-reset email to verify delivery.</p></div></div></section>
<section class="section-space"><div class="container"><div class="row g-4"><div class="col-lg-6"><div class="card portal-card p-4 p-md-5 h-100"><p class="eyebrow">Current boundaries</p><h2 class="h3 fw-bold">Available now</h2><ul class="docs-list"><li>Admin and staff accounts</li><li>Students, courses, batches, attendance, fees, memberships</li><li>CSV/XLS/XLSX migration and CSV/Excel export</li><li>Manual payment recording, PDF receipts, and student IDs</li><li>Configured WhatsApp fee reminders</li><li>Audit logs and signed operational event outbox</li></ul><a href="{{ route('features') }}">View the full roadmap</a></div></div><div class="col-lg-6"><div class="card portal-card p-4 p-md-5 h-100"><p class="eyebrow">Integration contract</p><h2 class="h3 fw-bold">Webhook-friendly by design</h2><p class="text-muted-portal">Payment, receipt, and WhatsApp state changes enter an idempotent operational outbox. Receivers should verify the HMAC signature, store the idempotency key before processing, and return a 2xx response.</p><ul class="docs-list"><li><code>Idempotency-Key</code> for replay protection</li><li><code>X-Event-Signature</code> using HMAC-SHA256</li><li>Organization and subject IDs in every event</li><li>Pending events remain available after non-2xx delivery</li></ul></div></div></div></div></section>
@endsection
