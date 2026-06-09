@extends('layouts.app')

@section('title', 'Terminal Presensi Wajah')
@section('page_name', 'Terminal Presensi Wajah')

@section('styles')
<style>
    /* Guide ring - scanning (idle, no face) */
    @keyframes guide-pulse {
        0%, 100% { border-color: rgba(99, 102, 241, 0.4); box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.2); }
        50% { border-color: rgba(99, 102, 241, 0.9); box-shadow: 0 0 20px 4px rgba(99, 102, 241, 0.4); }
    }
    /* Guide ring - face detected (green glow) */
    @keyframes face-found-pulse {
        0%, 100% { border-color: rgba(16, 185, 129, 0.6); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.3); }
        50% { border-color: rgba(16, 185, 129, 1.0); box-shadow: 0 0 28px 6px rgba(16, 185, 129, 0.5); }
    }
    .guide-ring {
        animation: guide-pulse 2s infinite ease-in-out;
        transition: border-color 0.3s ease;
    }
    .guide-ring.face-detected {
        animation: face-found-pulse 1s infinite ease-in-out;
    }
    /* Mirror video feed */
    #webcam-video {
        transform: scaleX(-1);
    }
    /* Face status indicator */
    #face-status-badge {
        transition: all 0.25s ease;
    }
    /* Scanning line animation */
    @keyframes scan-line {
        0%   { top: 0%; opacity: 0.8; }
        100% { top: 100%; opacity: 0; }
    }
    .scan-line {
        position: absolute;
        left: 0; right: 0;
        height: 2px;
        background: linear-gradient(90deg, transparent, rgba(99,102,241,0.8), transparent);
        animation: scan-line 1.8s linear infinite;
        pointer-events: none;
    }
