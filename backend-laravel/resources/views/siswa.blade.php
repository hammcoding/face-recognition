@extends('layouts.app')

@section('title', 'Manajemen Siswa')
@section('page_name', 'Manajemen Siswa')

@section('content')
<!-- Filter & Add Button Bar -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="flex items-center gap-3 w-full md:w-1/3">
        <label for="filter-class" class="text-xs font-bold uppercase tracking-wider text-slate-400 shrink-0">Filter Kelas</label>
        <select id="filter-class" onchange="fetchStudents()" class="w-full px-4 py-2 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-xs font-semibold">
            <option value="">Semua Kelas</option>
        </select>
    </div>
    <button onclick="openModal('add')" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-xs rounded-xl flex items-center gap-2 shadow-lg shadow-brand-500/10 transition-all admin-only">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Siswa Baru</span>
    </button>
</div>

<!-- Students List Card -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-800 text-[11px] font-bold tracking-wider uppercase text-slate-400">
                    <th class="py-3 px-4">Foto</th>
                    <th class="py-3 px-4">NIS</th>
                    <th class="py-3 px-4">Nama Lengkap</th>
                    <th class="py-3 px-4">Email Account</th>
                    <th class="py-3 px-4">Kelas</th>
                    <th class="py-3 px-4">Gender / Tgl Lahir</th>
                    <th class="py-3 px-4 text-center">Wajah</th>
                    <th class="py-3 px-4 text-right admin-only">Aksi</th>
                </tr>
            </thead>
            <tbody id="students-table-body" class="divide-y divide-slate-800/50 text-sm">
                <tr>
                    <td colspan="8" class="py-10 text-center text-slate-500 font-medium">Memuat data siswa...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add / Edit Student -->
