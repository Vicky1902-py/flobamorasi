<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ $global_settings['app_name'] ?? 'Flobamorasi' }}</title>
    
    @if(isset($global_theme) && $global_theme->favicon_path)
        <link rel="icon" href="{{ asset($global_theme->favicon_path) }}">
    @endif

    <!-- Google Fonts (Dinamis dari Database) -->
    <link href="https://fonts.googleapis.com/css2?family={{ $global_theme->font_family ?? 'Poppins' }}:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"{{ $global_theme->font_family ?? 'Poppins' }}"', 'sans-serif'] },
                    colors: {
                        /* Mengambil warna biru dari Database, dengan fallback biru muda jika gagal */
                        primary: '{{ $global_theme->primary_color ?? '#0ea5e9' }}', 
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-white text-gray-800 flex items-center justify-center p-4 sm:p-8 font-sans">
    
    <div class="max-w-6xl w-full grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
        
        <!-- KOLOM KIRI: Branding & Ilustrasi -->
        <div class="flex flex-col h-full relative pt-8 lg:pt-0 lg:pr-10">
            
            <!-- Logo Dinamis -->
            <div class="mb-10">
                @if(isset($global_theme) && $global_theme->logo_path)
                    <!-- Jika Admin sudah upload logo, tampilkan ini -->
                    <img src="{{ asset($global_theme->logo_path) }}" alt="Logo" class="h-16 object-contain">
                @else
                    <!-- Placeholder jika Logo belum diupload Admin -->
                    <div class="inline-flex items-center justify-center border-2 border-blue-100 px-10 py-4 rounded-xl bg-blue-50/50">
                        <span class="text-2xl font-bold tracking-widest text-primary">LOGO</span>
                    </div>
                @endif
            </div>

            <!-- Teks Sambutan -->
            <div class="mb-10 z-10">
                <p class="text-gray-500 text-lg mb-2 font-medium">Selamat Datang di</p>
                <h1 class="text-4xl sm:text-[2.75rem] font-bold text-gray-900 leading-[1.2]">
                    LMS E-Book Interaktif<br>
                    Sejarah Lokal Kupang
                </h1>
            </div>

            <!-- Ilustrasi Dinamis -->
            <div class="mt-auto relative w-full pt-10">
                @if(isset($global_settings['login_illustration']) && $global_settings['login_illustration'])
                    <!-- Jika Admin sudah upload ilustrasi via Dashboard CMS, tampilkan ini -->
                    <img src="{{ asset($global_settings['login_illustration']) }}" alt="Ilustrasi Kota Kupang" class="w-full h-auto object-contain max-h-[400px]">
                @else
                    <!-- Placeholder jika Ilustrasi belum diupload Admin -->
                    <div class="w-full h-64 bg-blue-50/50 rounded-2xl flex items-center justify-center border-2 border-dashed border-blue-200">
                        <div class="text-center text-blue-400">
                            <i class="fas fa-image text-4xl mb-3 text-blue-300"></i>
                            <p class="text-sm font-medium">Tempat Ilustrasi Kota Kupang<br><span class="text-xs font-normal">(Nanti diupload via Dashboard Admin)</span></p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- KOLOM KANAN: Form Login -->
        <div class="flex justify-center lg:justify-end w-full mt-10 lg:mt-0">
            <div class="w-full max-w-md bg-white border border-gray-100 rounded-3xl p-8 sm:p-10 shadow-[0_15px_40px_rgb(14,165,233,0.08)]">
                
                <h2 class="text-2xl font-bold text-center text-gray-800 mb-8">Masuk ke Akun</h2>

                <!-- Notifikasi Error -->
                @if($errors->any())
                <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 text-sm border border-red-100 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2 text-lg"></i> 
                    <span>{{ $errors->first() }}</span>
                </div>
                @endif

                <form method="POST" action="{{ url('/login') }}">
                    @csrf
                    
                    <!-- Input Username / Email -->
                    <div class="mb-5">
                        <input type="text" name="login" value="{{ old('login') }}" class="w-full px-5 py-3.5 rounded-xl border border-gray-200 focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none text-gray-700 text-sm bg-gray-50/50 focus:bg-white" placeholder="Username / Email" required autofocus>
                    </div>

                    <!-- Input Password -->
                    <div class="mb-5">
                        <input type="password" name="password" class="w-full px-5 py-3.5 rounded-xl border border-gray-200 focus:border-primary focus:ring-4 focus:ring-primary/10 transition-all outline-none text-gray-700 text-sm bg-gray-50/50 focus:bg-white" placeholder="Password" required>
                    </div>

                    <!-- Opsi Tambahan -->
                    <div class="flex items-center justify-between mb-8">
                        <label class="flex items-center text-sm text-gray-500 cursor-pointer hover:text-gray-700 transition">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary cursor-pointer">
                            <span class="ml-2">Ingat saya</span>
                        </label>
                        <a href="#" class="text-sm text-primary hover:text-blue-700 transition font-medium">Lupa password?</a>
                    </div>

                    <!-- Tombol Masuk -->
                    <button type="submit" class="w-full bg-primary hover:bg-blue-600 text-white font-semibold py-3.5 px-4 rounded-xl shadow-lg shadow-primary/30 hover:shadow-primary/50 transition-all duration-300 transform hover:-translate-y-1">
                        Masuk
                    </button>
                </form>

                <!-- Pemisah -->
                <div class="mt-8 relative flex items-center justify-center">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-100"></div>
                    </div>
                    <div class="relative bg-white px-4 text-xs text-gray-400 font-medium">
                        atau masuk dengan
                    </div>
                </div>

                <!-- Tombol Media Sosial -->
                <div class="mt-6 flex justify-center gap-4">
                    <button class="w-12 h-12 flex items-center justify-center border border-gray-100 rounded-xl hover:bg-blue-50 hover:text-primary hover:border-blue-100 transition-all text-gray-400 shadow-sm">
                        <i class="fab fa-google text-lg"></i>
                    </button>
                    <button class="w-12 h-12 flex items-center justify-center border border-gray-100 rounded-xl hover:bg-blue-50 hover:text-primary hover:border-blue-100 transition-all text-gray-400 shadow-sm">
                        <i class="fab fa-facebook-f text-lg"></i>
                    </button>
                    <button class="w-12 h-12 flex items-center justify-center border border-gray-100 rounded-xl hover:bg-blue-50 hover:text-primary hover:border-blue-100 transition-all text-gray-400 shadow-sm">
                        <i class="fas fa-th text-lg"></i>
                    </button>
                </div>
                
                <div class="mt-8 text-center text-sm text-gray-500">
                    Belum punya akun? <a href="#" class="text-gray-800 font-medium hover:text-primary transition">Daftar di sini</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>