</style>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left/Middle Panel: Camera Feed & Guides -->
    <div class="lg:col-span-2 flex flex-col gap-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl relative overflow-hidden flex flex-col items-center">
            
            <!-- Class Selector Controls -->
            <div class="w-full mb-6 flex flex-col sm:flex-row items-center gap-4 border-b border-slate-800 pb-6">
                <div class="w-full sm:w-1/2">
                    <label for="class-select" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Kelas Absensi</label>
                    <select id="class-select" class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                        <option value="">Memuat kelas...</option>
                    </select>
                </div>
                <div class="w-full sm:w-1/2 flex justify-end gap-2 pt-6 sm:pt-0">
                    <button id="start-cam-btn" onclick="startCamera()" class="px-5 py-3 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-sm rounded-xl flex items-center gap-2 shadow-lg shadow-brand-500/15 transition-all">
                        <i data-lucide="play" class="w-4 h-4"></i>
                        <span>Aktifkan Kamera</span>
                    </button>
                    <button id="stop-cam-btn" onclick="stopCamera()" class="hidden px-5 py-3 bg-slate-850 hover:bg-slate-800 text-slate-300 font-bold text-sm rounded-xl flex items-center gap-2 border border-slate-800 transition-all">
                        <i data-lucide="square" class="w-4 h-4"></i>
                        <span>Matikan Kamera</span>
                    </button>
                </div>
            </div>

            <!-- Video Camera Container Box -->
            <div class="relative w-full aspect-video max-w-2xl bg-slate-950 border border-slate-800 rounded-2xl overflow-hidden flex items-center justify-center">
                
                <!-- Video Element -->
                <video id="webcam-video" autoplay playsinline muted class="w-full h-full object-cover hidden"></video>

                <!-- Guides Overlays (Active during scanning) -->
                <div id="camera-overlay" class="absolute inset-0 flex items-center justify-center pointer-events-none hidden">
                    <!-- Animated scan line -->
                    <div class="scan-line"></div>
                    <!-- Guide Ring (Face Positioning) -->
                    <div id="guide-ring-wrapper" class="relative flex flex-col items-center justify-center gap-2">
                        <!-- Status badge ABOVE the ring -->
                        <span id="face-status-badge" class="text-xs font-bold text-brand-400 bg-slate-950/80 px-3 py-1 rounded-full border border-brand-500/20 shadow-md mb-2">Posisikan Wajah Di Sini</span>
                        <div id="guide-ring" class="w-72 h-72 rounded-full border-4 border-dashed guide-ring"></div>
                    </div>
                    <!-- Corner brackets -->
                    <div class="absolute top-4 left-4 w-8 h-8 border-t-2 border-l-2 border-indigo-400/60 rounded-tl-md"></div>
                    <div class="absolute top-4 right-4 w-8 h-8 border-t-2 border-r-2 border-indigo-400/60 rounded-tr-md"></div>
                    <div class="absolute bottom-4 left-4 w-8 h-8 border-b-2 border-l-2 border-indigo-400/60 rounded-bl-md"></div>
                    <div class="absolute bottom-4 right-4 w-8 h-8 border-b-2 border-r-2 border-indigo-400/60 rounded-br-md"></div>
                </div>

                <!-- Camera Offline/Loading State -->
                <div id="camera-placeholder" class="flex flex-col items-center justify-center text-slate-500 py-20 px-6">
                    <div class="p-4 bg-slate-900 border border-slate-850 rounded-2xl mb-4 text-slate-400">
                        <i data-lucide="video-off" class="w-10 h-10"></i>
                    </div>
                    <p class="font-bold text-white mb-1">Kamera Belum Aktif</p>
                    <p class="text-xs text-slate-400 text-center max-w-sm">Pilih kelas di atas lalu klik "Aktifkan Kamera" untuk memulai absensi biometrik wajah.</p>
                </div>

                <!-- Success Screen Overlay -->
                <div id="status-success-overlay" class="absolute inset-0 bg-emerald-950/95 flex flex-col items-center justify-center text-center p-6 hidden">
                    <div class="w-20 h-20 bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-full flex items-center justify-center mb-6 shadow-lg shadow-emerald-500/10 scale-95 animate-pulse">
                        <i data-lucide="check-circle" class="w-12 h-12"></i>
                    </div>
                    <h2 class="text-2xl font-extrabold text-white tracking-wide">ABSENSI BERHASIL!</h2>
                    <h3 class="text-3xl font-black text-emerald-300 mt-2" id="success-student-name">Nama Siswa</h3>
                    <p class="text-sm text-slate-200 mt-3 font-semibold" id="success-api-msg">Kehadiran dicatat tepat waktu.</p>
                    
                    <div class="mt-8 flex items-center gap-2 text-xs text-emerald-400/80 bg-emerald-900/40 px-4 py-2 rounded-xl border border-emerald-500/20">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 animate-spin"></i>
                        <span>Mereset pemindai dalam <span id="success-reset-counter" class="font-bold">4</span> detik...</span>
                    </div>
                </div>

                <!-- Already Checked In Screen Overlay -->
                <div id="status-warning-overlay" class="absolute inset-0 bg-amber-950/95 flex flex-col items-center justify-center text-center p-6 hidden">
                    <div class="w-20 h-20 bg-amber-500/10 text-amber-400 border border-amber-500/20 rounded-full flex items-center justify-center mb-6 shadow-lg shadow-amber-500/10">
                        <i data-lucide="alert-triangle" class="w-12 h-12"></i>
                    </div>
                    <h2 class="text-2xl font-extrabold text-white tracking-wide">SUDAH PRESENSI</h2>
                    <h3 class="text-2xl font-black text-amber-300 mt-2" id="warning-student-name">Nama Siswa</h3>
                    <p class="text-sm text-slate-200 mt-3 font-semibold" id="warning-api-msg">Siswa sudah terabsen hari ini.</p>
                    
                    <div class="mt-8 flex items-center gap-2 text-xs text-amber-400/80 bg-amber-900/40 px-4 py-2 rounded-xl border border-amber-500/20">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 animate-spin"></i>
                        <span>Mereset pemindai dalam <span id="warning-reset-counter" class="font-bold">4</span> detik...</span>
                    </div>
                </div>

                <!-- Unregistered Screen Overlay -->
                <div id="status-error-overlay" class="absolute inset-0 bg-red-950/95 flex flex-col items-center justify-center text-center p-6 hidden">
                    <div class="w-20 h-20 bg-red-500/10 text-red-400 border border-red-500/20 rounded-full flex items-center justify-center mb-6 shadow-lg shadow-red-500/10">
                        <i data-lucide="x-circle" class="w-12 h-12"></i>
                    </div>
                    <h2 class="text-2xl font-extrabold text-white tracking-wide">WAJAH TIDAK TERDAFTAR</h2>
                    <p class="text-sm text-slate-200 mt-3 font-semibold max-w-md">Data wajah tidak ditemukan di kelas ini. Silakan hubungi Administrator untuk mendaftarkan wajah Anda.</p>
                    
                    <div class="mt-8 flex items-center gap-2 text-xs text-red-400/80 bg-red-900/40 px-4 py-2 rounded-xl border border-red-500/20">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 animate-spin"></i>
                        <span>Mereset pemindai dalam <span id="error-reset-counter" class="font-bold">4</span> detik...</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Right Panel: Challenge Statuses & Debugging -->
    <div class="lg:col-span-1 flex flex-col gap-6">
        
        <!-- Biometric Challenges card -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl">
            <h3 class="text-base font-bold text-white mb-1">Status Deteksi Biometrik</h3>
            <p class="text-xs text-slate-400 mb-6">Penuhi 3 tantangan liveness di bawah secara berurutan.</p>

            <div class="space-y-4">
                <!-- Challenge 1: Blink -->
                <div id="challenge-blink" class="flex items-center justify-between p-4 bg-slate-950 border border-slate-800/80 rounded-xl transition-all">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-slate-900 rounded-lg text-slate-500 status-icon">
                            <i data-lucide="eye" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-200">1. Kedipkan Mata</p>
                            <p class="text-[10px] text-slate-500 font-medium">Buka dan tutup mata Anda</p>
                        </div>
                    </div>
                    <div class="status-badge px-3 py-1 text-[10px] font-bold tracking-wider uppercase bg-slate-900 text-slate-500 rounded-lg border border-slate-800">
                        BELUM
                    </div>
                </div>

                <!-- Challenge 2: Head Movement -->
                <div id="challenge-head" class="flex items-center justify-between p-4 bg-slate-950 border border-slate-800/80 rounded-xl transition-all">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-slate-900 rounded-lg text-slate-500 status-icon">
                            <i data-lucide="smile" class="w-5 h-5"></i> <!-- Placeholder / icon -->
                            <i data-lucide="move" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-200">2. Tengok Kiri / Kanan</p>
                            <p class="text-[10px] text-slate-500 font-medium">Gelengkan atau anggukkan kepala</p>
                        </div>
                    </div>
                    <div class="status-badge px-3 py-1 text-[10px] font-bold tracking-wider uppercase bg-slate-900 text-slate-500 rounded-lg border border-slate-800">
                        BELUM
                    </div>
                </div>

                <!-- Challenge 3: Smile -->
                <div id="challenge-smile" class="flex items-center justify-between p-4 bg-slate-950 border border-slate-800/80 rounded-xl transition-all">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-slate-900 rounded-lg text-slate-500 status-icon">
                            <i data-lucide="laugh" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-200">3. Berikan Senyuman</p>
                            <p class="text-[10px] text-slate-500 font-medium">Tersenyumlah ke arah kamera</p>
                        </div>
                    </div>
                    <div class="status-badge px-3 py-1 text-[10px] font-bold tracking-wider uppercase bg-slate-900 text-slate-500 rounded-lg border border-slate-800">
                        BELUM
                    </div>
                </div>
            </div>

            <!-- Helper prompt bottom -->
            <div class="mt-6 p-4 rounded-2xl bg-brand-500/5 border border-brand-500/10 text-brand-400 text-xs font-semibold flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 shrink-0"></i>
                <p id="scanner-instruction-text" class="leading-relaxed">Silakan posisikan wajah Anda tegak lurus di depan kamera untuk memulai.</p>
            </div>
        </div>

        <!-- Live Sensor Metrics Debug Panel -->
        <div id="debug-panel" class="bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-xl hidden">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3 flex items-center gap-2">
                <i data-lucide="activity" class="w-4 h-4 text-brand-400"></i>
                <span>Sensor Biometrik Real-time</span>
            </h4>
            <div class="space-y-2.5">
                <!-- EAR -->
                <div>
                    <div class="flex justify-between text-[10px] font-bold mb-1">
                        <span class="text-slate-400">Kedipan (EAR)</span>
                        <span id="debug-ear" class="text-brand-300 font-mono">-</span>
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-1.5">
                        <div id="debug-ear-bar" class="bg-brand-500 h-1.5 rounded-full transition-all" style="width: 0%"></div>
                    </div>
                    <p class="text-[9px] text-slate-600 mt-0.5">Threshold: &lt; 0.25 → kedipan terdeteksi</p>
                </div>
                <!-- Smile Ratio -->
                <div>
                    <div class="flex justify-between text-[10px] font-bold mb-1">
                        <span class="text-slate-400">Senyuman</span>
                        <span id="debug-smile" class="text-emerald-300 font-mono">-</span>
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-1.5">
                        <div id="debug-smile-bar" class="bg-emerald-500 h-1.5 rounded-full transition-all" style="width: 0%"></div>
                    </div>
                    <p class="text-[9px] text-slate-600 mt-0.5">Threshold: &gt; 0.30 → senyuman terdeteksi</p>
                </div>
                <!-- Yaw -->
                <div>
                    <div class="flex justify-between text-[10px] font-bold mb-1">
                        <span class="text-slate-400">Yaw (Kiri/Kanan)</span>
                        <span id="debug-yaw" class="text-amber-300 font-mono">-</span>
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-1.5">
                        <div id="debug-yaw-bar" class="bg-amber-500 h-1.5 rounded-full transition-all" style="width: 50%"></div>
                    </div>
                    <p class="text-[9px] text-slate-600 mt-0.5">Threshold: |yaw| &gt; 10° → gerakan terdeteksi</p>
                </div>
                <!-- Pitch -->
                <div>
                    <div class="flex justify-between text-[10px] font-bold mb-1">
                        <span class="text-slate-400">Pitch (Atas/Bawah)</span>
                        <span id="debug-pitch" class="text-purple-300 font-mono">-</span>
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-1.5">
                        <div id="debug-pitch-bar" class="bg-purple-500 h-1.5 rounded-full transition-all" style="width: 50%"></div>
                    </div>
                    <p class="text-[9px] text-slate-600 mt-0.5">Threshold: |pitch| &gt; 10° → gerakan terdeteksi</p>
                </div>
            </div>
        </div>
        
    </div>

