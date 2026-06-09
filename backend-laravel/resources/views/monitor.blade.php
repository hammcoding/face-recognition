@extends('layouts.app')

@section('title', 'Monitor Absensi Hari Ini')
@section('page_name', 'Monitor Absensi Real-time')

@section('styles')
<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(8px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .row-new {
        animation: fadeIn 0.5s ease forwards;
    }
    @keyframes ping-once {
        0%   { transform: scale(1);   opacity: 1; }
        60%  { transform: scale(1.5); opacity: 0.4; }
        100% { transform: scale(1);   opacity: 0; }
    }
    .badge-ping {
        animation: ping-once 0.8s ease-out;
    }
    /* Blinking dot for live indicator */
    @keyframes blink-dot {
        0%, 100% { opacity: 1; }
        50%       { opacity: 0.3; }
    }
    .live-dot {
        animation: blink-dot 1.2s ease-in-out infinite;
    }
</style>
@endsection

@section('content')

{{-- ============================================================ --}}
{{-- TOP CONTROLS BAR                                             --}}
{{-- ============================================================ --}}
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    {{-- Left: Filter + Live badge --}}
    <div class="flex flex-wrap items-center gap-4">
        {{-- Class filter --}}
        <div class="flex items-center gap-3">
            <label for="class-filter" class="text-xs font-bold uppercase tracking-wider text-slate-400 shrink-0">Kelas</label>
            <select id="class-filter" onchange="applyFilter()" class="px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-xs font-semibold">
                <option value="">Semua Kelas</option>
            </select>
        </div>

        {{-- Status filter --}}
        <div class="flex items-center gap-3">
            <label for="status-filter" class="text-xs font-bold uppercase tracking-wider text-slate-400 shrink-0">Status</label>
            <select id="status-filter" onchange="applyFilter()" class="px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-xs font-semibold">
                <option value="">Semua Status</option>
                <option value="Hadir">Hadir</option>
                <option value="Terlambat">Terlambat</option>
                <option value="Sakit">Sakit</option>
                <option value="Izin">Izin</option>
                <option value="Alpa">Alpa</option>
            </select>
        </div>

        {{-- Live indicator --}}
        <div class="flex items-center gap-2 px-3 py-1.5 bg-emerald-950/50 border border-emerald-500/20 rounded-xl">
            <span class="live-dot w-2.5 h-2.5 rounded-full bg-emerald-400 inline-block shrink-0"></span>
            <span id="live-status-text" class="text-[11px] font-bold text-emerald-400">LIVE • memperbarui otomatis setiap 5 detik</span>
        </div>
    </div>

    {{-- Right: last-updated timestamp --}}
    <div class="text-right shrink-0">
        <p class="text-[10px] text-slate-500 font-medium">Terakhir diperbarui</p>
        <p id="last-updated" class="text-xs font-bold text-slate-300">-</p>
    </div>
</div>

{{-- ============================================================ --}}
{{-- SUMMARY STAT CARDS                                           --}}
{{-- ============================================================ --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    {{-- Total Hadir --}}
    <div class="bg-slate-900 border border-emerald-500/20 rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="p-3 bg-emerald-500/10 text-emerald-400 rounded-xl">
            <i data-lucide="user-check" class="w-6 h-6"></i>
        </div>
        <div>
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Hadir</p>
            <p id="stat-hadir" class="text-3xl font-black text-emerald-400">0</p>
        </div>
    </div>
    {{-- Terlambat --}}
    <div class="bg-slate-900 border border-amber-500/20 rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="p-3 bg-amber-500/10 text-amber-400 rounded-xl">
            <i data-lucide="clock" class="w-6 h-6"></i>
        </div>
        <div>
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Terlambat</p>
            <p id="stat-terlambat" class="text-3xl font-black text-amber-400">0</p>
        </div>
    </div>
    {{-- Belum Absen --}}
    <div class="bg-slate-900 border border-red-500/20 rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="p-3 bg-red-500/10 text-red-400 rounded-xl">
            <i data-lucide="user-x" class="w-6 h-6"></i>
        </div>
        <div>
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Belum Absen</p>
            <p id="stat-belum" class="text-3xl font-black text-red-400">0</p>
        </div>
    </div>
    {{-- Total Siswa --}}
    <div class="bg-slate-900 border border-brand-500/20 rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="p-3 bg-brand-500/10 text-brand-400 rounded-xl">
            <i data-lucide="users" class="w-6 h-6"></i>
        </div>
        <div>
            <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Total Siswa</p>
            <p id="stat-total" class="text-3xl font-black text-brand-400">0</p>
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- ATTENDANCE TABLE                                             --}}
{{-- ============================================================ --}}
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
    <div class="flex items-center justify-between mb-5">
        <div>
            <h3 class="text-base font-bold text-white">Daftar Kehadiran Hari Ini</h3>
            <p id="table-date" class="text-xs text-slate-400 mt-0.5 font-medium"></p>
        </div>
        <div id="live-pulse" class="flex items-center gap-2 text-xs font-bold text-slate-400">
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
            <span id="countdown-text">Refresh dalam 5s</span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-800 text-[11px] font-bold tracking-wider uppercase text-slate-400">
                    <th class="py-3 px-4">Siswa</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4 text-center">Jam Masuk</th>
                    <th class="py-3 px-4 text-center">Jam Pulang</th>
                    <th class="py-3 px-4 text-center">Status</th>
                    <th id="th-aksi" class="py-3 px-4 text-right hidden">Aksi</th>
                </tr>
            </thead>
            <tbody id="attendance-table-body" class="divide-y divide-slate-800/50 text-sm">
                <tr>
                    <td colspan="6" class="py-12 text-center text-slate-500 font-medium">
                        <div class="flex flex-col items-center gap-3">
                            <i data-lucide="loader" class="w-6 h-6 animate-spin text-brand-400"></i>
                            <span>Memuat data absensi hari ini...</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

{{-- ============================================================ --}}
{{-- DELETE CONFIRMATION MODAL                                     --}}
{{-- ============================================================ --}}
<div id="delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.75);backdrop-filter:blur(4px);">
    <div class="bg-slate-900 border border-red-500/20 rounded-2xl p-6 w-full max-w-sm shadow-2xl">
        <!-- Icon -->
        <div class="flex items-center justify-center w-14 h-14 rounded-full bg-red-500/10 border border-red-500/20 mx-auto mb-4">
            <i data-lucide="trash-2" class="w-7 h-7 text-red-400"></i>
        </div>
        <!-- Text -->
        <h3 class="text-base font-extrabold text-white text-center mb-1">Hapus Data Absensi?</h3>
        <p class="text-xs text-slate-400 text-center mb-1">Anda akan menghapus data absensi:</p>
        <p id="modal-student-name" class="text-sm font-bold text-red-300 text-center mb-5">-</p>
        <p class="text-[11px] text-slate-500 text-center mb-5 leading-relaxed">
            Tindakan ini juga akan menghapus log presensi terkait dan <span class="text-red-400 font-bold">tidak dapat dibatalkan</span>.
        </p>
        <!-- Buttons -->
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="flex-1 px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-sm rounded-xl transition-all">
                Batal
            </button>
            <button id="confirm-delete-btn" onclick="executeDelete()" class="flex-1 px-4 py-2.5 bg-red-600 hover:bg-red-500 active:bg-red-700 text-white font-bold text-sm rounded-xl transition-all flex items-center justify-center gap-2">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                <span>Hapus</span>
            </button>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    let allAttendanceData   = [];
    let allStats            = { hadir: 0, terlambat: 0, sakit: 0, izin: 0, belum: 0 };
    let totalStudents       = 0;
    let classesList         = [];
    let pollingInterval     = null;
    let countdownTimer      = null;
    let countdownSeconds    = 5;
    let lastKnownIds        = new Set();
    let isAdmin             = false;   // Set from localStorage user role
    let pendingDeleteId     = null;    // Attendance ID pending deletion

    // ─── Initialization ───────────────────────────────────────────────
    async function init() {
        setTableDate();
        detectAdminRole();
        await loadClasses();
        await fetchAndRender();
        startPolling();
    }

    // ─── Detect if logged-in user is admin ────────────────────────────
    function detectAdminRole() {
        try {
            const userStr = localStorage.getItem('user');
            if (userStr) {
                const user = JSON.parse(userStr);
                isAdmin = (user.role || '').toLowerCase() === 'admin';
                if (isAdmin) {
                    // Show Aksi column header
                    document.getElementById('th-aksi').classList.remove('hidden');
                }
            }
        } catch (e) { /* ignore */ }
    }

    function setTableDate() {
        const now = new Date();
        const opts = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('table-date').textContent =
            now.toLocaleDateString('id-ID', opts);
    }

    // ─── Load classes into filter dropdown ───────────────────────────
    async function loadClasses() {
        try {
            const res = await apiRequest('/classes');
            if (res && res.data) {
                classesList = res.data;
                const sel = document.getElementById('class-filter');
                classesList.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.nama_kelas;
                    sel.appendChild(opt);
                });
            }
        } catch (e) { console.error(e); }
    }

    // ─── Load total students per class for "belum absen" count ────────
    async function loadStudentCounts() {
        try {
            const res = await apiRequest('/students');
            if (res && res.data) {
                res.data.forEach(s => {
                    if (!allStudentsCount[s.class_id]) allStudentsCount[s.class_id] = 0;
                    allStudentsCount[s.class_id]++;
                });
            }
        } catch (e) { console.error(e); }
    }

    // ─── Filter changed: re-render from cache or re-fetch ─────────────
    function applyFilter() {
        // For class filter: always re-fetch to get correct "belum absen" counts
        fetchAndRender();
    }

    // ─── Fetch today's attendance summary from API ─────────────────────
    async function fetchAndRender() {
        try {
            const classId = document.getElementById('class-filter').value;
            let endpoint  = '/attendance/summary';
            if (classId) endpoint += `?class_id=${classId}`;

            const res = await apiRequest(endpoint);
            if (res && res.data) {
                allAttendanceData = res.data.attendances;
                allStats          = res.data.stats;
                totalStudents     = res.data.total_students;
                renderTable(allAttendanceData);
                updateStats(allStats, totalStudents);
                updateLastUpdated();
            }
        } catch (e) {
            console.error('Gagal memuat data absensi', e);
        }
    }

    // ─── Render attendance table ───────────────────────────────────────
    function renderTable(data) {
        const tbody     = document.getElementById('attendance-table-body');
        const classId   = document.getElementById('class-filter').value;
        const statusFilter = document.getElementById('status-filter').value;

        // Filter locally
        let filtered = data;
        if (classId)      filtered = filtered.filter(a => String(a.class_id) === String(classId));
        if (statusFilter) filtered = filtered.filter(a => a.status === statusFilter);

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-12 text-center text-slate-500 font-medium">
                        Belum ada siswa yang absen untuk filter ini.
                    </td>
                </tr>`;
            return;
        }

        // Sort by jam_masuk desc (latest first)
        filtered.sort((a, b) => b.jam_masuk > a.jam_masuk ? 1 : -1);

        // Detect new IDs for animation
        const currentIds = new Set(filtered.map(a => a.id));

        tbody.innerHTML = '';
        filtered.forEach(att => {
            const isNew = !lastKnownIds.has(att.id);
            const studentName = att.student ? att.student.nama_lengkap : '-';
            const nis         = att.student ? att.student.nis : '-';
            const className   = att.student && att.student.kelas ? att.student.kelas.nama_kelas : '-';
            const jamMasuk    = att.jam_masuk ? att.jam_masuk.substring(0, 5) : '-';
            const jamPulang   = att.jam_pulang ? att.jam_pulang.substring(0, 5) : '—';

            const { bg, text, border } = statusStyle(att.status);

            const tr = document.createElement('tr');
            tr.id        = `row-att-${att.id}`;
            tr.className = `hover:bg-slate-900/40 transition-all border-b border-slate-800/40 ${isNew ? 'row-new' : ''}`;
            tr.innerHTML = `
                <td class="py-3.5 px-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center font-black text-brand-400 text-sm shrink-0">
                            ${(studentName[0] || '?').toUpperCase()}
                        </div>
                        <div>
                            <p class="font-bold text-white text-sm">${studentName}</p>
                            <p class="font-mono text-[10px] text-slate-500">${nis}</p>
                        </div>
                        ${isNew ? '<span class="badge-ping ml-2 inline-flex w-2 h-2 rounded-full bg-emerald-400"></span>' : ''}
                    </div>
                </td>
                <td class="py-3.5 px-4 font-semibold text-brand-400 text-sm">${className}</td>
                <td class="py-3.5 px-4 text-center font-bold text-white font-mono">${jamMasuk}</td>
                <td class="py-3.5 px-4 text-center font-semibold text-slate-400 font-mono">${jamPulang}</td>
                <td class="py-3.5 px-4 text-center">
                    <span class="inline-flex px-2.5 py-1 text-[10px] font-extrabold uppercase rounded-lg ${bg} ${text} border ${border}">
                        ${att.status}
                    </span>
                </td>
                ${isAdmin ? `
                <td class="py-3.5 px-4 text-right">
                    <button
                        onclick="confirmDelete(${att.id}, '${studentName.replace(/'/g, "\\'")}')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-bold text-red-400 bg-red-500/10 hover:bg-red-500/20 border border-red-500/20 hover:border-red-500/40 rounded-lg transition-all"
                        title="Hapus data absensi">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        Hapus
                    </button>
                </td>` : ''}
            `;
            tbody.appendChild(tr);
        });

        // Update known IDs so next poll won't re-animate same rows
        lastKnownIds = currentIds;

        lucide.createIcons();
    }

    // ─── Update summary stat cards ─────────────────────────────────────
    function updateStats(stats, total) {
        animateNumber('stat-hadir',     stats.hadir || 0);
        animateNumber('stat-terlambat', stats.terlambat || 0);
        animateNumber('stat-belum',     stats.belum || 0);
        animateNumber('stat-total',     total || 0);
    }

    // ─── Number counter animation ──────────────────────────────────────
    function animateNumber(id, target) {
        const el  = document.getElementById(id);
        const cur = parseInt(el.textContent) || 0;
        if (cur === target) return;

        let start     = null;
        const duration = 400;

        function step(ts) {
            if (!start) start = ts;
            const progress = Math.min((ts - start) / duration, 1);
            el.textContent  = Math.round(cur + (target - cur) * progress);
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    // ─── Update last-updated timestamp ────────────────────────────────
    function updateLastUpdated() {
        const now = new Date();
        document.getElementById('last-updated').textContent =
            now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    // ─── Auto-poll every 5 seconds ────────────────────────────────────
    function startPolling() {
        if (pollingInterval) clearInterval(pollingInterval);
        if (countdownTimer)  clearInterval(countdownTimer);

        countdownSeconds = 5;
        updateCountdown();

        countdownTimer = setInterval(() => {
            countdownSeconds--;
            updateCountdown();
            if (countdownSeconds <= 0) {
                countdownSeconds = 5;
                fetchAndRender();
            }
        }, 1000);
    }

    function updateCountdown() {
        document.getElementById('countdown-text').textContent =
            `Refresh dalam ${countdownSeconds}s`;
    }

    // ─── Status badge helper ────────────────────────────────────────────
    function statusStyle(status) {
        switch (status) {
            case 'Hadir':     return { bg: 'bg-emerald-500/10', text: 'text-emerald-400', border: 'border-emerald-500/30' };
            case 'Terlambat': return { bg: 'bg-amber-500/10',   text: 'text-amber-400',   border: 'border-amber-500/30' };
            case 'Sakit':     return { bg: 'bg-orange-500/10',  text: 'text-orange-400',  border: 'border-orange-500/30' };
            case 'Izin':      return { bg: 'bg-purple-500/10',  text: 'text-purple-400',  border: 'border-purple-500/30' };
            case 'Alpa':      return { bg: 'bg-red-500/10',     text: 'text-red-400',     border: 'border-red-500/30' };
            default:          return { bg: 'bg-slate-800',      text: 'text-slate-400',   border: 'border-slate-700' };
        }
    }

    // ─── Delete modal: open ────────────────────────────────────────────
    function confirmDelete(attId, studentName) {
        pendingDeleteId = attId;
        document.getElementById('modal-student-name').textContent = studentName;
        const modal = document.getElementById('delete-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        lucide.createIcons();
    }

    // ─── Delete modal: close ───────────────────────────────────────────
    function closeDeleteModal() {
        pendingDeleteId = null;
        const modal = document.getElementById('delete-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // ─── Delete modal: execute delete ─────────────────────────────────
    async function executeDelete() {
        if (!pendingDeleteId) return;

        const btn = document.getElementById('confirm-delete-btn');
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader" class="w-4 h-4 animate-spin"></i><span>Menghapus...</span>';
        lucide.createIcons();

        try {
            const res = await apiRequest(`/attendance/${pendingDeleteId}`, { method: 'DELETE' });

            if (res && res.status === 'success') {
                closeDeleteModal();

                // Animate row out
                const row = document.getElementById(`row-att-${pendingDeleteId}`);
                if (row) {
                    row.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                    row.style.opacity    = '0';
                    row.style.transform  = 'translateX(20px)';
                    setTimeout(() => row.remove(), 420);
                }

                showToast(res.message || 'Data absensi berhasil dihapus.', 'success');

                // Refresh data after short delay
                setTimeout(() => fetchAndRender(), 600);
            } else {
                showToast(res?.message || 'Gagal menghapus data.', 'error');
            }
        } catch (err) {
            console.error(err);
            showToast('Terjadi kesalahan saat menghapus data.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i data-lucide="trash-2" class="w-4 h-4"></i><span>Hapus</span>';
            lucide.createIcons();
        }
    }

    // Close modal when clicking backdrop
    document.getElementById('delete-modal').addEventListener('click', function(e) {
        if (e.target === this) closeDeleteModal();
    });
    // Close modal on Escape key
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeDeleteModal();
    });

    // ─── Cleanup when page unloads ─────────────────────────────────────
    window.addEventListener('beforeunload', () => {
        if (pollingInterval) clearInterval(pollingInterval);
        if (countdownTimer)  clearInterval(countdownTimer);
    });

    // ─── Run ───────────────────────────────────────────────────────────
    init();
</script>
@endsection
