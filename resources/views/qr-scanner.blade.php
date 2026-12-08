@extends('layouts.app')

@section('title', 'QR Scanner')

@section('content')
<div class="p-4 md:p-8 max-w-2xl mx-auto space-y-6">
    <div>
        <span class="font-label text-xs uppercase tracking-widest text-on-surface-variant font-bold">Fast Usage Logging</span>
        <h3 class="font-headline text-3xl font-extrabold tracking-tight text-primary mt-1">Scan Equipment QR</h3>
        <p class="text-sm text-slate-500 mt-1">Point your camera at an equipment QR tag—or open a QR URL directly with your phone's Camera app.</p>
    </div>

    <div class="bg-surface-container-lowest rounded-2xl p-6 border border-surface-container-high shadow-sm space-y-5">
        <div id="qrReader" class="w-full rounded-xl overflow-hidden bg-slate-900/5 border border-outline-variant/30 min-h-[260px] flex items-center justify-center text-xs text-slate-500">
            Click "Start Camera Scanner" below to scan an item QR code.
        </div>

        <div id="scannerStatusMsg" class="hidden text-xs font-semibold rounded-lg p-3 bg-amber-50 text-amber-900 border border-amber-200"></div>

        <div class="flex flex-wrap gap-3">
            <button type="button" id="startScannerBtn" class="px-5 py-2.5 aurora-gradient text-white text-xs font-bold rounded-lg shadow flex items-center gap-1.5">
                <span class="material-symbols-outlined text-sm">videocam</span>
                Start Camera Scanner
            </button>
            <button type="button" id="stopScannerBtn" class="hidden px-5 py-2.5 bg-surface-container-low border border-outline-variant/50 text-on-surface text-xs font-bold rounded-lg">
                Stop Camera
            </button>
        </div>

        <form id="manualQrTokenForm" class="pt-4 border-t border-outline-variant/20 space-y-2">
            <label for="manualQrInput" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant">Or Paste QR Link / Token</label>
            <div class="flex gap-2">
                <input type="text" id="manualQrInput" required placeholder="Paste QR URL or token..." class="flex-1 bg-surface-container-high border-none rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-primary/20">
                <button type="submit" class="px-5 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold rounded-lg">Open</button>
            </div>
        </form>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const startBtn = document.getElementById('startScannerBtn');
        const stopBtn = document.getElementById('stopScannerBtn');
        const statusEl = document.getElementById('scannerStatusMsg');
        let html5Qr = null;

        function extractTokenAndRedirect(decodedText) {
            const raw = String(decodedText || '').trim();
            if (!raw) return false;

            const match = raw.match(/\/qr\/equipment\/([A-Za-z0-9_-]+)/);
            const token = match ? match[1] : raw;
            if (/^[A-Za-z0-9_-]+$/.test(token)) {
                window.location.href = '/qr/equipment/' + encodeURIComponent(token);
                return true;
            }
            return false;
        }

        function showStatus(msg) {
            statusEl.textContent = msg;
            statusEl.classList.remove('hidden');
        }

        startBtn?.addEventListener('click', async () => {
            if (typeof Html5Qrcode !== 'function') {
                showStatus('Camera scanner library unavailable. You can still scan using your phone camera app or paste the token below.');
                return;
            }

            try {
                html5Qr = new Html5Qrcode('qrReader');
                await html5Qr.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => {
                        if (extractTokenAndRedirect(decodedText) && html5Qr) {
                            html5Qr.stop().catch(() => {});
                        }
                    },
                    () => {}
                );
                startBtn.classList.add('hidden');
                stopBtn.classList.remove('hidden');
                statusEl.classList.add('hidden');
            } catch (err) {
                console.error(err);
                showStatus('Unable to access camera (mobile browsers require HTTPS for in-page camera). You can scan directly with your phone\'s built-in Camera app or paste the QR token below.');
            }
        });

        stopBtn?.addEventListener('click', async () => {
            if (html5Qr) {
                await html5Qr.stop().catch(() => {});
                html5Qr.clear();
            }
            stopBtn.classList.add('hidden');
            startBtn.classList.remove('hidden');
        });

        document.getElementById('manualQrTokenForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const val = document.getElementById('manualQrInput').value;
            if (!extractTokenAndRedirect(val)) {
                showStatus('Invalid QR token or link.');
            }
        });
    });
</script>
@endsection