</div>
@endsection

@section('scripts')
<script>
    let videoStream = null;
    let scanInterval = null;
    let isProcessing = false;
    let classesMap = {};
    let aiEngineUrl = 'http://127.0.0.1:8001';
    let consecutiveErrors = 0;

    // Challenges state variables
    let blinkDetected = false;
    let headTurnDetected = false;
    let smileDetected = false;
    let livenessCompleted = false;

    // Load classes on page load
    async function loadClasses() {
        try {
            const res = await apiRequest('/classes');
            if (res && res.data) {
                const select = document.getElementById('class-select');
                select.innerHTML = '<option value="">-- Pilih Kelas Absensi --</option>';
                res.data.forEach(c => {
                    classesMap[c.id] = c.nama_kelas;
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.nama_kelas;
                    select.appendChild(opt);
                });
            }
        } catch (e) {
            console.error('Failed to load classes', e);
        }
    }

    // Probe AI engine health and determine correct port
    async function probeAiEngine() {
        const candidates = ['http://127.0.0.1:8001', 'http://127.0.0.1:8000'];
        for (const url of candidates) {
            try {
                const r = await fetch(`${url}/health`, { signal: AbortSignal.timeout(2000) });
                if (r.ok) { aiEngineUrl = url; console.log('AI Engine:', url); return true; }
            } catch (_) {}
        }
        console.warn('AI Engine not reachable on default ports.');
        return false;
    }

    // Initialize Camera
    async function startCamera() {
        const classSelect = document.getElementById('class-select');
        if (!classSelect.value) {
            showToast('Pilih kelas terlebih dahulu sebelum mengaktifkan kamera.', 'error');
            return;
        }

        const video = document.getElementById('webcam-video');
        const placeholder = document.getElementById('camera-placeholder');
        const overlay = document.getElementById('camera-overlay');

        try {
            videoStream = await navigator.mediaDevices.getUserMedia({
                video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
                audio: false
            });

            video.srcObject = videoStream;
            video.classList.remove('hidden');
            placeholder.classList.add('hidden');
            overlay.classList.remove('hidden');
            document.getElementById('debug-panel').classList.remove('hidden');
            lucide.createIcons();
            
            document.getElementById('start-cam-btn').classList.add('hidden');
            document.getElementById('stop-cam-btn').classList.remove('hidden');

            // Probe AI engine port before scanning
            await probeAiEngine();

            // Reset challenges state
            resetChallenges();

            // Wait for video to be truly ready, then start scan
            video.addEventListener('loadeddata', () => {
                startScanningLoop();
            }, { once: true });
            // Fallback if event already fired
            if (video.readyState >= 3) startScanningLoop();
        } catch (err) {
            showToast('Gagal mengakses kamera. Pastikan Anda mengizinkan akses kamera.', 'error');
            console.error(err);
        }
    }

    // Stop Camera
    function stopCamera() {
        const video = document.getElementById('webcam-video');
        const placeholder = document.getElementById('camera-placeholder');
        const overlay = document.getElementById('camera-overlay');

        // Stop interval
        if (scanInterval) {
            clearInterval(scanInterval);
            scanInterval = null;
        }

        // Stop stream
        if (videoStream) {
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }

        video.srcObject = null;
        video.classList.add('hidden');
        placeholder.classList.remove('hidden');
        overlay.classList.add('hidden');
        document.getElementById('debug-panel').classList.add('hidden');

        document.getElementById('start-cam-btn').classList.remove('hidden');
        document.getElementById('stop-cam-btn').classList.add('hidden');
        
        isProcessing = false;
        consecutiveErrors = 0;
        resetChallenges();
    }

    // Reset challenges statuses
    function resetChallenges() {
        blinkDetected = false;
        headTurnDetected = false;
        smileDetected = false;
        livenessCompleted = false;

        updateChallengeUI('blink', false, 'BELUM');
        updateChallengeUI('head', false, 'BELUM');
        updateChallengeUI('smile', false, 'BELUM');
        setFaceDetectedRing(false);
        
        document.getElementById('scanner-instruction-text').textContent = 'Silakan posisikan wajah Anda tegak lurus di depan kamera untuk memulai.';
    }

    // Toggle guide ring green (face found) or indigo (scanning)
    function setFaceDetectedRing(detected) {
        const ring = document.getElementById('guide-ring');
        const badge = document.getElementById('face-status-badge');
        if (!ring || !badge) return;
        if (detected) {
            ring.classList.add('face-detected');
            badge.textContent = '✓ Wajah Terdeteksi';
            badge.className = 'text-xs font-bold text-emerald-400 bg-slate-950/80 px-3 py-1 rounded-full border border-emerald-500/40 shadow-md';
        } else {
            ring.classList.remove('face-detected');
            badge.textContent = 'Posisikan Wajah Di Sini';
            badge.className = 'text-xs font-bold text-brand-400 bg-slate-950/80 px-3 py-1 rounded-full border border-brand-500/20 shadow-md';
        }
    }

    // Update challenge UI card
    function updateChallengeUI(id, isDone, label = '') {
        const card = document.getElementById(`challenge-${id}`);
        const badge = card.querySelector('.status-badge');
        const iconContainer = card.querySelector('.status-icon');

        if (isDone) {
            card.classList.remove('bg-slate-950', 'border-slate-800/80');
            card.classList.add('bg-emerald-950/40', 'border-emerald-500/20');
            
            iconContainer.classList.remove('text-slate-500');
            iconContainer.classList.add('text-emerald-400');
            
            badge.textContent = 'OK ✅';
            badge.className = 'status-badge px-3 py-1 text-[10px] font-bold tracking-wider bg-emerald-500/20 text-emerald-400 rounded-lg border border-emerald-500/30';
        } else {
            card.className = 'flex items-center justify-between p-4 bg-slate-950 border border-slate-800/80 rounded-xl transition-all';
            
            iconContainer.className = 'p-2 bg-slate-900 rounded-lg text-slate-500 status-icon';
            
            badge.textContent = label || 'BELUM';
            badge.className = 'status-badge px-3 py-1 text-[10px] font-bold tracking-wider uppercase bg-slate-900 text-slate-500 rounded-lg border border-slate-800';
        }
    }

    // Capture frame and send to Liveness API
    function startScanningLoop() {
        if (scanInterval) clearInterval(scanInterval);
        consecutiveErrors = 0;

        // Canvas reused across frames to avoid GC pressure
        const canvas = document.createElement('canvas');
        canvas.width = 320;
        canvas.height = 240;
        const ctx = canvas.getContext('2d');

        // Scan every 150ms (~6-7 fps) — responsive without overwhelming the AI engine
        scanInterval = setInterval(async () => {
            if (isProcessing || livenessCompleted) return;

            const video = document.getElementById('webcam-video');
            if (!video || video.readyState < 2) return;

            isProcessing = true;

            // Draw mirrored image (un-mirror what CSS applied, so AI sees the real face)
            ctx.save();
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            ctx.restore();
            
            // JPEG quality 0.72 — good enough for landmark detection
            const b64Frame = canvas.toDataURL('image/jpeg', 0.72);

            try {
                const aiRes = await fetch(`${aiEngineUrl}/liveness-check`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ image_base64: b64Frame }),
                    signal: AbortSignal.timeout(3000)   // 3 s timeout per frame
                });

                if (!aiRes.ok) throw new Error(`HTTP ${aiRes.status}`);
                const res = await aiRes.json();
                consecutiveErrors = 0;

                if (res && res.status === 'success' && res.data) {
                    const metrics = res.data;

                    // ── Check if face is inside the guide ring ────────────────────
                    const faceInRing = metrics.face_detected && isFaceInsideRing(metrics, video);

                    // Update ring visual based on face-in-ring status
                    setFaceDetectedRing(faceInRing);

                    if (faceInRing) {
                        // ── Challenge 1: Blink (EAR < 0.22) ──────────────────────
                        if (!blinkDetected) {
                            document.getElementById('scanner-instruction-text').textContent = 'Tantangan 1: Silakan Kedipkan Mata Anda.';
                            if (typeof metrics.ear === 'number' && metrics.ear < 0.22) {
                                blinkDetected = true;
                                updateChallengeUI('blink', true);
                                showToast('Kedipan terdeteksi! 👁️', 'success', 2000);
                            }
                        }
                        // ── Challenge 2: Head Turn (yaw > 10° or pitch > 12°) ─────
                        else if (!headTurnDetected) {
                            document.getElementById('scanner-instruction-text').textContent = 'Tantangan 2: Silakan tengok kepala ke Kiri atau Kanan.';
                            if (typeof metrics.yaw === 'number' && (Math.abs(metrics.yaw) > 10.0 || Math.abs(metrics.pitch) > 12.0)) {
                                headTurnDetected = true;
                                updateChallengeUI('head', true);
                                showToast('Gerakan kepala terdeteksi! 🙂', 'success', 2000);
                            }
                        }
                        // ── Challenge 3: Smile (smile_ratio > 0.28) ───────────────
                        else if (!smileDetected) {
                            document.getElementById('scanner-instruction-text').textContent = 'Tantangan 3: Silakan berikan senyuman manis Anda.';
                            if (typeof metrics.smile_ratio === 'number' && metrics.smile_ratio > 0.28) {
                                smileDetected = true;
                                updateChallengeUI('smile', true);
                                showToast('Senyuman terdeteksi! 😊', 'success', 2000);
                            }
                        }

                        // ── All challenges done → run recognition ─────────────────
                        if (blinkDetected && headTurnDetected && smileDetected && !livenessCompleted) {
                            livenessCompleted = true;
                            document.getElementById('scanner-instruction-text').textContent = 'Verifikasi liveness berhasil! Mengidentifikasi wajah...';
                            
                            // High quality frame for face recognition
                            const fullCanvas = document.createElement('canvas');
                            fullCanvas.width = 640;
                            fullCanvas.height = 480;
                            const fullCtx = fullCanvas.getContext('2d');
                            fullCtx.save();
                            fullCtx.translate(fullCanvas.width, 0);
                            fullCtx.scale(-1, 1);
                            fullCtx.drawImage(video, 0, 0, fullCanvas.width, fullCanvas.height);
                            fullCtx.restore();
                            const finalB64Frame = fullCanvas.toDataURL('image/jpeg', 0.92);

                            await runFaceRecognition(finalB64Frame);
                        }
                    } else {
                        // Face not in ring or not detected at all
                        setFaceDetectedRing(false);
                        if (!metrics.face_detected) {
                            const msg = (metrics.message) ? metrics.message : 'Posisikan wajah Anda agar terlihat jelas di kamera.';
                            document.getElementById('scanner-instruction-text').textContent = msg;
                        } else {
                            // Face detected but outside ring
                            document.getElementById('scanner-instruction-text').textContent = 'Masukkan wajah Anda ke dalam lingkaran pemindai.';
                        }
                    }

                    // Always refresh debug panel
                    updateDebugPanel(metrics);
                }
            } catch (err) {
                consecutiveErrors++;
                if (consecutiveErrors === 3) {
                    showToast('AI Engine tidak merespon. Pastikan server berjalan di port 8001.', 'error', 5000);
                }
                console.error('Liveness request failed:', err.message);
            } finally {
                isProcessing = false;
            }
        }, 150);
    }

    /**
     * Check whether the detected face bounding box centre is inside the guide ring.
     * Uses the normalised face_bbox returned by the AI (values 0–1 relative to frame).
     * Falls back to a centre-proximity heuristic when bbox is unavailable.
     */
    function isFaceInsideRing(metrics, videoEl) {
        if (!metrics || !metrics.face_detected) return false;

        const ring = document.getElementById('guide-ring');
        const videoWrapper = videoEl ? videoEl.parentElement : null;
        if (!ring || !videoWrapper) return true; // fallback: allow if DOM not ready

        const ringRect = ring.getBoundingClientRect();
        const videoRect = videoEl.getBoundingClientRect();

        // Ring centre in video-relative coordinates (pixels)
        const ringCx = ringRect.left + ringRect.width / 2 - videoRect.left;
        const ringCy = ringRect.top + ringRect.height / 2 - videoRect.top;
        const ringRadius = ringRect.width / 2;

        const vidW = videoRect.width  || videoEl.videoWidth  || 640;
        const vidH = videoRect.height || videoEl.videoHeight || 480;

        // If the AI sends a face bounding box (normalised 0-1)
        if (metrics.face_bbox && metrics.face_bbox.length === 4) {
            // face_bbox: [x1, y1, x2, y2] normalised — mirror on x because video is flipped
            const [nx1, ny1, nx2, ny2] = metrics.face_bbox;
            const mx1 = 1 - nx2; // mirror
            const mx2 = 1 - nx1;
            const faceCx = ((mx1 + mx2) / 2) * vidW;
            const faceCy = ((ny1 + ny2) / 2) * vidH;

            // Face bounding box half-dimensions in pixels
            const faceHalfW = ((mx2 - mx1) / 2) * vidW;
            const faceHalfH = ((ny2 - ny1) / 2) * vidH;

            // Consider face "inside" when its centre and most of its area is inside ring
            const distCx = Math.abs(faceCx - ringCx);
            const distCy = Math.abs(faceCy - ringCy);
            const inX = distCx + faceHalfW * 0.6 < ringRadius;
            const inY = distCy + faceHalfH * 0.6 < ringRadius;
            return inX && inY;
        }

        // Fallback: use normalised face_center if available
        if (metrics.face_center && metrics.face_center.length === 2) {
            const [ncx, ncy] = metrics.face_center;
            const mcx = (1 - ncx) * vidW; // mirror
            const mcy = ncy * vidH;
            const dist = Math.sqrt(Math.pow(mcx - ringCx, 2) + Math.pow(mcy - ringCy, 2));
            return dist < ringRadius * 0.85;
        }

        // Ultimate fallback: assume face is centred enough (legacy behaviour)
        return true;
    }

    // Update debug sensor metrics panel
    function updateDebugPanel(metrics) {
        if (!metrics) {
            document.getElementById('debug-ear').textContent = '-';
            document.getElementById('debug-smile').textContent = '-';
            document.getElementById('debug-yaw').textContent = '-';
            document.getElementById('debug-pitch').textContent = '-';
            return;
        }

        const ear = (metrics.ear || 0).toFixed(3);
        const smile = (metrics.smile_ratio || 0).toFixed(3);
        const yaw = (metrics.yaw || 0).toFixed(1);
        const pitch = (metrics.pitch || 0).toFixed(1);

        document.getElementById('debug-ear').textContent = ear;
        document.getElementById('debug-smile').textContent = smile;
        document.getElementById('debug-yaw').textContent = `${yaw}°`;
        document.getElementById('debug-pitch').textContent = `${pitch}°`;

        // Update progress bars - EAR: 0 to 0.4 scale, invert so closed eye = full bar
        const earPct = Math.max(0, Math.min(100, (1 - (metrics.ear / 0.4)) * 100));
        document.getElementById('debug-ear-bar').style.width = earPct + '%';

        // Smile: 0.20 to 0.50 scale
        const smilePct = Math.max(0, Math.min(100, ((metrics.smile_ratio - 0.20) / 0.30) * 100));
        document.getElementById('debug-smile-bar').style.width = smilePct + '%';

        // Yaw: -45 to +45 range, centered bar
        const yawPct = Math.max(0, Math.min(100, (Math.abs(metrics.yaw) / 45) * 100));
        document.getElementById('debug-yaw-bar').style.width = yawPct + '%';

        // Pitch: -45 to +45 range
        const pitchPct = Math.max(0, Math.min(100, (Math.abs(metrics.pitch) / 45) * 100));
        document.getElementById('debug-pitch-bar').style.width = pitchPct + '%';
    }

    // Post to Face Recognition API and attendance record
    async function runFaceRecognition(b64Frame) {
        const classId = document.getElementById('class-select').value;
        
        try {
            const res = await apiRequest('/face/recognize', {
                method: 'POST',
                body: JSON.stringify({
                    class_id: classId,
                    photo: b64Frame
                })
            });

            if (res && res.status === 'success' && res.match_found) {
                const studentId = res.student_id;
                const score = res.similarity_score;
                const studentName = res.student_name;

                try {
                    // Save attendance entry in database
                    const attRes = await apiRequest('/attendance/checkin', {
                        method: 'POST',
                        body: JSON.stringify({
                            student_id: studentId,
                            liveness_score: 1.0,
                            similarity_score: score
                        })
                    });

                    if (attRes && attRes.status === 'success') {
                        // Trigger success sound or chimes
                        playSuccessAlert();
                        
                        // Show success screen overlay
                        // Gunakan nama dari response API, fallback ke studentName dari face recognition
                        const displayName = attRes?.data?.student?.nama_lengkap || studentName || 'Siswa';
                        document.getElementById('success-student-name').textContent = displayName;
                        document.getElementById('success-api-msg').textContent = attRes.message || 'Kehadiran berhasil dicatat.';
                        
                        showOverlay('success');
                        startOverlayCountdown('success', 4);
                    } else {
                        const errorMsg = (attRes && attRes.message) ? attRes.message : 'Terjadi kesalahan sistem';
                        showToast('Gagal mencatat absensi: ' + errorMsg, 'error');
                        resetAfterDelay(4000);
                    }
                } catch (checkinErr) {
                    console.warn('Checkin error:', checkinErr);
                    
                    const errMsg = checkinErr.message || '';
                    
                    // Jika error berasal dari API (toastShown=true oleh apiRequest), berarti checkin GAGAL
                    if (checkinErr.toastShown) {
                        // Cek apakah error karena sudah absen masuk hari ini
                        if (errMsg.toLowerCase().includes('sudah melakukan presensi') || 
                            errMsg.toLowerCase().includes('sudah absen') || 
                            errMsg.toLowerCase().includes('sudah terabsen') ||
                            errMsg.toLowerCase().includes('sudah mencatat')) {
                            
                            document.getElementById('warning-student-name').textContent = studentName || 'Siswa';
                            document.getElementById('warning-api-msg').textContent = errMsg;
                            showOverlay('warning');
                            startOverlayCountdown('warning', 4);
                        } else {
                            // Error validasi/server lain — toast sudah tampil dari apiRequest
                            resetAfterDelay(4000);
                        }
                    } else {
                        // Error JavaScript runtime (bukan dari API), kemungkinan checkin SUDAH BERHASIL
                        // tapi ada bug di kode tampilan. Tampilkan success overlay dengan fallback.
                        console.error('JS runtime error after successful checkin:', checkinErr);
                        playSuccessAlert();
                        document.getElementById('success-student-name').textContent = studentName || 'Siswa';
                        document.getElementById('success-api-msg').textContent = 'Kehadiran berhasil dicatat.';
                        showOverlay('success');
                        startOverlayCountdown('success', 4);
                    }
                }

            } else {
                // Check if already checked in response from custom API design
                const msg = res.message || 'Wajah tidak cocok dengan data siswa terdaftar.';
                if (msg.toLowerCase().includes('sudah') || res.status === 'already_checked_in') {
                    document.getElementById('warning-student-name').textContent = res.student_name || 'Siswa';
                    document.getElementById('warning-api-msg').textContent = msg;
                    showOverlay('warning');
                    startOverlayCountdown('warning', 4);
                } else {
                    showOverlay('error');
                    startOverlayCountdown('error', 4);
                }
            }
        } catch (err) {
            console.error('Recognition request failed', err);
            if (!err.toastShown) {
                showToast('Koneksi terganggu saat mencatat absensi.', 'error');
            }
            resetAfterDelay(4000);
        }
    }

    // Play visual chime/alert
    function playSuccessAlert() {
        try {
            const context = new (window.AudioContext || window.webkitAudioContext)();
            
            // Chime tone 1
            const osc1 = context.createOscillator();
            const gain1 = context.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(523.25, context.currentTime); // C5
            gain1.gain.setValueAtTime(0.1, context.currentTime);
            gain1.gain.exponentialRampToValueAtTime(0.01, context.currentTime + 0.3);
            osc1.connect(gain1);
            gain1.connect(context.destination);
            osc1.start();
            osc1.stop(context.currentTime + 0.3);

            // Chime tone 2
            const osc2 = context.createOscillator();
            const gain2 = context.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(659.25, context.currentTime + 0.15); // E5
            gain2.gain.setValueAtTime(0.1, context.currentTime + 0.15);
            gain2.gain.exponentialRampToValueAtTime(0.01, context.currentTime + 0.55);
            osc2.connect(gain2);
            gain2.connect(context.destination);
            osc2.start(context.currentTime + 0.15);
            osc2.stop(context.currentTime + 0.55);
        } catch (e) {
            // Browser might block audio context without interaction, ignore
        }
    }

    // Show/Hide overlays
    function showOverlay(type) {
        document.getElementById('status-success-overlay').classList.add('hidden');
        document.getElementById('status-warning-overlay').classList.add('hidden');
        document.getElementById('status-error-overlay').classList.add('hidden');

        if (type === 'success') {
            document.getElementById('status-success-overlay').classList.remove('hidden');
        } else if (type === 'warning') {
            document.getElementById('status-warning-overlay').classList.remove('hidden');
        } else if (type === 'error') {
            document.getElementById('status-error-overlay').classList.remove('hidden');
        }
    }

    function hideOverlays() {
        document.getElementById('status-success-overlay').classList.add('hidden');
        document.getElementById('status-warning-overlay').classList.add('hidden');
        document.getElementById('status-error-overlay').classList.add('hidden');
    }

    // Countdown before resetting scanner
    function startOverlayCountdown(type, seconds) {
        const counterEl = document.getElementById(`${type}-reset-counter`);
        counterEl.textContent = seconds;
        
        const timer = setInterval(() => {
            seconds--;
            counterEl.textContent = seconds;
            if (seconds <= 0) {
                clearInterval(timer);
                hideOverlays();
                resetChallenges();
            }
        }, 1000);
    }

    function resetAfterDelay(ms) {
        setTimeout(() => {
            hideOverlays();
            resetChallenges();
        }, ms);
    }

    // Clean up on exit
    window.addEventListener('beforeunload', () => {
        stopCamera();
    });

    // Run initialization
    loadClasses();
</script>
@endsection
