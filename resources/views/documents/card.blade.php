<!doctype html>
<html lang="en">
<head>
    <link rel="icon" href="{{ config('brand.favicon_url', asset(config('brand.favicon'))) }}">
    <meta name="theme-color" content="#325bd4">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ID card - {{ $student->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; color: #17243b; font-family: Arial, sans-serif; background: #edf2f7; }
        .toolbar { max-width: 324px; margin: 0 auto 16px; }
        button { border: 0; border-radius: 6px; padding: 10px 16px; color: white; background: #2456a6; cursor: pointer; }
        .card { width: 85.6mm; height: 54mm; overflow: hidden; background: white; border: 1px solid #b9c9dd; border-radius: 3mm; }
        .heading { height: 15mm; padding: 3mm 4mm; color: white; background: #173c70; }
        .heading strong { display: block; font-size: 13px; overflow-wrap: anywhere; }
        .heading span { font-size: 10px; }
        .body { display: flex; gap: 4mm; padding: 4mm; align-items: center; }
        .photo { width: 23mm; height: 28mm; flex: none; object-fit: cover; background: #e8eef5; border: 1px solid #c9d6e5; }
        .placeholder { display: flex; align-items: center; justify-content: center; color: #53677e; font-size: 10px; }
        .details { min-width: 0; overflow-wrap: anywhere; font-size: 11px; }
        .details strong { display: block; font-size: 15px; margin-bottom: 3mm; }
        @page { size: 85.6mm 54mm; margin: 0; }
        @media print { body { padding: 0; background: white; } .toolbar { display: none; } .card { border-radius: 0; print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Print ID card</button> <small>Choose actual size and enable background graphics.</small></div>
    <main class="card">
        <div class="heading"><strong>{{ $institute->name }}</strong><span>STUDENT / MEMBER ID</span></div>
        <div class="body">
            @if ($hasPhoto)
                <img class="photo" src="{{ route('documents.photo', $student->id) }}" alt="Photo of {{ $student->name }}">
            @else
                <div class="photo placeholder">No photo</div>
            @endif
            <div class="details"><strong>{{ $student->name }}</strong><span>Member ID: {{ $student->id }}</span></div>
        </div>
    </main>
</body>
</html>
