@extends('layouts.app')

@section('title', 'Manajemen Kelas')
@section('page_name', 'Manajemen Kelas')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left Column: Classes Table -->
    <div class="lg:col-span-2 flex flex-col gap-6">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl">
            <h3 class="text-base font-bold text-white mb-6 border-b border-slate-800 pb-4">Daftar Kelas</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 text-[11px] font-bold tracking-wider uppercase text-slate-400">
                            <th class="py-3 px-4">Nama Kelas</th>
                            <th class="py-3 px-4">Wali Kelas / Wali</th>
                            <th class="py-3 px-4">NIP Wali Kelas</th>
                        </tr>
                    </thead>
                    <tbody id="classes-table-body" class="divide-y divide-slate-800/50 text-sm">
                        <tr>
                            <td colspan="3" class="py-10 text-center text-slate-500 font-medium">Memuat data kelas...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Add Class Form (Admin Only) -->
    <div class="lg:col-span-1 flex flex-col gap-6 admin-only">
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl">
            <h3 class="text-base font-bold text-white mb-6 border-b border-slate-800 pb-4">Buat Kelas Baru</h3>

            <form onsubmit="handleClassSubmit(event)" class="space-y-4 text-slate-300">
                <!-- Class Name -->
                <div>
                    <label for="class-name" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Nama Kelas</label>
                    <input type="text" id="class-name" required placeholder="Contoh: Kelas 6" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>

                <!-- Teacher Selector -->
                <div>
                    <label for="class-teacher" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Wali Kelas (Guru)</label>
                    <select id="class-teacher" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                        <option value="">Memuat guru...</option>
                    </select>
                </div>

                <!-- Submit Button -->
                <div class="pt-4">
                    <button type="submit" id="class-submit-btn" class="w-full py-3 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-brand-500/10 flex items-center justify-center gap-2 transition-all">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Buat Kelas</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    let classesList = [];
    let teachersList = [];

    // Fetch and render classes
    async function fetchClasses() {
        const tbody = document.getElementById('classes-table-body');
        tbody.innerHTML = '<tr><td colspan="3" class="py-10 text-center text-slate-500 font-medium">Memuat data kelas...</td></tr>';

        try {
            const res = await apiRequest('/classes');
            if (res && res.data) {
                classesList = res.data;
                tbody.innerHTML = '';

                if (classesList.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="3" class="py-10 text-center text-slate-500 font-medium">Belum ada data kelas terdaftar.</td></tr>';
                    return;
                }

                classesList.forEach(c => {
                    const teacherName = c.teacher ? c.teacher.nama : 'Belum Ditentukan';
                    const teacherNip = c.teacher ? c.teacher.nip : '-';

                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/40 transition-colors border-b border-slate-800/40";
                    tr.innerHTML = `
                        <td class="py-4 px-4 font-bold text-white">${c.nama_kelas}</td>
                        <td class="py-4 px-4 font-semibold text-brand-400">${teacherName}</td>
                        <td class="py-4 px-4 text-slate-400 font-mono text-xs">${teacherNip}</td>
                    `;
                    tbody.appendChild(tr);
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    // Fetch teachers for select box
    async function loadTeachers() {
        try {
            const res = await apiRequest('/teachers');
            if (res && res.data) {
                teachersList = res.data;
                const select = document.getElementById('class-teacher');
                select.innerHTML = '<option value="">-- Pilih Wali Kelas --</option>';
                
                teachersList.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = t.id;
                    opt.textContent = t.nama + ' (NIP: ' + t.nip + ')';
                    select.appendChild(opt);
                });
            }
        } catch (e) {
            console.error(e);
        }
    }

    // Handle create class submit
    async function handleClassSubmit(event) {
        event.preventDefault();

        const name = document.getElementById('class-name').value;
        const teacherId = document.getElementById('class-teacher').value;
        const submitBtn = document.getElementById('class-submit-btn');

        submitBtn.disabled = true;
        submitBtn.textContent = 'Memproses...';

        try {
            const res = await apiRequest('/classes', {
                method: 'POST',
                body: JSON.stringify({
                    nama_kelas: name,
                    teacher_id: teacherId
                })
            });

            if (res && res.status === 'success') {
                showToast(res.message || 'Kelas berhasil dibuat!', 'success');
                
                // Clear fields
                document.getElementById('class-name').value = '';
                document.getElementById('class-teacher').value = '';
                
                await fetchClasses();
            }
        } catch (e) {
            console.error(e);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = `
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Buat Kelas</span>
            `;
            lucide.createIcons();
        }
    }

    // Check user roles and initialize
    async function init() {
        const user = JSON.parse(localStorage.getItem('user'));
        const role = user && user.role ? user.role.toLowerCase() : '';

        await fetchClasses();
        
        if (role === 'admin') {
            await loadTeachers();
        } else {
            document.querySelectorAll('.admin-only').forEach(el => el.remove());
        }
        lucide.createIcons();
    }

    init();
</script>
@endsection
