<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="{{ config('brand.favicon_url', asset(config('brand.favicon'))) }}">
    <meta name="theme-color" content="#325bd4">
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #17243b; font-size: 11px; }
        h1 { font-size: 22px; margin-bottom: 4px; }
        h2 { font-size: 15px; margin: 0 0 8px; }
        .muted { color: #53677e; }
        .void { margin: 18px 0; padding: 10px; border: 2px solid #b42318; color: #b42318; font-size: 19px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 9px; border-bottom: 1px solid #d5dfeb; text-align: left; vertical-align: top; }
        th { width: 35%; background: #f3f6fa; }
        .amount { font-size: 15px; font-weight: bold; }
        .note { margin-top: 24px; font-size: 9px; color: #53677e; }
    </style>
</head>
<body>
    <h2>{{ $institute->name }}</h2>
    @if ($institute->address)<div class="muted">{{ $institute->address }}</div>@endif
    @if ($institute->contact_email)<div class="muted">{{ $institute->contact_email }}</div>@endif
    <h1>Payment receipt</h1>
    <div class="muted">Receipt / payment #{{ $payment->id }}</div>
    @if ($payment->voided_at || $fee->voided_at)
        <div class="void">VOID - NOT A VALID PAYMENT</div>
    @endif
    <table>
        <tr><th>Student / member</th><td>{{ $student->name }} (ID {{ $student->id }})@if ($student->trashed()) - deleted record @endif</td></tr>
        <tr><th>Fee</th><td>{{ $fee->fee_name }} (assignment #{{ $fee->id }})</td></tr>
        <tr><th>Payment date</th><td>{{ $payment->paid_on->format('Y-m-d') }}</td></tr>
        <tr><th>Amount received</th><td class="amount">{{ $fee->currency }} {{ \App\Support\Money::format($payment->amount_cents) }}</td></tr>
        <tr><th>Method</th><td>{{ ucfirst(str_replace('_', ' ', $payment->method)) }}</td></tr>
        @if ($payment->reference)<tr><th>Reference</th><td>{{ $payment->reference }}</td></tr>@endif
        <tr><th>Recorded by</th><td>{{ $payment->creator->displayName() }} on {{ $payment->created_at->copy()->timezone($timezone)->format('Y-m-d H:i T') }}</td></tr>
        @if ($payment->voided_at)
            <tr><th>Voided by</th><td>{{ $payment->voider->displayName() }} on {{ $payment->voided_at->copy()->timezone($timezone)->format('Y-m-d H:i T') }}<br>{{ $payment->void_reason }}</td></tr>
        @endif
    </table>
    <p class="note">This records a manually entered payment; the application does not transfer funds. Names and status reflect the record when this document was generated. A previously downloaded copy does not update after a void.</p>
</body>
</html>
