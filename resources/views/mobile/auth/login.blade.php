<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="{{ $global_theme->primary_color ?? '#43A1D5' }}">
    <title>Masuk - {{ $global_settings['app_name'] ?? 'Flobamorasi' }}</title>

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link href="https://fonts.googleapis.com/css2?family={{ $global_theme->font_family ?? 'Poppins' }}:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"{{ $global_theme->font_family ?? 'Poppins' }}"', 'sans-serif'] },
                    colors: {
                        primary: '{{ $global_theme->primary_color ?? '#43A1D5' }}',
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-[#F4F7FA] text-gray-800 font-sans flex flex-col">

    <!-- Top Brand Banner -->
    <div class="bg-gradient-to-br from-[#1C3B70] via-[#265494] to-[#43A1D5] text-white px-6 pt-10 pb-16 relative overflow-hidden">
        <div class="flex items-center justify-between mb-6">
            <a href="/" class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center text-white">
                <i class="fas fa-arrow-left text-sm"></i>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view_mode' => 'desktop']) }}" class="text-[11px] font-semibold bg-white/15 px-3 py-1 rounded-full">
                Mode Desktop
            </a>
        </div>

        @if(isset($global_theme) && $global_theme->logo_path)
            <div class="inline-block bg-white rounded-2xl px-3.5 py-2 mb-4 shadow-sm">
                <img src="{{ asset($global_theme->logo_path) }}" alt="Logo" class="h-10 object-contain">
            </div>
        @endif

        <p class="text-blue-100 text-xs font-semibold">Selamat Datang di</p>
        <h1 class="text-2xl font-extrabold leading-tight mt-0.5">{{ $global_settings['app_name'] ?? 'Flobamorasi LMS' }}</h1>
        <p class="text-blue-100 text-xs mt-1">LMS E-Book Interaktif Sejarah Lokal Kupang</p>
    </div>

    <!-- Bottom Sheet Style Login Form -->
    <div class="flex-1 bg-white -mt-8 rounded-t-[2rem] shadow-2xl px-6 pt-8 pb-8 flex flex-col">
        <h2 class="text-xl font-extrabold text-gray-800 mb-1">Masuk ke Akun</h2>
        <p class="text-xs text-gray-500 mb-6">Gunakan username atau email yang diberikan guru/admin.</p>

        @if($errors->any())
        <div class="bg-red-50 text-red-600 p-3.5 rounded-2xl mb-5 text-xs border border-red-100 flex items-center">
            <i class="fas fa-exclamation-circle mr-2.5 text-base shrink-0"></i>
            <span>{{ $errors->first() }}</span>
        </div>
        @endif

        <form method="POST" action="{{ url('/login') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1.5">Username atau Email</label>
                <div class="relative">
                    <i class="fas fa-user text-gray-400 absolute left-4 top-1/2 -translate-y-1/2 text-sm"></i>
                    <input type="text" name="login" value="{{ old('login') }}" required autofocus placeholder="Masukkan username / email"
                           class="w-full pl-11 pr-4 py-3.5 rounded-2xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <i class="fas fa-lock text-gray-400 absolute left-4 top-1/2 -translate-y-1/2 text-sm"></i>
                    <input type="password" id="mobile-password-input" name="password" required placeholder="Masukkan password"
                           class="w-full pl-11 pr-11 py-3.5 rounded-2xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none text-sm">
                    <button type="button" onclick="toggleMobilePass()" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400">
                        <i id="mobile-pass-eye" class="fas fa-eye text-sm"></i>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center text-xs text-gray-600">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-primary">
                    <span class="ml-2">Ingat saya</span>
                </label>
                <button type="button" onclick="alert('Silakan hubungi Admin/Guru kelas untuk reset password akun Anda.')" class="text-xs font-semibold text-primary">
                    Lupa password?
                </button>
            </div>

            <button type="submit" class="w-full py-4 rounded-2xl bg-gradient-to-r from-[#1C3B70] to-[#43A1D5] text-white font-extrabold text-sm shadow-lg shadow-blue-500/25 active:scale-[0.99] transition mt-2">
                Masuk Sekarang
            </button>
        </form>

        <div class="mt-auto pt-8 text-center text-[11px] text-gray-400">
            {{ $global_settings['app_name'] ?? 'Flobamorasi LMS' }} • Versi Aplikasi Mobile
        </div>
    </div>

    <script>
        function toggleMobilePass() {
            const input = document.getElementById('mobile-password-input');
            const eye = document.getElementById('mobile-pass-eye');
            if (input.type === 'password') {
                input.type = 'text';
                eye.className = 'fas fa-eye-slash text-sm';
            } else {
                input.type = 'password';
                eye.className = 'fas fa-eye text-sm';
            }
        }
    </script>
</body>
</html>