<div id="student-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-lg shadow-2xl relative">
        <button onclick="closeModal()" class="absolute top-5 right-5 text-slate-400 hover:text-white p-1 hover:bg-slate-800 rounded-lg">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>

        <h3 class="text-lg font-bold text-white mb-6" id="modal-title">Tambah Siswa</h3>

        <form onsubmit="handleFormSubmit(event)" class="space-y-4 text-slate-300">
            <input type="hidden" id="student-id">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="student-nis" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">NIS (Nomor Induk Siswa)</label>
                    <input type="text" id="student-nis" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
                <div>
                    <label for="student-name" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Nama Lengkap</label>
                    <input type="text" id="student-name" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="student-email" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Email Akun</label>
                    <input type="email" id="student-email" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
                <div>
                    <label for="student-password" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2" id="password-label">Kata Sandi</label>
                    <input type="password" id="student-password" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="student-gender" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Jenis Kelamin</label>
                    <select id="student-gender" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label for="student-birth" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Tanggal Lahir</label>
                    <input type="date" id="student-birth" onclick="this.showPicker()" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
            </div>

            <div>
                <label for="student-class" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Pilih Kelas</label>
                <select id="student-class" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                    <option value="">Pilih Kelas</option>
                </select>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-5 py-3 bg-slate-850 hover:bg-slate-800 text-slate-300 font-bold text-xs rounded-xl border border-slate-800 transition-all">Batalkan</button>
                <button type="submit" id="modal-submit-btn" class="px-5 py-3 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-brand-500/10 transition-all">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let rawStudents = [];
    let classesList = [];

    // Load filter options & lists
    async function loadInitialData() {
        try {
            const classesRes = await apiRequest('/classes');
            if (classesRes && classesRes.data) {
                classesList = classesRes.data;
                const filterSelect = document.getElementById('filter-class');
                const formSelect = document.getElementById('student-class');
                
                classesList.forEach(c => {
                    const opt1 = document.createElement('option');
                    opt1.value = c.id;
                    opt1.textContent = c.nama_kelas;
                    filterSelect.appendChild(opt1);
                    
                    const opt2 = document.createElement('option');
                    opt2.value = c.id;
                    opt2.textContent = c.nama_kelas;
                    formSelect.appendChild(opt2);
                });
            }
            await fetchStudents();
        } catch (e) {
            console.error(e);
        }
    }

    // Fetch and render students
    async function fetchStudents() {
        const classFilter = document.getElementById('filter-class').value;
        const tbody = document.getElementById('students-table-body');
        tbody.innerHTML = '<tr><td colspan="8" class="py-10 text-center text-slate-500 font-medium">Memuat data siswa...</td></tr>';

        try {
            const endpoint = classFilter ? `/students?class_id=${classFilter}` : '/students';
            const res = await apiRequest(endpoint);
            if (res && res.data) {
                rawStudents = res.data;
                tbody.innerHTML = '';

                if (rawStudents.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="8" class="py-10 text-center text-slate-500 font-medium">Belum ada data siswa terdaftar.</td></tr>';
                    return;
                }

                rawStudents.forEach(student => {
                    const profilePhoto = student.foto 
                        ? `/storage/${student.foto}` 
                        : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';

                    const hasWajah = student.face_embeddings && student.face_embeddings.length > 0;
                    const wajahBadge = hasWajah
                        ? '<span class="inline-flex px-2 py-0.5 text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 rounded-md">TERDAFTAR</span>'
                        : '<span class="inline-flex px-2 py-0.5 text-[10px] font-bold bg-red-500/10 text-red-400 border border-red-500/20 rounded-md">BELUM</span>';

                    const genderLabel = student.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan';
                    const formatBirth = new Date(student.tanggal_lahir).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/40 transition-colors border-b border-slate-800/40";
                    tr.innerHTML = `
                        <td class="py-3 px-4">
                            <img src="${profilePhoto}" alt="" class="w-10 h-10 object-cover rounded-xl border border-slate-850 bg-slate-950">
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-300 font-mono text-xs">${student.nis}</td>
                        <td class="py-3 px-4 font-bold text-white">${student.nama_lengkap}</td>
                        <td class="py-3 px-4 text-slate-400 text-xs">${student.user ? student.user.email : '-'}</td>
                        <td class="py-3 px-4 font-semibold text-brand-400">${student.kelas ? student.kelas.nama_kelas : '-'}</td>
                        <td class="py-3 px-4 text-xs text-slate-400">
                            <div>${genderLabel}</div>
                            <div class="text-[10px] text-slate-500 mt-0.5">${formatBirth}</div>
                        </td>
                        <td class="py-3 px-4 text-center">${wajahBadge}</td>
                        <td class="py-3 px-4 text-right admin-only">
                            <div class="flex items-center justify-end gap-1.5">
                                <button onclick="openModal('edit', ${student.id})" class="p-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-lg border border-slate-700 transition-colors" title="Ubah Data">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <button onclick="deleteStudent(${student.id})" class="p-2 bg-red-950/20 hover:bg-red-950/40 border border-red-500/20 hover:border-red-500/30 text-red-400 hover:text-red-300 rounded-lg transition-colors" title="Hapus Data">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });

                // Set admin permissions
                const user = JSON.parse(localStorage.getItem('user'));
                if (user && user.role.toLowerCase() !== 'admin') {
                    document.querySelectorAll('.admin-only').forEach(el => el.remove());
                }

                lucide.createIcons();
            }
        } catch (e) {
            console.error(e);
        }
    }

    // Modal Control
    function openModal(mode, id = null) {
        const modal = document.getElementById('student-modal');
        const title = document.getElementById('modal-title');
        const passwordLabel = document.getElementById('password-label');
        const submitBtn = document.getElementById('modal-submit-btn');

        // Reset Form
        document.getElementById('student-id').value = '';
        document.getElementById('student-nis').value = '';
        document.getElementById('student-name').value = '';
        document.getElementById('student-email').value = '';
        document.getElementById('student-password').value = '';
        document.getElementById('student-gender').value = 'L';
        document.getElementById('student-birth').value = '';
        document.getElementById('student-class').value = '';

        modal.classList.remove('hidden');

        if (mode === 'add') {
            title.textContent = 'Tambah Siswa Baru';
            passwordLabel.textContent = 'Kata Sandi (Wajib)';
            document.getElementById('student-password').required = true;
            document.getElementById('student-nis').disabled = false;
        } else if (mode === 'edit' && id) {
            title.textContent = 'Ubah Data Siswa';
            passwordLabel.textContent = 'Kata Sandi Baru (Kosongkan jika tidak diubah)';
            document.getElementById('student-password').required = false;
            document.getElementById('student-nis').disabled = true;

            const student = rawStudents.find(s => s.id == id);
            if (student) {
                document.getElementById('student-id').value = student.id;
                document.getElementById('student-nis').value = student.nis;
                document.getElementById('student-name').value = student.nama_lengkap;
                document.getElementById('student-email').value = student.user ? student.user.email : '';
                document.getElementById('student-gender').value = student.jenis_kelamin;
                document.getElementById('student-birth').value = student.tanggal_lahir;
                document.getElementById('student-class').value = student.class_id || '';
            }
        }
    }

    function closeModal() {
        document.getElementById('student-modal').classList.add('hidden');
    }

    // Submit add / edit form
    async function handleFormSubmit(event) {
        event.preventDefault();
        
        const id = document.getElementById('student-id').value;
        const nis = document.getElementById('student-nis').value;
        const name = document.getElementById('student-name').value;
        const email = document.getElementById('student-email').value;
        const password = document.getElementById('student-password').value;
        const gender = document.getElementById('student-gender').value;
        const birth = document.getElementById('student-birth').value;
        const classId = document.getElementById('student-class').value;

        const bodyData = {
            nis,
            nama_lengkap: name,
            email,
            jenis_kelamin: gender,
            tanggal_lahir: birth,
            class_id: classId
        };
        if (password) {
            bodyData.password = password;
        }

        const submitBtn = document.getElementById('modal-submit-btn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

        try {
            let res;
            if (id) {
                res = await apiRequest(`/students/${id}`, {
                    method: 'PUT',
                    body: JSON.stringify(bodyData)
                });
            } else {
                res = await apiRequest('/students', {
                    method: 'POST',
                    body: JSON.stringify(bodyData)
                });
            }

            if (res && res.status === 'success') {
                showToast(res.message || 'Penyimpanan berhasil!', 'success');
                closeModal();
                await fetchStudents();
            }
        } catch (e) {
            console.error(e);
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan';
        }
    }

    // Delete Student
    async function deleteStudent(id) {
        const student = rawStudents.find(s => s.id == id);
        if (!student) return;

        if (confirm(`Apakah Anda yakin ingin menghapus data siswa "${student.nama_lengkap}"? Tindakan ini juga akan menghapus database biometrik wajah siswa.`)) {
            try {
                const res = await apiRequest(`/students/${id}`, {
                    method: 'DELETE'
                });
                if (res && res.status === 'success') {
                    showToast(res.message || 'Siswa berhasil dihapus.', 'success');
                    await fetchStudents();
                }
            } catch (e) {
                console.error(e);
            }
        }
    }

    // Run Initialization
    loadInitialData();
</script>
@endsection
