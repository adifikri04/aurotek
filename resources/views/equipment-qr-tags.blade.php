<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aurotek — Printable Equipment QR Tags</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}?v=3">
    <link rel="shortcut icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}?v=3">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .qr-tag-card { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen p-6">
    <div class="max-w-6xl mx-auto space-y-6">
        <!-- Toolbar -->
        <div class="no-print bg-white rounded-xl p-4 shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-emerald-950">Equipment QR Tags</h1>
                <p class="text-xs text-slate-500">Print and laminate these QR tags for individual equipment items. Scanning opens the usage logger directly.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if(!$selectedId)
                <form method="GET" action="/equipment-qr-tags" class="flex items-center gap-2">
                    <select name="category" onchange="this.form.submit()" class="border border-slate-300 rounded-md px-3 py-2 text-xs font-semibold">
                        <option value="all" {{ $selectedCategory === 'all' ? 'selected' : '' }}>All Categories</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </form>
                @else
                <a href="/equipment-qr-tags" class="px-3 py-2 border border-slate-300 rounded-md text-xs font-bold text-slate-700 hover:bg-slate-50">Show All Tags</a>
                @endif
                <button type="button" onclick="window.print()" class="px-5 py-2 bg-emerald-900 text-white text-xs font-bold rounded-md hover:bg-emerald-800 shadow-sm">
                    Print QR Tags
                </button>
            </div>
        </div>

        <!-- QR Tag Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($equipment as $eq)
            @php
                $qrUrl = url('/qr/equipment/'.$eq->qr_token);
            @endphp
            <div class="qr-tag-card bg-white border-2 border-emerald-900/20 rounded-xl p-4 flex items-center gap-4 shadow-sm">
                <div class="qr-svg-target shrink-0 p-1.5 bg-white border border-slate-200 rounded-lg" data-qr-url="{{ $qrUrl }}"></div>
                <div class="min-w-0 flex-1 space-y-1">
                    <div class="text-[10px] font-black uppercase tracking-widest text-emerald-700">AUROTEK • #EQ-{{ $eq->equipment_id }}</div>
                    <div class="font-bold text-sm text-slate-900 leading-tight">{{ $eq->name }}</div>
                    <div class="text-[11px] text-slate-500">{{ $eq->category }}</div>
                    @if($eq->serial_number)
                    <div class="text-[11px] font-mono font-bold text-slate-700">Siri: {{ $eq->serial_number }}</div>
                    @endif
                    @if($eq->size)
                    <div class="text-[11px] font-bold text-emerald-800">Size: {{ $eq->size }}</div>
                    @endif
                    <div class="text-[10px] text-slate-400">{{ $eq->geographical_area }}</div>
                </div>
            </div>
            @empty
            <div class="col-span-full bg-white rounded-xl p-8 text-center text-slate-500 text-sm">
                No equipment found for this selection.
            </div>
            @endforelse
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof qrcode !== 'function') return;
            document.querySelectorAll('.qr-svg-target').forEach(el => {
                const url = el.getAttribute('data-qr-url');
                if (!url) return;
                const qr = qrcode(0, 'M');
                qr.addData(url);
                qr.make();
                el.innerHTML = qr.createSvgTag(3, 1);
            });
        });
    </script>
</body>
</html>
