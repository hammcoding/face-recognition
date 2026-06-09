@extends('layouts.app')

@section('title', 'Manajemen Guru')
@section('page_name', 'Manajemen Guru')

@section('content')
<!-- Add Button Bar -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg mb-8 flex justify-end admin-only">
    <button onclick="openTeacherModal('add')" class="px-5 py-2.5 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-xs rounded-xl flex items-center gap-2 shadow-lg shadow-brand-500/10 transition-all">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Guru Baru</span>
    </button>
</div>

<!-- Teachers List Card -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-lg">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-800 text-[11px] font-bold tracking-wider uppercase text-slate-400">
                    <th class="py-3 px-4">NIP</th>
                    <th class="py-3 px-4">Nama Lengkap</th>
                    <th class="py-3 px-4">Email Akun</th>
                    <th class="py-3 px-4">Gender</th>
                    <th class="py-3 px-4">No. HP</th>
                    <th class="py-3 px-4">Alamat</th>
                    <th class="py-3 px-4">Kelas Diampu</th>
                    <th class="py-3 px-4 text-right admin-only">Aksi</th>
                </tr>
            </thead>
            <tbody id="teachers-table-body" class="divide-y divide-slate-800/50 text-sm">
                <tr>
                    <td colspan="8" class="py-10 text-center text-slate-500 font-medium">Memuat data guru...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Add / Edit Teacher -->
