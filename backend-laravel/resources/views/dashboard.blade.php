@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_name', 'Dashboard Analisis & Ringkasan')

@section('content')
<!-- Header Stats Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <!-- Total Siswa Card -->
    <div class="relative overflow-hidden bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
        <div class="absolute -top-10 -right-10 w-24 h-24 bg-brand-500/10 rounded-full blur-2xl"></div>
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Total Siswa</p>
                <h3 class="text-3xl font-bold text-white mt-1" id="stat-students">-</h3>
            </div>
            <div class="p-3 bg-brand-500/10 text-brand-500 border border-brand-500/20 rounded-xl">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center text-xs text-brand-400 font-semibold gap-1">
            <i data-lucide="info" class="w-3.5 h-3.5"></i>
            <span>Siswa terdaftar di tahun ajaran aktif</span>
        </div>
    </div>

    <!-- Total Guru Card -->
    <div class="relative overflow-hidden bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg admin-only">
        <div class="absolute -top-10 -right-10 w-24 h-24 bg-emerald-500/5 rounded-full blur-2xl"></div>
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Total Guru</p>
                <h3 class="text-3xl font-bold text-white mt-1" id="stat-teachers">-</h3>
            </div>
            <div class="p-3 bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-xl">
                <i data-lucide="graduation-cap" class="w-6 h-6"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center text-xs text-emerald-400 font-semibold gap-1">
            <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
            <span>Semua staf pengajar aktif</span>
        </div>
    </div>

    <!-- Total Kelas Card -->
    <div class="relative overflow-hidden bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg admin-only">
        <div class="absolute -top-10 -right-10 w-24 h-24 bg-amber-500/5 rounded-full blur-2xl"></div>
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Total Kelas</p>
                <h3 class="text-3xl font-bold text-white mt-1" id="stat-classes">-</h3>
            </div>
            <div class="p-3 bg-amber-500/10 text-amber-400 border border-amber-500/20 rounded-xl">
                <i data-lucide="door-open" class="w-6 h-6"></i>
            </div>
        </div>
        <div class="mt-4 flex items-center text-xs text-amber-400 font-semibold gap-1">
            <i data-lucide="hash" class="w-3.5 h-3.5"></i>
            <span>Ruang kelas aktif terdaftar</span>
        </div>
    </div>
</div>

<!-- Today Attendance Summary Grid -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg mb-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h3 class="text-lg font-bold text-white">Ringkasan Kehadiran Hari Ini</h3>
            <p class="text-xs text-slate-400">Statistik kehadiran real-time per hari ini</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="fetchDashboardData()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-lg flex items-center gap-2 border border-slate-700 transition-colors">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                <span>Segarkan Data</span>
            </button>
        </div>
    </div>

    <!-- Stats Breakdown Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <!-- Hadir -->
        <div class="bg-slate-950 border border-slate-800/80 rounded-xl p-4 flex flex-col items-center justify-center text-center">
            <span class="text-slate-400 text-xs font-medium mb-1 flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Hadir</span>
            <span class="text-2xl font-extrabold text-emerald-400" id="today-hadir">0</span>
        </div>

        <!-- Terlambat -->
        <div class="bg-slate-950 border border-slate-800/80 rounded-xl p-4 flex flex-col items-center justify-center text-center">
            <span class="text-slate-400 text-xs font-medium mb-1 flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Terlambat</span>
            <span class="text-2xl font-extrabold text-amber-400" id="today-terlambat">0</span>
        </div>

        <!-- Sakit -->
        <div class="bg-slate-950 border border-slate-800/80 rounded-xl p-4 flex flex-col items-center justify-center text-center">
            <span class="text-slate-400 text-xs font-medium mb-1 flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span> Sakit</span>
            <span class="text-2xl font-extrabold text-orange-400" id="today-sakit">0</span>
        </div>

        <!-- Izin -->
        <div class="bg-slate-950 border border-slate-800/80 rounded-xl p-4 flex flex-col items-center justify-center text-center">
            <span class="text-slate-400 text-xs font-medium mb-1 flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> Izin</span>
            <span class="text-2xl font-extrabold text-purple-400" id="today-izin">0</span>
        </div>

        <!-- Alpa -->
        <div class="bg-slate-950 border border-slate-800/80 rounded-xl p-4 flex flex-col items-center justify-center text-center">
            <span class="text-slate-400 text-xs font-medium mb-1 flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span> Alpa / Belum Absen</span>
            <span class="text-2xl font-extrabold text-red-400" id="today-alpa">0</span>
        </div>

        <!-- Total Scan -->
        <div class="bg-slate-950 border border-brand-500/20 rounded-xl p-4 flex flex-col items-center justify-center text-center">
            <span class="text-brand-400 text-xs font-bold mb-1 flex items-center gap-1">Total Scan</span>
            <span class="text-2xl font-extrabold text-brand-400" id="today-scan">0</span>
        </div>
    </div>
</div>

