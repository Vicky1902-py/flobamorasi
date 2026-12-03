@php
    $landingPrimary = $landing_settings['primary_color'] ?? ($global_theme->primary_color ?? '#43A1D5');
    $landingLogo = $landing_settings['logo_path'] ?? ($global_theme->logo_path ?? null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="{{ $landingPrimary }}">
    <title>{{ $landing_settings['app_name'] ?? 'Flobamorasi LMS' }}</title>

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    @if(isset($global_theme) && $global_theme->favicon_path)
        <link rel="icon" href="{{ asset($global_theme->favicon_path) }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
</head>
<body class="font-sans antialiased bg-[#F4F7FA] text-gray-800 min-h-screen flex flex-col">

    <!-- Mobile App Top Navbar -->
    <nav class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-gray-100 px-4 h-16 flex items-center justify-between shadow-xs">
        <div class="flex items-center space-x-2.5">
            @if($landingLogo)
                <img src="{{ asset($landingLogo) }}" alt="Logo" class="h-9">
            @else
                <div class="w-9 h-9 bg-gradient-to-tr from-secondary to-primary text-white rounded-xl flex items-center justify-center font-bold">
                    <i class="fas fa-book-reader"></i>
                </div>
                <span class="font-extrabold text-base text-secondary">{{ $landing_settings['app_name'] ?? 'Flobamorasi' }}</span>
            @endif
        </div>

        <div class="flex items-center space-x-2">
            @auth
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-full bg-primary text-white text-xs font-bold shadow-sm">
                    Buka Aplikasi
                </a>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 rounded-full bg-primary text-white text-xs font-bold shadow-sm">
                    Masuk
                </a>
            @endauth
        </div>
    </nav>

    <!-- Hero Mobile Card ala Super-App -->
    <section class="bg-gradient-to-b from-[#1C3B70] via-[#265494] to-[#43A1D5] text-white px-5 pt-6 pb-12 rounded-b-[2rem] shadow-lg">
        <span class="inline-block py-1 px-3 rounded-full bg-white/15 border border-white/25 text-[10px] font-bold tracking-wider uppercase mb-3">
            {{ $landing_settings['hero_badge'] ?? 'INOVASI PEMBELAJARAN DIGITAL' }}
        </span>
        <h1 class="text-2xl font-extrabold leading-snug mb-3">
            {!! $landing_settings['hero_title'] ?? 'E-Book Interaktif Sejarah Lokal Kupang' !!}
        </h1>
        <p class="text-blue-100 text-xs leading-relaxed mb-5">
            {{ $landing_settings['hero_subtitle'] ?? 'Jelajahi sejarah lokal dengan pengalaman belajar interaktif langsung dari ponsel Anda.' }}
        </p>

        @if(isset($landing_settings['hero_image']) && $landing_settings['hero_image'])
            <div class="rounded-2xl overflow-hidden shadow-xl border-2 border-white/30 mb-5 bg-white">
                <img src="{{ asset($landing_settings['hero_image']) }}" alt="Hero Flobamorasi" class="w-full h-44 object-cover">
            </div>
        @endif

        <div class="flex gap-3">
            @auth
                <a href="{{ route('dashboard') }}" class="flex-1 py-3.5 rounded-2xl bg-white text-secondary font-extrabold text-sm text-center shadow-md active:scale-95 transition">
                    Masuk Dashboard <i class="fas fa-arrow-right ml-1"></i>
                </a>
            @else
                <a href="{{ route('login') }}" class="flex-1 py-3.5 rounded-2xl bg-white text-secondary font-extrabold text-sm text-center shadow-md active:scale-95 transition">
                    Mulai Belajar <i class="fas fa-arrow-right ml-1"></i>
                </a>
                <button type="button" onclick="alert('Akun siswa dibuat oleh Admin/Guru sekolah. Silakan hubungi Guru untuk akun login Anda.')" class="px-4 py-3.5 rounded-2xl bg-white/15 border border-white/30 text-white font-bold text-sm">
                    Info Akun
                </button>
            @endauth
        </div>
    </section>

    <!-- Highlight Fitur ala Shopee/Gojek Tiles -->
    <section class="px-4 -mt-6 relative z-10">
        <div class="bg-white rounded-2xl shadow-md border border-gray-100 p-4 grid grid-cols-4 gap-2 text-center">
            <div class="flex flex-col items-center">
                <div class="w-11 h-11 rounded-2xl bg-sky-50 text-[#43A1D5] flex items-center justify-center text-lg mb-1"><i class="fas fa-book-open"></i></div>
                <span class="text-[10px] font-bold text-gray-700 leading-tight">E-Book PDF</span>
            </div>
            <div class="flex flex-col items-center">
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg mb-1"><i class="fas fa-comments"></i></div>
                <span class="text-[10px] font-bold text-gray-700 leading-tight">Live Chat</span>
            </div>
            <div class="flex flex-col items-center">
                <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg mb-1"><i class="fas fa-tasks"></i></div>
                <span class="text-[10px] font-bold text-gray-700 leading-tight">Tugas LKS</span>
            </div>
            <div class="flex flex-col items-center">
                <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-lg mb-1"><i class="fas fa-bell"></i></div>
                <span class="text-[10px] font-bold text-gray-700 leading-tight">Notif HP</span>
            </div>
        </div>
    </section>

    <!-- Seksi Tentang & Video -->
    <section class="px-4 py-6 space-y-5 flex-1">
        <div class="bg-white rounded-2xl p-5 shadow-xs border border-gray-100">
            <h2 class="text-lg font-extrabold text-secondary mb-2">{{ $landing_settings['about_title'] ?? 'Kenapa Memilih Flobamorasi?' }}</h2>
            <div class="text-xs text-gray-600 leading-relaxed space-y-2">
                {!! nl2br(e($landing_settings['about_description'] ?? 'Flobamorasi LMS menghadirkan pembelajaran sejarah lokal secara interaktif.')) !!}
            </div>
        </div>

        @if(isset($landing_settings['about_video_url']) && $landing_settings['about_video_url'])
            @php
                $videoId = '';
                $url = $landing_settings['about_video_url'];
                $match = preg_match('/^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/', $url, $matches);
                if ($match && strlen($matches[2]) == 11) { $videoId = $matches[2]; }
            @endphp
            @if($videoId)
            <div class="bg-white rounded-2xl p-3 shadow-xs border border-gray-100">
                <p class="text-xs font-bold text-secondary mb-2 px-1"><i class="fab fa-youtube text-red-500 mr-1"></i> Video Profil LMS</p>
                <div class="relative w-full overflow-hidden rounded-xl aspect-video bg-black">
                    <iframe class="absolute inset-0 w-full h-full" src="https://www.youtube.com/embed/{{ $videoId }}?rel=0" frameborder="0" allowfullscreen></iframe>
                </div>
            </div>
            @endif
        @endif
    </section>

    <!-- Mobile Footer -->
    <footer class="bg-secondary text-white px-5 py-7 mt-auto text-center space-y-4">
        <div>
            <p class="font-bold text-base">{{ $landing_settings['app_name'] ?? 'Flobamorasi LMS' }}</p>
            <p class="text-gray-400 text-[11px] mt-1">© {{ date('Y') }} Hak Cipta Dilindungi.</p>
        </div>

        <div class="flex flex-col items-center space-y-2">
            <span class="text-xs text-gray-300">Design &amp; Developed by</span>
            <a href="https://wa.me/{{ $landing_settings['developer_wa'] ?? '6282146731290' }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center space-x-2 bg-white/10 hover:bg-primary px-4 py-2 rounded-full text-xs font-bold">
                <i class="fab fa-whatsapp text-green-400"></i>
                <span>{{ $landing_settings['developer_name'] ?? 'Novri Sulyintho Benu' }}</span>
            </a>
        </div>

        <div class="pt-2 border-t border-white/10">
            <a href="{{ request()->fullUrlWithQuery(['view_mode' => 'desktop']) }}" class="text-[11px] text-blue-200 underline">
                <i class="fas fa-desktop mr-1"></i> Lihat Versi Desktop
            </a>
        </div>
    </footer>
</body>
</html>
