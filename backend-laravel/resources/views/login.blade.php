<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Sistem - SD 7 Konoha</title>
    
    <!-- Google Fonts: Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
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
                            950: '#19154f',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Early Auth Check (Client-side) -->
    <script>
        if (localStorage.getItem('token')) {
            window.location.href = '/dashboard';
        }
    </script>
</head>
<body class="h-full flex flex-col justify-center items-center p-4 bg-slate-950">

    <!-- Login Card Container -->
    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl relative overflow-hidden">
        <!-- Accent Glow -->
        <div class="absolute -top-32 -right-32 w-64 h-64 bg-brand-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-32 -left-32 w-64 h-64 bg-emerald-500/5 rounded-full blur-3xl pointer-events-none"></div>

        <!-- Header logo/meta -->
        <div class="flex flex-col items-center mb-8">
            <div class="p-3 bg-brand-500/10 text-brand-500 rounded-2xl mb-4 border border-brand-500/20">
                <i data-lucide="scan-face" class="w-10 h-10"></i>
            </div>
            <h2 class="text-2xl font-bold text-white tracking-wide">SD 7 KONOHA</h2>
            <p class="text-sm text-slate-400 font-medium mt-1">Sistem Absensi Pengenalan Wajah</p>
        </div>

        <!-- Notification Banner -->
        <div id="error-banner" class="hidden mb-6 p-4 rounded-2xl bg-red-950/50 border border-red-500/30 text-red-300 text-sm font-medium flex items-center gap-3">
            <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 text-red-400"></i>
            <span id="error-message">Terjadi kesalahan.</span>
        </div>

        <!-- Form -->
        <form onsubmit="handleLogin(event)" class="space-y-6">
            <!-- Email Field -->
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-300 mb-2">Alamat Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-500">
                        <i data-lucide="mail" class="w-5 h-5"></i>
                    </div>
                    <input type="email" id="email" required autocomplete="email" placeholder="nama@email.com" 
                        class="block w-full pl-11 pr-4 py-3.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-brand-500/50 focus:border-brand-500 transition-all font-medium text-sm">
                </div>
            </div>

            <!-- Password Field -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label for="password" class="block text-sm font-semibold text-slate-300">Kata Sandi</label>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-500">
                        <i data-lucide="lock" class="w-5 h-5"></i>
                    </div>
                    <input type="password" id="password" required autocomplete="current-password" placeholder="••••••••" 
                        class="block w-full pl-11 pr-12 py-3.5 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-brand-500/50 focus:border-brand-500 transition-all font-medium text-sm">
                    <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-500 hover:text-slate-300">
                        <i id="password-toggle-icon" data-lucide="eye" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="submit-btn" 
                class="w-full py-4 bg-brand-500 hover:bg-brand-600 active:bg-brand-700 text-white font-bold rounded-xl shadow-lg shadow-brand-500/20 hover:shadow-brand-500/30 transition-all flex items-center justify-center gap-3">
                <span>Masuk Ke Sistem</span>
                <i data-lucide="log-in" class="w-5 h-5"></i>
            </button>
        </form>
    </div>

    <!-- Page Footer -->
    <p class="text-xs text-slate-600 mt-8 font-medium">Sistem Kehadiran Biometrik &copy; 2026 SD 7 Konoha</p>

    <!-- Page Scripts -->
    <script>
        // Toggle password visibility
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('password-toggle-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                passwordInput.type = 'password';
                toggleIcon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }

        // Handle Login POST request
        async function handleLogin(event) {
            event.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const submitBtn = document.getElementById('submit-btn');
            const errorBanner = document.getElementById('error-banner');
            const errorMessage = document.getElementById('error-message');
            
            // Set loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Memproses Masuk...</span>
            `;
            errorBanner.classList.add('hidden');

            try {
                const response = await fetch('/api/login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ email, password })
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Alamat email atau kata sandi salah.');
                }

                // Save Token
                localStorage.setItem('token', data.data.token);

                // Fetch full profile info
                const profileRes = await fetch('/api/profile', {
                    headers: {
                        'Authorization': `Bearer ${data.data.token}`,
                        'Accept': 'application/json'
                    }
                });
                const profileData = await profileRes.json();

                if (profileRes.ok && profileData.status === 'success') {
                    // Combine role directly inside user for helper checks
                    const userObj = {
                        ...profileData.data.user,
                        role: profileData.data.user.role
                    };
                    localStorage.setItem('user', JSON.stringify(userObj));
                    localStorage.setItem('details', JSON.stringify(profileData.data.details));

                    const role = userObj.role.toLowerCase();
                    if (role === 'siswa') {
                        window.location.href = '/laporan';
                    } else {
                        window.location.href = '/dashboard';
                    }
                } else {
                    throw new Error('Gagal memuat profil pengguna.');
                }

            } catch (err) {
                // Display error banner
                errorMessage.textContent = err.message;
                errorBanner.classList.remove('hidden');
                
                // Reset submit button
                submitBtn.disabled = false;
                submitBtn.innerHTML = `
                    <span>Masuk Ke Sistem</span>
                    <i data-lucide="log-in" class="w-5 h-5"></i>
                `;
                lucide.createIcons();
            }
        }

        // Initialize Icons
        lucide.createIcons();
    </script>
</body>
</html>
