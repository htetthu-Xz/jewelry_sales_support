<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR label · {{ $item->item_code }}</title>
    <style>
        :root { color-scheme: light; font-family: Arial, 'Noto Sans Myanmar', sans-serif; color: #292925; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f8f6f1; }
        .toolbar { display: flex; gap: 16px; align-items: center; padding: 20px; }
        a { color: #61482f; }
        button { border: 0; border-radius: 7px; padding: 10px 16px; color: white; background: #61482f; font: inherit; cursor: pointer; }
        button:focus-visible, a:focus-visible { outline: 2px solid #61482f; outline-offset: 3px; }
        .sheet { padding: 0 20px 20px; }
        .label { display: flex; align-items: center; gap: 4mm; width: 100mm; min-height: 53mm; padding: 5mm; border: 1px solid #918b82; background: white; break-inside: avoid; }
        .label img { display: block; width: 38mm; height: 38mm; flex: none; }
        .details { min-width: 0; overflow-wrap: anywhere; }
        .code { font: bold 12pt Arial, sans-serif; letter-spacing: .02em; }
        .name { margin-top: 2mm; font-size: 9pt; line-height: 1.25; }
        .grade { margin-top: 2mm; font-size: 8pt; color: #504d47; }
        .weight { margin-top: 2mm; font-size: 10pt; }
        @media print { body { background: white; } .toolbar { display: none; } .sheet { padding: 0; } .label { border-color: #292925; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('inventory.show', $item->item_code) }}">← Back to item / ပစ္စည်းသို့ ပြန်ရန်</a>
        <button type="button" onclick="window.print()">Print label / တံဆိပ် ပုံနှိပ်ရန်</button>
    </div>
    <main class="sheet">
        <div class="label" aria-label="QR label for {{ $item->item_code }}">
            <img src="{{ $qrImage }}" alt="QR code for item {{ $item->item_code }}">
            <div class="details">
                <div class="code">{{ $item->item_code }}</div>
                <div class="name">{{ $item->name }}</div>
                <div class="grade">{{ $item->purityGrade->label_en }} · {{ $item->purityGrade->label_my }}</div>
                <div class="weight">{{ $weight['kyattha'] }} / {{ $weight['pae'] }} / {{ $weight['yway'] }}<br><small>kyattha / pae / yway</small></div>
            </div>
        </div>
    </main>
</body>
</html>
