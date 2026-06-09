@extends('layouts.app')

@section('title', 'Laporan Kehadiran')
@section('page_name', 'Laporan Kehadiran')

@section('styles')
<style>
    @media print {
        /* Hide sidebar, headers and filters during printing */
        aside, header, .no-print, button, form {
            display: none !important;
        }
        body, main {
            background: white !important;
            color: black !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .print-header {
            display: block !important;
        }
        .bg-slate-900 {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }
        table {
            border: 1px solid #cbd5e1 !important;
            color: black !important;
        }
        th, td {
            border-bottom: 1px solid #cbd5e1 !important;
            color: black !important;
        }
    }
    .print-header {
        display: none;
    }
</style>
@endsection

@section('content')
<!-- Printable Header -->
<div class="print-header text-center mb-8">
    <h1 class="text-2xl font-bold text-black">LAPORAN KEHADIRAN SISWA</h1>
    <h2 class="text-lg font-semibold text-slate-700">SD 7 KONOHA</h2>
    <p class="text-sm text-slate-500" id="print-date-range">Periode: -</p>
    <hr class="border-t border-slate-300 mt-4">
</div>

<!-- Filters Bar (no-print) -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg mb-8 no-print">
    <form onsubmit="handleFilterSubmit(event)" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Start Date -->
            <div>
                <label for="start-date" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Tanggal Mulai</label>
                <input type="date" id="start-date" onclick="this.showPicker()" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-xs font-semibold">
            </div>

            <!-- End Date -->
            <div>
                <label for="end-date" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Tanggal Selesai</label>
                <input type="date" id="end-date" onclick="this.showPicker()" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-xs font-semibold">
            </div>

            <!-- Class Filter (Admin/Guru only) -->
            <div class="admin-or-guru-filter">
                <label for="filter-report-class" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Kelas</label>
                <select id="filter-report-class" onchange="handleFilterClassChange()" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-xs font-semibold">
                    <option value="">Semua Kelas</option>
                </select>
            </div>

            <!-- Student Filter (Admin/Guru only) -->
            <div class="admin-or-guru-filter">
                <label for="filter-report-student" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Siswa</label>
                <select id="filter-report-student" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-xs font-semibold" disabled>
                    <option value="">Semua Siswa</option>
                </select>
            </div>
        </div>

        <div class="pt-4 flex justify-between items-center border-t border-slate-800 gap-4">
            <button type="button" onclick="window.print()" class="px-5 py-2.5 bg-slate-850 hover:bg-slate-800 text-slate-300 hover:text-white font-bold text-xs rounded-xl border border-slate-800 flex items-center gap-2 transition-all">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak Laporan</span>
            </button>
            <div class="flex gap-2">
                <button type="button" onclick="openManualModal()" class="px-5 py-2.5 bg-emerald-600/10 hover:bg-emerald-600/20 text-emerald-400 hover:text-emerald-300 border border-emerald-500/20 hover:border-emerald-500/30 font-bold text-xs rounded-xl flex items-center gap-2 transition-all admin-or-guru">
                    <i data-lucide="check-square" class="w-4 h-4"></i>
                    <span>Verifikasi Manual</span>
                </button>
                <button type="submit" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-brand-500/10 flex items-center gap-2 transition-all">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span>Cari Data</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Report Table Card -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-800 text-[11px] font-bold tracking-wider uppercase text-slate-400">
                    <th class="py-3 px-4">Tanggal</th>
                    <th class="py-3 px-4">NIS</th>
                    <th class="py-3 px-4">Nama Lengkap</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4 text-center">Jam Masuk</th>
                    <th class="py-3 px-4 text-center">Jam Pulang</th>
                    <th class="py-3 px-4 text-right">Status</th>
                </tr>
            </thead>
            <tbody id="reports-table-body" class="divide-y divide-slate-800/50 text-sm">
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-500 font-medium">Tentukan filter pencarian di atas lalu klik "Cari Data".</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Manual Verification Override (Admin/Guru only) -->
<div id="manual-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4 no-print">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-md shadow-2xl relative">
        <button onclick="closeManualModal()" class="absolute top-5 right-5 text-slate-400 hover:text-white p-1 hover:bg-slate-800 rounded-lg">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>

        <h3 class="text-lg font-bold text-white mb-6">Verifikasi Absensi Manual</h3>

        <form onsubmit="handleManualVerificationSubmit(event)" class="space-y-4 text-slate-300">
            <!-- Class Selector -->
            <div>
                <label for="manual-class" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Kelas</label>
                <select id="manual-class" onchange="handleManualClassChange()" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                    <option value="">-- Pilih Kelas --</option>
                </select>
            </div>

            <!-- Student Selector -->
            <div>
                <label for="manual-student" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Siswa</label>
                <select id="manual-student" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold" disabled>
                    <option value="">Pilih kelas terlebih dahulu</option>
                </select>
            </div>

            <!-- Date -->
            <div>
                <label for="manual-date" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Tanggal</label>
                <input type="date" id="manual-date" onclick="this.showPicker()" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
            </div>

            <!-- Status selector -->
            <div>
                <label for="manual-status" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Status Kehadiran</label>
                <select id="manual-status" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                    <option value="Hadir">Hadir (Tepat Waktu)</option>
                    <option value="Terlambat">Terlambat</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Izin">Izin</option>
                    <option value="Alpa">Alpa</option>
                </select>
            </div>

            <!-- Notes -->
            <div>
                <label for="manual-notes" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Catatan / Keterangan (Opsional)</label>
                <input type="text" id="manual-notes" placeholder="Contoh: Membawa surat sakit" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeManualModal()" class="px-5 py-3 bg-slate-850 hover:bg-slate-800 text-slate-300 font-bold text-xs rounded-xl border border-slate-800 transition-all">Batalkan</button>
                <button type="submit" id="manual-submit-btn" class="px-5 py-3 bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-emerald-500/10 transition-all">Verifikasi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let filterStudentsList = [];
    let manualStudentsList = [];

    // Initialize dates and lists
    async function initReports() {
        const today = new Date();
        const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
        
        // Format YYYY-MM-DD using local time
        const formatDate = (date) => {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        document.getElementById('start-date').value = formatDate(firstDayOfMonth);
        document.getElementById('end-date').value = formatDate(today);
        document.getElementById('manual-date').value = formatDate(today);

        // Check user role
        const user = JSON.parse(localStorage.getItem('user'));
        const role = user && user.role ? user.role.toLowerCase() : '';

        if (role === 'siswa') {
            // Students can only see their own reports. Hide class filters.
            document.querySelectorAll('.admin-or-guru-filter, .admin-or-guru').forEach(el => el.remove());
            
            // Fetch directly
            await fetchReportsDirectly();
        } else {
            // Fetch classes for dropdown filters
            try {
                const res = await apiRequest('/classes');
                if (res && res.data) {
                    const filterSelect = document.getElementById('filter-report-class');
                    const manualSelect = document.getElementById('manual-class');
                    
                    res.data.forEach(c => {
                        const opt1 = document.createElement('option');
                        opt1.value = c.id;
                        opt1.textContent = c.nama_kelas;
                        filterSelect.appendChild(opt1);

                        const opt2 = document.createElement('option');
                        opt2.value = c.id;
                        opt2.textContent = c.nama_kelas;
                        manualSelect.appendChild(opt2);
                    });
                }
            } catch (e) {
                console.error(e);
            }
        }
        lucide.createIcons();
    }

    // Handle class filter selection change
    async function handleFilterClassChange() {
        const classSelect = document.getElementById('filter-report-class');
        const studentSelect = document.getElementById('filter-report-student');

        if (!classSelect.value) {
            studentSelect.innerHTML = '<option value="">Semua Siswa</option>';
            studentSelect.disabled = true;
            return;
        }

        studentSelect.innerHTML = '<option value="">Memuat siswa...</option>';
        studentSelect.disabled = true;

        try {
            const res = await apiRequest(`/students?class_id=${classSelect.value}`);
            if (res && res.data) {
                filterStudentsList = res.data;
                studentSelect.innerHTML = '<option value="">Semua Siswa</option>';
                filterStudentsList.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.nama_lengkap;
                    studentSelect.appendChild(opt);
                });
                studentSelect.disabled = false;
            }
        } catch (e) {
            console.error(e);
        }
    }

    // Handle manual modal class change
    async function handleManualClassChange() {
        const classSelect = document.getElementById('manual-class');
        const studentSelect = document.getElementById('manual-student');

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
                manualStudentsList = res.data;
                studentSelect.innerHTML = '<option value="">-- Pilih Siswa --</option>';
                manualStudentsList.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.nama_lengkap;
                    studentSelect.appendChild(opt);
                });
                studentSelect.disabled = false;
            }
        } catch (e) {
            console.error(e);
        }
    }

    // Query reports from API
    async function handleFilterSubmit(event) {
        event.preventDefault();
        await fetchReportsDirectly();
    }

    async function fetchReportsDirectly() {
        const startDate = document.getElementById('start-date').value;
        const endDate = document.getElementById('end-date').value;
        
        // Update printing header period text
        const formatPrintDate = (str) => new Date(str).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
        document.getElementById('print-date-range').textContent = `Periode: ${formatPrintDate(startDate)} s/d ${formatPrintDate(endDate)}`;

        const user = JSON.parse(localStorage.getItem('user'));
        const role = user && user.role ? user.role.toLowerCase() : '';

        let queryParams = `start_date=${startDate}&end_date=${endDate}`;

        if (role === 'siswa') {
            const details = JSON.parse(localStorage.getItem('details'));
            if (details && details.id) {
                queryParams += `&student_id=${details.id}`;
            }
        } else {
            const classVal = document.getElementById('filter-report-class').value;
            const studentVal = document.getElementById('filter-report-student').value;

            if (classVal) queryParams += `&class_id=${classVal}`;
            if (studentVal) queryParams += `&student_id=${studentVal}`;
        }

        const tbody = document.getElementById('reports-table-body');
        tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-slate-500 font-medium">Mencari data laporan...</td></tr>';

        try {
            const res = await apiRequest(`/reports?${queryParams}`);
            if (res && res.data) {
                tbody.innerHTML = '';

                if (res.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-slate-500 font-medium">Data absensi tidak ditemukan untuk filter ini.</td></tr>';
                    return;
                }

                res.data.forEach(rep => {
                    const localDate = new Date(rep.tanggal).toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
                    
                    const formatTime = (timeStr) => {
                        if (!timeStr || timeStr === '00:00:00') return '-';
                        return timeStr.substring(0, 5); // HH:MM
                    };

                    const jamMasuk = formatTime(rep.jam_masuk);
                    const jamPulang = formatTime(rep.jam_pulang);

                    const status = rep.status.toLowerCase();
                    let colorClass = '';
                    if (status === 'hadir') colorClass = 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20';
                    else if (status === 'terlambat') colorClass = 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
                    else if (status === 'sakit') colorClass = 'bg-orange-500/10 text-orange-400 border border-orange-500/20';
                    else if (status === 'izin') colorClass = 'bg-purple-500/10 text-purple-400 border border-purple-500/20';
                    else if (status === 'alpa') colorClass = 'bg-red-500/10 text-red-400 border border-red-500/20';

                    const studentName = rep.student ? rep.student.nama_lengkap : 'Siswa Dihapus';
                    const nis = rep.student ? rep.student.nis : '-';
                    const className = rep.student && rep.student.kelas ? rep.student.kelas.nama_kelas : '-';

                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/40 transition-colors border-b border-slate-800/40";
                    tr.innerHTML = `
                        <td class="py-3.5 px-4 font-semibold text-slate-300 text-xs">${localDate}</td>
                        <td class="py-3.5 px-4 font-mono text-xs text-slate-400">${nis}</td>
                        <td class="py-3.5 px-4 font-bold text-white">${studentName}</td>
                        <td class="py-3.5 px-4 text-brand-400 font-semibold">${className}</td>
                        <td class="py-3.5 px-4 text-center font-semibold text-slate-200">${jamMasuk}</td>
                        <td class="py-3.5 px-4 text-center font-semibold text-slate-200">${jamPulang}</td>
                        <td class="py-3.5 px-4 text-right">
                            <span class="inline-flex px-2 py-0.5 text-[10px] font-extrabold uppercase rounded-md ${colorClass}">
                                ${rep.status}
                            </span>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    // Modal Control: Manual Verification Override
    function openManualModal() {
        document.getElementById('manual-modal').classList.remove('hidden');
    }

    function closeModal() {
        closeManualModal();
    }

    function closeManualModal() {
        document.getElementById('manual-modal').classList.add('hidden');
    }

    // Manual Verification submit handler
    async function handleManualVerificationSubmit(event) {
        event.preventDefault();

        const studentId = document.getElementById('manual-student').value;
        const date = document.getElementById('manual-date').value;
        const status = document.getElementById('manual-status').value;
        const notes = document.getElementById('manual-notes').value;
        const submitBtn = document.getElementById('manual-submit-btn');

        if (!studentId) {
            showToast('Pilih siswa terlebih dahulu.', 'error');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Memproses...';

        try {
            const res = await apiRequest('/attendance/manual', {
                method: 'POST',
                body: JSON.stringify({
                    student_id: studentId,
                    tanggal: date,
                    status: status,
                    notes: notes
                })
            });

            if (res && res.status === 'success') {
                showToast(res.message || 'Verifikasi manual berhasil!', 'success');
                closeManualModal();
                await fetchReportsDirectly();
            }
        } catch (e) {
            console.error(e);
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Verifikasi';
        }
    }

    initReports();
</script>
@endsection