<div id="teacher-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 w-full max-w-lg shadow-2xl relative">
        <button onclick="closeTeacherModal()" class="absolute top-5 right-5 text-slate-400 hover:text-white p-1 hover:bg-slate-800 rounded-lg">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>

        <h3 class="text-lg font-bold text-white mb-6" id="teacher-modal-title">Tambah Guru</h3>

        <form onsubmit="handleTeacherFormSubmit(event)" class="space-y-4 text-slate-300">
            <input type="hidden" id="teacher-id">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="teacher-nip" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">NIP (Nomor Induk Pegawai)</label>
                    <input type="text" id="teacher-nip" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
                <div>
                    <label for="teacher-name" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Nama Lengkap</label>
                    <input type="text" id="teacher-name" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="teacher-email" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Email Akun</label>
                    <input type="email" id="teacher-email" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
                <div>
                    <label for="teacher-password" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2" id="teacher-password-label">Kata Sandi</label>
                    <input type="password" id="teacher-password" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="teacher-gender" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Jenis Kelamin</label>
                    <select id="teacher-gender" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label for="teacher-phone" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">No. Telepon / HP</label>
                    <input type="text" id="teacher-phone" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold">
                </div>
            </div>

            <div>
                <label for="teacher-address" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Alamat Lengkap</label>
                <textarea id="teacher-address" required rows="2" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-semibold"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeTeacherModal()" class="px-5 py-3 bg-slate-850 hover:bg-slate-800 text-slate-300 font-bold text-xs rounded-xl border border-slate-800 transition-all">Batalkan</button>
                <button type="submit" id="teacher-submit-btn" class="px-5 py-3 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-brand-500/10 transition-all">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let rawTeachers = [];

    // Fetch and render teachers
    async function fetchTeachers() {
        const tbody = document.getElementById('teachers-table-body');
        tbody.innerHTML = '<tr><td colspan="8" class="py-10 text-center text-slate-500 font-medium">Memuat data guru...</td></tr>';

        try {
            const res = await apiRequest('/teachers');
            if (res && res.data) {
                rawTeachers = res.data;
                tbody.innerHTML = '';

                if (rawTeachers.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="8" class="py-10 text-center text-slate-500 font-medium">Belum ada data guru terdaftar.</td></tr>';
                    return;
                }

                rawTeachers.forEach(teacher => {
                    const genderLabel = teacher.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan';
                    
                    // check if class relationship is loaded and exists
                    const classesAssigned = teacher.kelas && teacher.kelas.length > 0
                        ? teacher.kelas.map(k => k.nama_kelas).join(', ')
                        : 'Belum Ada';

                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-900/40 transition-colors border-b border-slate-800/40";
                    tr.innerHTML = `
                        <td class="py-4 px-4 font-semibold text-slate-300 font-mono text-xs">${teacher.nip}</td>
                        <td class="py-4 px-4 font-bold text-white">${teacher.nama}</td>
                        <td class="py-4 px-4 text-slate-400 text-xs">${teacher.user ? teacher.user.email : '-'}</td>
                        <td class="py-4 px-4 text-slate-300 text-xs">${genderLabel}</td>
                        <td class="py-4 px-4 text-slate-300 font-medium">${teacher.no_hp}</td>
                        <td class="py-4 px-4 text-slate-400 text-xs max-w-xs truncate" title="${teacher.alamat}">${teacher.alamat}</td>
                        <td class="py-4 px-4 font-bold text-brand-400">${classesAssigned}</td>
                        <td class="py-4 px-4 text-right admin-only">
                            <div class="flex items-center justify-end gap-1.5">
                                <button onclick="openTeacherModal('edit', ${teacher.id})" class="p-2 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded-lg border border-slate-700 transition-colors" title="Ubah Data">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <button onclick="deleteTeacher(${teacher.id})" class="p-2 bg-red-950/20 hover:bg-red-950/40 border border-red-500/20 hover:border-red-500/30 text-red-400 hover:text-red-300 rounded-lg transition-colors" title="Hapus Data">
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
    function openTeacherModal(mode, id = null) {
        const modal = document.getElementById('teacher-modal');
        const title = document.getElementById('teacher-modal-title');
        const passwordLabel = document.getElementById('teacher-password-label');
        const submitBtn = document.getElementById('teacher-submit-btn');

        // Reset Form
        document.getElementById('teacher-id').value = '';
        document.getElementById('teacher-nip').value = '';
        document.getElementById('teacher-name').value = '';
        document.getElementById('teacher-email').value = '';
        document.getElementById('teacher-password').value = '';
        document.getElementById('teacher-gender').value = 'L';
        document.getElementById('teacher-phone').value = '';
        document.getElementById('teacher-address').value = '';

        modal.classList.remove('hidden');

        if (mode === 'add') {
            title.textContent = 'Tambah Guru Baru';
            passwordLabel.textContent = 'Kata Sandi (Wajib)';
            document.getElementById('teacher-password').required = true;
            document.getElementById('teacher-nip').disabled = false;
        } else if (mode === 'edit' && id) {
            title.textContent = 'Ubah Data Guru';
            passwordLabel.textContent = 'Kata Sandi Baru (Kosongkan jika tidak diubah)';
            document.getElementById('teacher-password').required = false;
            document.getElementById('teacher-nip').disabled = true;

            const teacher = rawTeachers.find(t => t.id == id);
            if (teacher) {
                document.getElementById('teacher-id').value = teacher.id;
                document.getElementById('teacher-nip').value = teacher.nip;
                document.getElementById('teacher-name').value = teacher.nama;
                document.getElementById('teacher-email').value = teacher.user ? teacher.user.email : '';
                document.getElementById('teacher-gender').value = teacher.jenis_kelamin;
                document.getElementById('teacher-phone').value = teacher.no_hp;
                document.getElementById('teacher-address').value = teacher.alamat;
            }
        }
    }

    function closeTeacherModal() {
        document.getElementById('teacher-modal').classList.add('hidden');
    }

    // Submit add / edit form
    async function handleTeacherFormSubmit(event) {
        event.preventDefault();
        
        const id = document.getElementById('teacher-id').value;
        const nip = document.getElementById('teacher-nip').value;
        const name = document.getElementById('teacher-name').value;
        const email = document.getElementById('teacher-email').value;
        const password = document.getElementById('teacher-password').value;
        const gender = document.getElementById('teacher-gender').value;
        const phone = document.getElementById('teacher-phone').value;
        const address = document.getElementById('teacher-address').value;

        const bodyData = {
            nip,
            nama: name,
            email,
            jenis_kelamin: gender,
            no_hp: phone,
            alamat: address
        };
        if (password) {
            bodyData.password = password;
        }

        const submitBtn = document.getElementById('teacher-submit-btn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

        try {
            let res;
            if (id) {
                res = await apiRequest(`/teachers/${id}`, {
                    method: 'PUT',
                    body: JSON.stringify(bodyData)
                });
            } else {
                res = await apiRequest('/teachers', {
                    method: 'POST',
                    body: JSON.stringify(bodyData)
                });
            }

            if (res && res.status === 'success') {
                showToast(res.message || 'Penyimpanan berhasil!', 'success');
                closeTeacherModal();
                await fetchTeachers();
            }
        } catch (e) {
            console.error(e);
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan';
        }
    }

    // Delete Teacher
    async function deleteTeacher(id) {
        const teacher = rawTeachers.find(t => t.id == id);
        if (!teacher) return;

        if (confirm(`Apakah Anda yakin ingin menghapus data guru "${teacher.nama}"?`)) {
            try {
                const res = await apiRequest(`/teachers/${id}`, {
                    method: 'DELETE'
                });
                if (res && res.status === 'success') {
                    showToast(res.message || 'Guru berhasil dihapus.', 'success');
                    await fetchTeachers();
                }
            } catch (e) {
                console.error(e);
            }
        }
    }

    // Run Initialization
    fetchTeachers();
</script>
@endsection
