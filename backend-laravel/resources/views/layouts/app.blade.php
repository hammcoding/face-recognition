<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Face Recognition System') - SD 7 Konoha</title>
    
    <!-- Google Fonts: Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f0f2fe',
                            100: '#e5e8fc',
                            200: '#d0d6fb',
                            300: '#adb8f7',
                            400: '#8391f2',
                            500: '#6366f1', // Indigo Primary
                            600: '#4f46e5',
                            700: '#3b2fc9',
                            800: '#2f27a3',
                            900: '#2a2583',
                            950: '#19154f',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Auth Guard (Client-side) -->
    <script>
        (function() {
            const token = localStorage.getItem('token');
            const userStr = localStorage.getItem('user');
            const currentPath = window.location.pathname;

            if (!token && currentPath !== '/login') {
                window.location.href = '/login';
                return;
            }

            if (token && currentPath === '/login') {
                window.location.href = '/dashboard';
                return;
            }

            if (userStr) {
                const user = JSON.parse(userStr);
                const role = user.role ? user.role.toLowerCase() : '';

                // Students can only access /laporan
                if (role === 'siswa' && currentPath !== '/laporan') {
                    window.location.href = '/laporan';
                }
                
                // Teachers cannot access admin-only pages (registrasi, guru list, kelas list)
                // but CAN access /monitor and /siswa
                if (role === 'guru') {
                    const blocked = ['/registrasi-wajah', '/guru', '/kelas'];
                    if (blocked.includes(currentPath)) {
                        window.location.href = '/dashboard';
                    }
                }
            }
        })();
    </script>
    
    <style>
        body {
            font-family: 'Outfit', 'Inter', sans-serif;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #0f172a;
        }
        ::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }
        /* Make webkit date input calendar indicator white and show pointer cursor */
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
        }
    </style>
    @yield('styles')
