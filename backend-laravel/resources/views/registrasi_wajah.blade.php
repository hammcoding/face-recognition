@extends('layouts.app')

@section('title', 'Registrasi Wajah Siswa')
@section('page_name', 'Registrasi Wajah Siswa')

@section('styles')
<style>
    /* Mirror video feed */
    #reg-video {
        transform: scaleX(-1);
    }
</style>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- Left Panel: Selector Form & Statuses -->
    <div class="lg:col-span-1 flex flex-col gap-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl">
            <h3 class="text-base font-bold text-white mb-6 border-b border-slate-800 pb-4">Form Registrasi</h3>

            <div class="space-y-6">
                <!-- Class Selection -->
                <div>
                    <label for="reg-class-select" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Kelas</label>
                    <select id="reg-class-select" onchange="handleClassChange()" class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                        <option value="">Memuat kelas...</option>
                    </select>
                </div>

                <!-- Student Selection -->
                <div>
                    <label for="reg-student-select" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Siswa</label>
                    <select id="reg-student-select" onchange="handleStudentChange()" class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold" disabled>
                        <option value="">Pilih kelas terlebih dahulu</option>
                    </select>
                </div>

                <!-- Selected Student Face Status Info Card -->
                <div id="student-status-card" class="p-4 bg-slate-950 border border-slate-800 rounded-2xl flex flex-col items-center justify-center text-center hidden">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Status Biometrik Siswa</span>
                    
                    <div id="status-unregistered-badge" class="hidden px-4 py-2 bg-red-950/40 text-red-400 border border-red-500/20 text-xs font-bold tracking-wider uppercase rounded-xl">
                        BELUM TERDAFTAR ❌
                    </div>
                    <div id="status-registered-badge" class="hidden px-4 py-2 bg-emerald-950/40 text-emerald-400 border border-emerald-500/20 text-xs font-bold tracking-wider uppercase rounded-xl">
                        SUDAH TERDAFTAR ✅
                    </div>
                    
                    <p class="text-xs text-slate-500 mt-3 font-medium leading-relaxed" id="status-info-text">Siswa belum memiliki database embedding wajah.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right/Middle Panel: Camera Snapshot Setup -->
    <div class="lg:col-span-2 flex flex-col gap-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl flex flex-col items-center">
            
            <div class="w-full flex flex-col sm:flex-row items-center justify-between border-b border-slate-800 pb-6 mb-6 gap-4">
                <div>
                    <h3 class="text-base font-bold text-white">Pengambilan Foto Wajah</h3>
                    <p class="text-xs text-slate-400">Posisikan wajah menghadap ke depan secara tegak.</p>
                </div>
                <div class="flex gap-2">
                    <button id="reg-start-cam-btn" onclick="startRegCamera()" class="px-5 py-3 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-sm rounded-xl flex items-center gap-2 shadow-lg shadow-brand-500/15 transition-all">
                        <i data-lucide="play" class="w-4 h-4"></i>
                        <span>Aktifkan Kamera</span>
                    </button>
                    <button id="reg-stop-cam-btn" onclick="stopRegCamera()" class="hidden px-5 py-3 bg-slate-850 hover:bg-slate-800 text-slate-300 font-bold text-sm rounded-xl flex items-center gap-2 border border-slate-800 transition-all">
                        <i data-lucide="square" class="w-4 h-4"></i>
                        <span>Matikan Kamera</span>
                    </button>
                </div>
            </div>

            <!-- Webcam Preview Area -->
            <div class="relative w-full aspect-video max-w-xl bg-slate-950 border border-slate-800 rounded-2xl overflow-hidden flex items-center justify-center mb-6">
                <!-- Video stream -->
                <video id="reg-video" autoplay playsinline muted class="w-full h-full object-cover hidden"></video>

                <!-- Guideline box overlay -->
                <div id="reg-camera-overlay" class="absolute inset-0 flex items-center justify-center pointer-events-none hidden">
                    <div class="w-64 h-64 border-2 border-dashed border-brand-500/40 rounded-full flex items-center justify-center">
                        <span class="text-[10px] font-bold text-brand-400 bg-slate-950/80 px-2 py-0.5 rounded-full border border-brand-500/20">Sejajarkan Wajah</span>
                    </div>
                </div>

                <!-- Snapshot Image view -->
                <img id="snapshot-preview" class="w-full h-full object-cover hidden">

                <!-- Placeholder state -->
                <div id="reg-camera-placeholder" class="flex flex-col items-center justify-center text-slate-500 py-16 px-6">
                    <div class="p-4 bg-slate-900 border border-slate-850 rounded-2xl mb-4 text-slate-400">
                        <i data-lucide="video-off" class="w-10 h-10"></i>
                    </div>
                    <p class="font-bold text-white mb-1">Kamera Offline</p>
                    <p class="text-xs text-slate-400 text-center max-w-sm">Nyalakan kamera lalu pilih siswa untuk mengambil embedding wajah baru.</p>
                </div>
            </div>

            <!-- Action buttons bottom camera -->
            <div class="flex gap-4 w-full justify-center max-w-xl">
                <!-- Snap button -->
                <button id="snap-btn" onclick="captureSnapshot()" class="flex-1 py-3.5 bg-slate-800 hover:bg-slate-700 active:bg-slate-650 text-slate-200 hover:text-white font-bold text-sm rounded-xl border border-slate-700 flex items-center justify-center gap-2 transition-all hidden">
                    <i data-lucide="camera" class="w-4 h-4"></i>
                    <span>Ambil Foto</span>
                </button>
                <!-- Retake button -->
                <button id="retake-btn" onclick="retakeSnapshot()" class="flex-1 py-3.5 bg-slate-850 hover:bg-slate-800 active:bg-slate-750 text-slate-300 font-bold text-sm rounded-xl border border-slate-800 flex items-center justify-center gap-2 transition-all hidden">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    <span>Ambil Ulang</span>
                </button>
                <!-- Submit registration button -->
                <button id="submit-reg-btn" onclick="submitFaceRegistration()" class="flex-1 py-3.5 bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-500/10 flex items-center justify-center gap-2 transition-all hidden">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Registrasikan Wajah</span>
                </button>
            </div>

        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    let regStream = null;
    let currentSnapshot = null;
    let studentsList = [];

    // Load classes on page load
    async function loadRegClasses() {
        try {
            const res = await apiRequest('/classes');
            if (res && res.data) {
                const select = document.getElementById('reg-class-select');
                select.innerHTML = '<option value="">-- Pilih Kelas --</option>';
                res.data.forEach(c => {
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

    // Class selection changed
    async function handleClassChange() {
        const classSelect = document.getElementById('reg-class-select');
        const studentSelect = document.getElementById('reg-student-select');
        const statusCard = document.getElementById('student-status-card');

        statusCard.classList.add('hidden');

        if (!classSelect.value) {
            studentSelect.innerHTML = '<option value="">Pilih kelas terlebih dahulu</option>';
            studentSelect.disabled = true;
            return;
        }

        studentSelect.innerHTML = '<option value="">Memuat siswa...</option>';
        studentSelect.disabled = true;

        try {
            const res = await apiRequest(`/students?class_id=${classSelect.value}`);
            if (res && res.data) {
                studentsList = res.data;
                studentSelect.innerHTML = '<option value="">-- Pilih Siswa --</option>';
                
                studentsList.forEach(student => {
                    const opt = document.createElement('option');
                    opt.value = student.id;
                    
                    const isRegistered = student.face_embeddings && student.face_embeddings.length > 0;
                    const statusText = isRegistered ? ' (Wajah OK)' : ' (Belum Terdaftar)';
                    
                    opt.textContent = student.nama_lengkap + statusText;
                    studentSelect.appendChild(opt);
                });
                
                studentSelect.disabled = false;
            }
        } catch (e) {
            studentSelect.innerHTML = '<option value="">Gagal memuat siswa</option>';
            console.error(e);
        }
    }

    // Student selection changed
    function handleStudentChange() {
        const studentSelect = document.getElementById('reg-student-select');
        const statusCard = document.getElementById('student-status-card');
        const unregisteredBadge = document.getElementById('status-unregistered-badge');
        const registeredBadge = document.getElementById('status-registered-badge');
        const infoText = document.getElementById('status-info-text');

        if (!studentSelect.value) {
            statusCard.classList.add('hidden');
            return;
        }

        const student = studentsList.find(s => s.id == studentSelect.value);
        if (!student) return;

        statusCard.classList.remove('hidden');
        unregisteredBadge.classList.add('hidden');
        registeredBadge.classList.add('hidden');

        const isRegistered = student.face_embeddings && student.face_embeddings.length > 0;
        if (isRegistered) {
            registeredBadge.classList.remove('hidden');
            infoText.innerHTML = `Siswa ini <strong>sudah terdaftar</strong> wajahnya.<br>Registrasi ulang akan menggantikan data wajah lama.`;
        } else {
            unregisteredBadge.classList.remove('hidden');
            infoText.innerHTML = `Siswa ini <strong>belum terdaftar</strong> wajahnya.<br>Silakan ambil foto wajah untuk mendaftarkannya.`;
        }
    }

    // Start Webcam stream for registration
    async function startRegCamera() {
        const video = document.getElementById('reg-video');
        const placeholder = document.getElementById('reg-camera-placeholder');
        const overlay = document.getElementById('reg-camera-overlay');
        const snapBtn = document.getElementById('snap-btn');

        try {
            regStream = await navigator.mediaDevices.getUserMedia({
                video: { width: 640, height: 480, facingMode: 'user' },
                audio: false
            });

            video.srcObject = regStream;
            video.classList.remove('hidden');
            placeholder.classList.add('hidden');
            overlay.classList.remove('hidden');

            document.getElementById('reg-start-cam-btn').classList.add('hidden');
            document.getElementById('reg-stop-cam-btn').classList.remove('hidden');

            // Show Snap button
            snapBtn.classList.remove('hidden');
            retakeSnapshot(); // Reset state to streaming mode

        } catch (err) {
            showToast('Gagal mengakses kamera.', 'error');
            console.error(err);
        }
    }

    // Stop Webcam stream
    function stopRegCamera() {
        const video = document.getElementById('reg-video');
        const placeholder = document.getElementById('reg-camera-placeholder');
        const overlay = document.getElementById('reg-camera-overlay');

        if (regStream) {
            regStream.getTracks().forEach(track => track.stop());
            regStream = null;
        }

        video.srcObject = null;
        video.classList.add('hidden');
        placeholder.classList.remove('hidden');
        overlay.classList.add('hidden');

        document.getElementById('reg-start-cam-btn').classList.remove('hidden');
        document.getElementById('reg-stop-cam-btn').classList.add('hidden');

        // Hide snapshot buttons
        document.getElementById('snap-btn').classList.add('hidden');
        document.getElementById('retake-btn').classList.add('hidden');
        document.getElementById('submit-reg-btn').classList.add('hidden');
        document.getElementById('snapshot-preview').classList.add('hidden');
        
        currentSnapshot = null;
    }

    // Capture base64 snapshot from video
    function captureSnapshot() {
        const video = document.getElementById('reg-video');
        const snapPreview = document.getElementById('snapshot-preview');
        const overlay = document.getElementById('reg-camera-overlay');

        if (!regStream || video.readyState !== video.HAVE_ENOUGH_DATA) return;

        // Draw captured mirrored frame on canvas
        const canvas = document.createElement('canvas');
        canvas.width = 640;
        canvas.height = 480;
        const ctx = canvas.getContext('2d');
        
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        currentSnapshot = canvas.toDataURL('image/jpeg', 0.95);

        // Show image preview instead of video feed
        video.classList.add('hidden');
        overlay.classList.add('hidden');
        snapPreview.src = currentSnapshot;
        snapPreview.classList.remove('hidden');

        // Swap buttons
        document.getElementById('snap-btn').classList.add('hidden');
        document.getElementById('retake-btn').classList.remove('hidden');
        document.getElementById('submit-reg-btn').classList.remove('hidden');
    }

    // Retake snapshot - go back to live video stream
    function retakeSnapshot() {
        const video = document.getElementById('reg-video');
        const snapPreview = document.getElementById('snapshot-preview');
        const overlay = document.getElementById('reg-camera-overlay');

        if (!regStream) return;

        video.classList.remove('hidden');
        overlay.classList.remove('hidden');
        snapPreview.classList.add('hidden');
        snapPreview.src = '';
        currentSnapshot = null;

        // Swap buttons
        document.getElementById('snap-btn').classList.remove('hidden');
        document.getElementById('retake-btn').classList.add('hidden');
        document.getElementById('submit-reg-btn').classList.add('hidden');
    }

    // POST snapshot to register API
    async function submitFaceRegistration() {
        const studentSelect = document.getElementById('reg-student-select');
        const submitBtn = document.getElementById('submit-reg-btn');
        const retakeBtn = document.getElementById('retake-btn');

        if (!studentSelect.value) {
            showToast('Silakan pilih siswa terlebih dahulu.', 'error');
            return;
        }

        if (!currentSnapshot) {
            showToast('Silakan ambil foto wajah terlebih dahulu.', 'error');
            return;
        }

        // Set Loading State
        submitBtn.disabled = true;
        retakeBtn.disabled = true;
        submitBtn.innerHTML = `
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>Mengekstrak Wajah...</span>
        `;

        try {
            const res = await apiRequest('/face/register', {
                method: 'POST',
                body: JSON.stringify({
                    student_id: studentSelect.value,
                    photos: [currentSnapshot]
                })
            });

            if (res && res.status === 'success') {
                showToast(res.message || 'Registrasi wajah berhasil!', 'success');
                
                // Reload Student List and keep selection
                const prevSelectedStudentId = studentSelect.value;
                await handleClassChange();
                studentSelect.value = prevSelectedStudentId;
                handleStudentChange();
                
                // Stop camera and clear
                stopRegCamera();
            } else {
                showToast(res.message || 'Registrasi wajah gagal.', 'error');
            }
        } catch (e) {
            console.error('Registration failed', e);
        } finally {
            submitBtn.disabled = false;
            retakeBtn.disabled = false;
            submitBtn.innerHTML = `
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Registrasikan Wajah</span>
            `;
            lucide.createIcons();
        }
    }

    // Clean up on exit
    window.addEventListener('beforeunload', () => {
        stopRegCamera();
    });

    // Run initialization
    loadRegClasses();
</script>
@endsection
