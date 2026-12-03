<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $global_settings['app_name'] ?? 'Flobamorasi')</title>
    
    @if(isset($global_theme) && $global_theme->favicon_path)
        <link rel="icon" href="{{ asset($global_theme->favicon_path) }}">
    @endif

    <!-- Dinamis Font Keluarga dari Database -->
    <link href="https://fonts.googleapis.com/css2?family={{ $global_theme->font_family ?? 'Poppins' }}:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS CDN dengan Injeksi Variabel Tema Dinamis -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"{{ $global_theme->font_family ?? 'Poppins' }}"', 'sans-serif'],
                    },
                    colors: {
                        primary: '{{ $global_theme->primary_color ?? '#CE1126' }}',
                        secondary: '{{ $global_theme->secondary_color ?? '#ffffff' }}',
                    }
                }
            }
        }
    </script>
    @stack('styles')
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased flex h-screen overflow-hidden">
    
    <!-- Area Sidebar Dinamis -->
    <aside class="w-72 bg-white shadow-xl h-full flex flex-col hidden md:flex z-20">
        
        <!-- Logo Area -->
        <div class="h-20 flex items-center justify-center border-b border-gray-100 px-6">
            @if(isset($global_theme) && $global_theme->logo_path)
                <img src="{{ asset($global_theme->logo_path) }}" alt="Logo" class="max-h-12">
            @else
                <h1 class="text-2xl font-bold text-primary">{{ $global_settings['app_name'] ?? 'Flobamorasi' }}</h1>
            @endif
        </div>
        
        <!-- Menu Navigasi Dinamis -->
        <nav class="flex-1 p-6 space-y-3 overflow-y-auto">
            
            <a href="/dashboard" class="flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition duration-300 {{ request()->is('dashboard') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-home w-5 text-center"></i> <span>Dashboard Utama</span>
            </a>
            
            <!-- ======================================= -->
            <!-- TAMBAHAN: MENU KHUSUS SISWA -->
            <!-- ======================================= -->
            @if(auth()->user()->hasRole('Siswa'))
            <a href="{{ route('siswa.assignments.index') }}" class="flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition duration-300 {{ request()->routeIs('siswa.assignments.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-clipboard-list w-5 text-center"></i> <span>Tugas Saya</span>
            </a>
            @endif
            <!-- ======================================= -->
            
            @if(auth()->user()->hasRole('Superadmin'))
            <a href="{{ route('academics.index') }}" class="flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition duration-300 {{ request()->routeIs('academics.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-graduation-cap w-5 text-center"></i> <span>Data Akademik</span>
            </a>
            @endif
            
            @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Guru'))
            <a href="{{ route('ebooks.index') }}" class="flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition duration-300 {{ request()->routeIs('ebooks.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-book w-5 text-center"></i> <span>Pustaka E-Book</span>
            </a>
            
            <!-- ======================================= -->
            <!-- MENU BARU: MANAJEMEN TUGAS DISISIPKAN DI SINI -->
            <!-- ======================================= -->
            <a href="{{ route('assignments.index') }}" class="flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition duration-300 {{ request()->routeIs('assignments.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-tasks w-5 text-center"></i> <span>Manajemen Tugas</span>
            </a>
            @endif

            @if(auth()->user()->hasRole('Superadmin'))
            <a href="{{ route('users.index') }}" class="flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition duration-300 {{ request()->routeIs('users.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-users w-5 text-center"></i> <span>Manajemen Pengguna</span>
            </a>
            
            <a href="{{ route('settings.index') }}" class="flex items-center space-x-3 px-4 py-3.5 rounded-xl font-medium transition duration-300 {{ request()->routeIs('settings.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-cog w-5 text-center"></i> <span>Pengaturan Sistem</span>
            </a>
            @endif
            
            <!-- Area Bawah (Lihat Web & Keluar) -->
            <div class="mt-8 border-t border-gray-100 pt-6 space-y-2">
                <a href="/" target="_blank" class="flex items-center space-x-3 px-4 py-3.5 text-gray-600 hover:text-primary hover:bg-blue-50 rounded-xl font-medium transition duration-300">
                    <i class="fas fa-globe w-5 text-center"></i> <span>Lihat Laman Publik</span>
                </a>
                
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center space-x-3 px-4 py-3.5 text-gray-500 hover:text-red-500 hover:bg-red-50 rounded-xl font-medium transition duration-300">
                        <i class="fas fa-sign-out-alt w-5 text-center"></i> <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>

        </nav>
    </aside>

    <!-- Area Konten Utama -->
    <main class="flex-1 flex flex-col h-full relative overflow-hidden">
        
        <!-- Topbar Mewah -->
        <header class="h-20 bg-white/80 backdrop-blur-md border-b border-gray-100 flex items-center justify-between px-8 z-10">
            <button class="md:hidden text-gray-500 hover:text-primary transition">
                <i class="fas fa-bars text-2xl"></i>
            </button>
            
            <div class="ml-auto flex items-center space-x-5">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-gray-700">{{ auth()->user()->name ?? 'Pengguna' }}</p>
                    <p class="text-xs text-primary font-medium">{{ auth()->user()->role->name ?? 'Role Tidak Diketahui' }}</p>
                </div>
                <!-- Avatar Inisial Dinamis dengan Warna Tema -->
                <div class="w-11 h-11 rounded-full bg-gradient-to-tr from-primary to-red-400 text-white flex items-center justify-center font-bold shadow-md shadow-primary/30 border-2 border-white">
                    {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
                </div>
            </div>
        </header>

        <!-- Area View Berubah-ubah (Yield) -->
        <div class="flex-1 overflow-y-auto p-6 md:p-10 bg-gray-50/50">
            @yield('content')
        </div>

    </main>

    @stack('scripts')
</body>
</html>