</head>
<body class="h-full flex overflow-hidden bg-slate-950 text-slate-100">

    <!-- Global Toast Container -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <!-- Layout Shell -->
    <div class="flex flex-1 w-full h-full overflow-hidden">
        
        <!-- Sidebar Navigation -->
        <aside id="sidebar" class="hidden md:flex md:flex-col w-72 bg-slate-900 border-r border-slate-800 shrink-0">
            <!-- Sidebar Header -->
            <div class="p-6 border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-brand-500/10 text-brand-500 rounded-xl">
                        <i data-lucide="scan-face" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-white tracking-wide">SD 7 KONOHA</h2>
                        <p class="text-xs text-slate-400 font-medium">Face Recognition System</p>
                    </div>
                </div>
            </div>

            <!-- User Info Card -->
            <div class="px-6 py-4 border-b border-slate-800 bg-slate-900/50">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center font-bold text-brand-400 border border-slate-700" id="user-avatar">
                        U
                    </div>
                    <div class="overflow-hidden">
                        <h4 class="text-sm font-semibold text-white truncate" id="user-display-name">Loading...</h4>
                        <span class="inline-flex px-2 py-0.5 mt-1 text-[10px] font-bold tracking-wider uppercase bg-brand-500/10 text-brand-400 rounded-md border border-brand-500/20" id="user-role-badge">
                            ROLE
                        </span>
                    </div>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-4 space-y-1.5 overflow-y-auto" id="nav-links">
                <!-- Links will be dynamically adjusted by JS role check -->
                <a href="/dashboard" data-page="dashboard" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    <span>Dashboard</span>
                </a>
                <a href="/terminal" data-page="terminal" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200">
                    <i data-lucide="webcam" class="w-5 h-5"></i>
                    <span>Terminal Presensi</span>
                </a>
                <a href="/monitor" data-page="monitor" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200 admin-or-guru">
                    <i data-lucide="activity" class="w-5 h-5"></i>
                    <span>Monitor Absensi</span>
                </a>
                <a href="/registrasi-wajah" data-page="registrasi-wajah" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200 admin-only">
                    <i data-lucide="user-cog" class="w-5 h-5"></i>
                    <span>Registrasi Wajah</span>
                </a>
                <a href="/siswa" data-page="siswa" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200 admin-or-guru">
                    <i data-lucide="users" class="w-5 h-5"></i>
                    <span>Data Siswa</span>
                </a>
                <a href="/guru" data-page="guru" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200 admin-only">
                    <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                    <span>Data Guru</span>
                </a>
                <a href="/kelas" data-page="kelas" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200 admin-only">
                    <i data-lucide="door-open" class="w-5 h-5"></i>
                    <span>Data Kelas</span>
                </a>
                <a href="/laporan" data-page="laporan" class="nav-item flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 font-medium transition-all duration-200">
                    <i data-lucide="file-spreadsheets" class="w-5 h-5"></i>
                    <span>Laporan Kehadiran</span>
                </a>
            </nav>

            <!-- Sidebar Footer / Logout -->
            <div class="p-4 border-t border-slate-800">
                <button onclick="handleLogout()" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-red-400 hover:text-red-300 hover:bg-red-500/10 font-medium transition-all duration-200">
                    <i data-lucide="log-out" class="w-5 h-5"></i>
                    <span>Keluar / Logout</span>
                </button>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex flex-col flex-1 h-full overflow-hidden bg-slate-950">
            <!-- Header bar for responsive toggle / mobile -->
            <header class="h-16 border-b border-slate-800 bg-slate-900 flex items-center justify-between px-6 md:px-8">
                <div class="flex items-center gap-4">
                    <button id="sidebar-toggle" onclick="toggleMobileSidebar()" class="p-2 hover:bg-slate-800 rounded-lg text-slate-400 hover:text-white md:hidden transition-colors">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                    <h1 class="text-xl font-bold text-white tracking-wide">@yield('page_name', 'Sistem Absensi')</h1>
                </div>
                <!-- Profile dropdown wrapper -->
                <div class="flex items-center gap-3">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-white" id="header-user-name">Loading...</p>
                        <p class="text-[11px] text-slate-400 font-medium" id="header-user-email">...</p>
                    </div>
                </div>
            </header>

            <!-- Main Scrollable Content Container -->
            <main class="flex-1 overflow-y-auto p-6 md:p-8 bg-slate-950">
                @yield('content')
            </main>
        </div>
        
    </div>

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebar-backdrop" onclick="toggleMobileSidebar()" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 hidden transition-opacity duration-300 opacity-0 pointer-events-none md:hidden"></div>

    <!-- Base JS Library Helper Functions -->
    <script>
        // Set active navigation tab
        const path = window.location.pathname;
        const pageName = path.substring(1) || 'dashboard';
        const activeNav = document.querySelector(`.nav-item[data-page="${pageName}"]`);
        if (activeNav) {
            activeNav.classList.remove('text-slate-400', 'hover:text-white', 'hover:bg-slate-800/50');
            activeNav.classList.add('bg-brand-500', 'text-white', 'shadow-lg', 'shadow-brand-500/25');
        }

        // Toggle mobile sidebar
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            
            if (sidebar.classList.contains('hidden')) {
                // Open mobile sidebar
                sidebar.classList.remove('hidden', 'md:flex');
                sidebar.classList.add('fixed', 'inset-y-0', 'left-0', 'z-50', 'flex', 'shadow-2xl');
                backdrop.classList.remove('hidden');
                setTimeout(() => {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100', 'pointer-events-auto');
                }, 50);
            } else {
                // Close mobile sidebar
                sidebar.classList.add('hidden', 'md:flex');
                sidebar.classList.remove('fixed', 'inset-y-0', 'left-0', 'z-50', 'shadow-2xl');
                backdrop.classList.remove('opacity-100', 'pointer-events-auto');
                backdrop.classList.add('opacity-0');
                setTimeout(() => {
                    backdrop.classList.add('hidden');
                }, 300);
            }
        }

        // Populate User Data on UI elements
        const userDataStr = localStorage.getItem('user');
        if (userDataStr) {
            const user = JSON.parse(userDataStr);
            const role = user.role ? user.role.toLowerCase() : '';
            
            document.getElementById('user-display-name').textContent = user.name;
            document.getElementById('header-user-name').textContent = user.name;
            document.getElementById('header-user-email').textContent = user.email;
            
            const initials = user.name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
            document.getElementById('user-avatar').textContent = initials;
            
            const roleBadge = document.getElementById('user-role-badge');
            roleBadge.textContent = user.role || 'GUEST';

            // Role-based Nav filtering in DOM
            if (role === 'siswa') {
                document.querySelectorAll('.admin-only, .admin-or-guru').forEach(el => el.remove());
                document.querySelectorAll('.nav-item').forEach(el => {
                    if (el.getAttribute('data-page') !== 'laporan') {
                        el.remove();
                    }
                });
            } else if (role === 'guru') {
                document.querySelectorAll('.admin-only').forEach(el => el.remove());
            }
        }

        // API Request Helper
        async function apiRequest(endpoint, options = {}) {
            const token = localStorage.getItem('token');
            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...(token ? { 'Authorization': `Bearer ${token}` } : {}),
                ...(options.headers || {})
            };

            const url = endpoint.startsWith('http') ? endpoint : `/api${endpoint}`;
            const config = {
                ...options,
                headers
            };

            try {
                const response = await fetch(url, config);
                const data = await response.json();
                
                if (response.status === 401) {
                    showToast('Sesi Anda telah berakhir, silakan login kembali.', 'error');
                    localStorage.clear();
                    setTimeout(() => window.location.href = '/login', 2000);
                    return null;
                }
                
                if (!response.ok) {
                    throw new Error(data.message || 'Terjadi kesalahan sistem.');
                }
                return data;
            } catch (err) {
                showToast(err.message || 'Koneksi ke server gagal.', 'error');
                err.toastShown = true;
                throw err;
            }
        }

        // Global Toast Notification Helper
        function showToast(message, type = 'success', duration = 4000) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            
            const colorClass = type === 'success' 
                ? 'bg-emerald-950 border-emerald-500/30 text-emerald-300' 
                : type === 'error'
                ? 'bg-red-950 border-red-500/30 text-red-300'
                : 'bg-amber-950 border-amber-500/30 text-amber-300';
                
            const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'alert-triangle' : 'info';
            
            toast.className = `flex items-center gap-3 px-4 py-3 rounded-xl border ${colorClass} shadow-xl max-w-sm pointer-events-auto transform translate-y-2 opacity-0 transition-all duration-300`;
            toast.innerHTML = `
                <i data-lucide="${icon}" class="w-5 h-5 shrink-0"></i>
                <p class="text-sm font-semibold">${message}</p>
                <button class="ml-auto p-1 hover:bg-white/10 rounded" onclick="this.parentElement.remove()">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            `;
            
            container.appendChild(toast);
            lucide.createIcons({ attrs: { class: 'w-5 h-5 shrink-0' } });
            
            // Animation trigger
            setTimeout(() => {
                toast.classList.remove('translate-y-2', 'opacity-0');
                toast.classList.add('translate-y-0', 'opacity-100');
            }, 50);
            
            // Auto-cleanup
            setTimeout(() => {
                toast.classList.add('translate-y-2', 'opacity-0');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, duration);
        }

        // Logout function
        async function handleLogout() {
            try {
                await apiRequest('/logout', { method: 'POST' });
            } catch (e) {
                // Ignore API failure and clear storage anyway
            }
            localStorage.clear();
            window.location.href = '/login';
        }

        // Initialize Lucide Icons for base layout
        lucide.createIcons();
    </script>
    @yield('scripts')
</body>
</html>
