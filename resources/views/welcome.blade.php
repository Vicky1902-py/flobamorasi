@php
    $landingPrimary = $landing_settings['primary_color'] ?? ($global_theme->primary_color ?? '#43A1D5');
    $landingLogo = $landing_settings['logo_path'] ?? ($global_theme->logo_path ?? null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $landing_settings['app_name'] ?? 'Flobamorasi LMS' }} - Platform E-Book Interaktif</title>
    
    @if(isset($global_theme) && $global_theme->favicon_path)
        <link rel="icon" href="{{ asset($global_theme->favicon_path) }}">
    @endif

    <!-- Google Fonts & FontAwesome -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] },
                    colors: {
                        primary: '{{ $landingPrimary }}',
                        secondary: '#1C3B70',
                    }
                }
            }
        }
    </script>

    <style>
        /* Motif Garis Vertikal ala Jersey Argentina */
        .bg-argentina-jersey {
            background-image: repeating-linear-gradient(
                90deg,
                rgba(255, 255, 255, 1) 0px,
                rgba(255, 255, 255, 1) 60px,
                rgba(67, 161, 213, 0.12) 60px, /* Biru Muda Celeste Transparan */
                rgba(67, 161, 213, 0.12) 120px
            );
        }
    </style>
</head>
<body class="font-sans antialiased text-gray-800 bg-gray-50 selection:bg-primary selection:text-white flex flex-col min-h-screen">

    <!-- NAVBAR -->
    <nav class="bg-white/90 backdrop-blur-md fixed w-full z-50 border-b border-gray-100 transition-all shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo -->
                <div class="flex items-center space-x-3">
                    @if($landingLogo)
                        <img src="{{ asset($landingLogo) }}" alt="Logo" class="h-10">
                    @else
                        <div class="w-10 h-10 bg-primary text-white rounded-xl flex items-center justify-center font-bold text-xl"><i class="fas fa-book-reader"></i></div>
                        <span class="font-bold text-xl text-secondary tracking-tight">{{ $landing_settings['app_name'] ?? 'Flobamorasi' }}</span>
                    @endif
                </div>
                
                <!-- Navigasi Terpisah -->
                <div class="flex items-center space-x-3 sm:space-x-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-gray-600 hover:text-primary transition">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-full border-2 border-primary text-primary text-sm font-bold hover:bg-primary hover:text-white transition-all duration-300">
                            Masuk
                        </a>
                        <!-- Tombol Daftar diubah menjadi pop-up info (karena tidak ada rute register) -->
                        <button onclick="alert('Pendaftaran akun siswa dikelola langsung oleh Admin/Guru. Silakan hubungi Admin Sekolah untuk mendapatkan akses login Anda.')" class="hidden sm:inline-flex px-5 py-2.5 rounded-full bg-primary text-white text-sm font-bold shadow-md shadow-primary/30 hover:bg-blue-500 hover:-translate-y-0.5 transition-all duration-300 items-center">
                            Daftar <i class="fas fa-user-plus ml-2"></i>
                        </button>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- HERO SECTION DENGAN TEMA JERSEY ARGENTINA -->
    <div class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden flex-1 flex items-center bg-argentina-jersey">
        <!-- Overlay putih agar teks tetap tajam -->
        <div class="absolute inset-0 bg-gradient-to-r from-white via-white/90 to-transparent z-0"></div>
        
        <!-- Background Ornamen -->
        <div class="absolute top-0 right-0 z-0 translate-x-1/3 -translate-y-1/4">
            <div class="w-[600px] h-[600px] rounded-full bg-primary/20 blur-3xl"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                
                <!-- Teks Hero -->
                <div class="text-center lg:text-left bg-white/50 backdrop-blur-sm p-6 lg:p-0 rounded-3xl lg:bg-transparent lg:backdrop-blur-none">
                    <span class="inline-block py-1 px-3 rounded-full bg-[#E5F3FA] text-primary text-xs font-bold tracking-wider uppercase mb-5 border border-[#43A1D5]/20">
                        {{ $landing_settings['hero_badge'] ?? 'Inovasi Pembelajaran Digital' }}
                    </span>
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-secondary leading-tight mb-6">
                        {!! $landing_settings['hero_title'] ?? 'Platform E-Book <span class="text-primary">Sejarah Interaktif</span>' !!}
                    </h1>
                    <p class="text-lg text-gray-600 mb-8 max-w-2xl mx-auto lg:mx-0 font-medium">
                        {{ $landing_settings['hero_subtitle'] ?? 'Jelajahi sejarah lokal dengan pengalaman belajar yang modern, interaktif, dan terintegrasi langsung antara guru dan siswa.' }}
                    </p>
                    
                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start space-y-4 sm:space-y-0 sm:space-x-4">
                        @auth
                            <a href="{{ route('dashboard') }}" class="px-8 py-3.5 rounded-xl bg-primary text-white font-bold shadow-lg shadow-primary/30 hover:bg-blue-500 transition-all hover:-translate-y-1 text-center w-full sm:w-auto">Buka Dashboard Utama</a>
                        @else
                            <!-- Tombol diarahkan ke rute login -->
                            <a href="{{ route('login') }}" class="px-8 py-3.5 rounded-xl bg-primary text-white font-bold shadow-lg shadow-primary/30 hover:bg-blue-500 transition-all hover:-translate-y-1 text-center w-full sm:w-auto">Mulai Belajar Sekarang</a>
                        @endauth
                    </div>
                </div>
                
                <!-- Gambar Hero -->
                <div class="relative mx-auto w-full max-w-lg lg:max-w-none">
                    <div class="absolute inset-0 bg-gradient-to-tr from-primary to-blue-300 rounded-[3rem] rotate-3 scale-105 opacity-30 blur-lg"></div>
                    @if(isset($landing_settings['hero_image']) && $landing_settings['hero_image'])
                        <img src="{{ asset($landing_settings['hero_image']) }}" alt="LMS Illustration" class="relative z-10 w-full h-auto rounded-[2rem] shadow-2xl border-4 border-white object-cover">
                    @else
                        <!-- Placeholder Default -->
                        <div class="relative z-10 w-full aspect-video bg-secondary rounded-[2rem] shadow-2xl border-4 border-white flex flex-col items-center justify-center text-white p-8 text-center">
                            <i class="fas fa-laptop-code text-6xl text-primary mb-4"></i>
                            <h3 class="text-xl font-bold">Area Gambar Ilustrasi</h3>
                            <p class="text-sm text-gray-400 mt-2">Gambar ini dapat diubah melalui Dashboard Admin.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- TENTANG & VIDEO SECTION -->
    <div class="bg-white py-24 border-t border-gray-100 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
                <!-- Video Edukasi / Profil -->
                <div class="order-2 lg:order-1">
                    @if(isset($landing_settings['about_video_url']) && $landing_settings['about_video_url'])
                        @php
                            $videoId = '';
                            $url = $landing_settings['about_video_url'];
                            $match = preg_match('/^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/', $url, $matches);
                            if ($match && strlen($matches[2]) == 11) { $videoId = $matches[2]; }
                        @endphp
                        
                        @if($videoId)
                            <div class="relative w-full overflow-hidden rounded-3xl shadow-xl border-8 border-gray-50 bg-black aspect-video group cursor-pointer">
                                <iframe class="absolute top-0 left-0 w-full h-full" src="https://www.youtube.com/embed/{{ $videoId }}?rel=0" frameborder="0" allowfullscreen></iframe>
                            </div>
                        @else
                            <div class="w-full rounded-3xl shadow-xl border border-gray-100 p-8 text-center bg-gray-50">
                                <i class="fas fa-video-slash text-4xl text-gray-400 mb-3"></i>
                                <p class="text-gray-500 font-medium">Link video tidak valid.</p>
                            </div>
                        @endif
                    @else
                        <div class="w-full rounded-3xl shadow-xl border border-gray-100 p-12 text-center bg-gray-50 flex flex-col items-center justify-center aspect-video">
                            <i class="fab fa-youtube text-5xl text-gray-300 mb-4"></i>
                            <h3 class="text-lg font-bold text-gray-600">Video Profil LMS</h3>
                            <p class="text-sm text-gray-400 mt-2">Tempelkan link YouTube di Pengaturan Admin untuk menampilkan video di sini.</p>
                        </div>
                    @endif
                </div>
                
                <!-- Teks Penjelasan -->
                <div class="order-1 lg:order-2">
                    <h2 class="text-3xl lg:text-4xl font-bold text-secondary mb-6">{{ $landing_settings['about_title'] ?? 'Kenapa Memilih Flobamorasi?' }}</h2>
                    <div class="prose max-w-none text-gray-600 leading-relaxed space-y-4">
                        {!! nl2br(e($landing_settings['about_description'] ?? "Flobamorasi LMS hadir untuk mengubah cara siswa mempelajari sejarah lokal dan materi akademik lainnya. \n\nDengan sistem E-Book Interaktif, guru dapat menyisipkan modul teks, video edukasi, dan dokumen PDF dalam satu alur pembelajaran yang mudah dipahami.")) !!}
                    </div>
                    
                    <div class="mt-8 grid grid-cols-2 gap-6">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-[#E5F3FA] text-primary flex items-center justify-center text-xl mb-3"><i class="fas fa-mobile-alt"></i></div>
                            <h4 class="font-bold text-gray-800">Akses Fleksibel</h4>
                            <p class="text-sm text-gray-500 mt-1">Belajar kapan saja melalui Smartphone maupun PC.</p>
                        </div>
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-[#E5F3FA] text-primary flex items-center justify-center text-xl mb-3"><i class="fas fa-layer-group"></i></div>
                            <h4 class="font-bold text-gray-800">Materi Terstruktur</h4>
                            <p class="text-sm text-gray-500 mt-1">Modul tersusun rapi untuk pengalaman belajar terbaik.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="bg-secondary text-white py-12 border-t border-blue-900 mt-auto relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center">
            <div class="mb-6 md:mb-0 text-center md:text-left">
                <div class="flex items-center justify-center md:justify-start space-x-2 mb-2">
                    <i class="fas fa-graduation-cap text-primary text-xl"></i>
                    <span class="text-xl font-bold tracking-wide">{{ $landing_settings['app_name'] ?? 'Flobamorasi' }}</span>
                </div>
                <p class="text-gray-400 text-sm">© {{ date('Y') }} Hak Cipta Dilindungi. Institusi Pendidikan Terkait.</p>
            </div>
            
            <div class="flex items-center space-x-4">
                <span class="text-sm text-gray-400">Design &amp; Developed by</span>
                <a href="https://wa.me/{{ $landing_settings['developer_wa'] ?? '6282146731290' }}" target="_blank" rel="noopener noreferrer" class="flex items-center space-x-2 bg-white/10 hover:bg-primary transition px-4 py-2 rounded-full text-sm font-semibold">
                    <i class="fab fa-whatsapp text-green-400"></i>
                    <span>{{ $landing_settings['developer_name'] ?? 'Novri Sulyintho Benu' }}</span>
                </a>
            </div>
        </div>
    </footer>

</body>
</html>