<!-- Logs & Chart row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left column: Quick Actions & shortcuts -->
    <div class="flex flex-col gap-6 lg:col-span-1">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
            <h3 class="text-base font-bold text-white mb-4">Tautan Cepat</h3>
            <div class="flex flex-col gap-3">
                <a href="/terminal" class="flex items-center justify-between p-4 bg-slate-950 hover:bg-slate-800/50 rounded-xl border border-slate-800 hover:border-slate-700 transition-all duration-200">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-brand-500/10 text-brand-500 rounded-lg">
                            <i data-lucide="webcam" class="w-5 h-5"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-200">Terminal Absensi</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500"></i>
                </a>
                
                <a href="/registrasi-wajah" class="flex items-center justify-between p-4 bg-slate-950 hover:bg-slate-800/50 rounded-xl border border-slate-800 hover:border-slate-700 transition-all duration-200 admin-only">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-brand-500/10 text-brand-500 rounded-lg">
                            <i data-lucide="user-cog" class="w-5 h-5"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-200">Registrasi Wajah</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500"></i>
                </a>

                <a href="/laporan" class="flex items-center justify-between p-4 bg-slate-950 hover:bg-slate-800/50 rounded-xl border border-slate-800 hover:border-slate-700 transition-all duration-200">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-brand-500/10 text-brand-500 rounded-lg">
                            <i data-lucide="file-spreadsheets" class="w-5 h-5"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-200">Ekspor Laporan</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Right column: Recent Logs Table -->
    <div class="lg:col-span-2">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg h-full flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-white">Log Aktivitas Absensi Terbaru</h3>
                    <p class="text-xs text-slate-400">10 data pemindaian terakhir</p>
                </div>
            </div>

            <!-- Log Table -->
            <div class="flex-1 overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 text-[11px] font-bold tracking-wider uppercase text-slate-400">
                            <th class="py-3 px-4">Siswa / Kelas</th>
                            <th class="py-3 px-4">Waktu</th>
                            <th class="py-3 px-4 text-center">Tipe</th>
                            <th class="py-3 px-4 text-center font-mono">Similarity / Liveness</th>
                            <th class="py-3 px-4 text-right">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody id="logs-table-body" class="divide-y divide-slate-800/50 text-sm">
                        <!-- Loaded dynamically -->
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-500 font-medium">Memuat riwayat log...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Fetch and populate dashboard data
    async function fetchDashboardData() {
        try {
            const result = await apiRequest('/dashboard');
            if (!result || !result.data) return;

            const data = result.data;

            // Counts
            document.getElementById('stat-students').textContent = data.counts.students;
            
            const statTeachers = document.getElementById('stat-teachers');
            if (statTeachers) statTeachers.textContent = data.counts.teachers;
            
            const statClasses = document.getElementById('stat-classes');
            if (statClasses) statClasses.textContent = data.counts.classes;

            // Attendance Today
            document.getElementById('today-hadir').textContent = data.attendance_today.hadir;
            document.getElementById('today-terlambat').textContent = data.attendance_today.terlambat;
            document.getElementById('today-sakit').textContent = data.attendance_today.sakit;
            document.getElementById('today-izin').textContent = data.attendance_today.izin;
            document.getElementById('today-alpa').textContent = data.attendance_today.alpa;
            document.getElementById('today-scan').textContent = data.attendance_today.total_scan;

            // Render logs
            const logsTbody = document.getElementById('logs-table-body');
            if (data.recent_logs && data.recent_logs.length > 0) {
                logsTbody.innerHTML = '';
                data.recent_logs.forEach(log => {
                    const localTime = new Date(log.waktu).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                    const localDate = new Date(log.waktu).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
                    
                    const isMasuk = log.type.toLowerCase() === 'masuk';
                    const typeBadge = isMasuk 
                        ? '<span class="inline-flex px-2 py-0.5 text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-md">MASUK</span>' 
                        : '<span class="inline-flex px-2 py-0.5 text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 rounded-md">PULANG</span>';
                    
                    const isManual = log.status_verifikasi.toLowerCase() === 'manual';
                    const verBadge = isManual 
                        ? '<span class="inline-flex px-2 py-0.5 text-[10px] font-bold bg-purple-500/10 text-purple-400 border border-purple-500/20 rounded-md">MANUAL</span>' 
                        : '<span class="inline-flex px-2 py-0.5 text-[10px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20 rounded-md">OTOMATIS</span>';

                    const studentName = log.student ? log.student.nama_lengkap : 'Siswa Dihapus';
                    const className = log.student && log.student.kelas ? log.student.kelas.nama_kelas : '-';

                    const simScore = parseFloat(log.similarity_score).toFixed(2);
                    const liveScore = parseFloat(log.liveness_score).toFixed(2);

                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/40 transition-colors";
                    tr.innerHTML = `
                        <td class="py-3.5 px-4 font-semibold text-white">
                            <div>${studentName}</div>
                            <div class="text-xs text-slate-400 font-medium">${className}</div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-300">
                            <div>${localTime}</div>
                            <div class="text-[10px] text-slate-500 font-medium">${localDate}</div>
                        </td>
                        <td class="py-3.5 px-4 text-center">${typeBadge}</td>
                        <td class="py-3.5 px-4 text-center font-mono text-xs text-slate-400">
                            <span class="text-slate-300 font-bold">${simScore}</span> / <span>${liveScore}</span>
                        </td>
                        <td class="py-3.5 px-4 text-right">${verBadge}</td>
                    `;
                    logsTbody.appendChild(tr);
                });
            } else {
                logsTbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="py-10 text-center text-slate-500 font-medium">Belum ada aktivitas presensi terdeteksi hari ini.</td>
                    </tr>
                `;
            }

        } catch (e) {
            console.error(e);
        }
    }

    // Auto-refresh every 10 seconds
    setInterval(fetchDashboardData, 10000);

    // Initial fetch
    fetchDashboardData();
</script>
@endsection
