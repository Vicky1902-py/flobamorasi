<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $global_theme->primary_color ?? '#43A1D5' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $global_settings['app_name'] ?? 'Flobamorasi' }}">
    <title>@yield('title', $global_settings['app_name'] ?? 'Flobamorasi')</title>

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    @if(isset($global_theme) && $global_theme->favicon_path)
        <link rel="icon" href="{{ asset($global_theme->favicon_path) }}">
    @endif

    <link href="https://fonts.googleapis.com/css2?family={{ $global_theme->font_family ?? 'Poppins' }}:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"{{ $global_theme->font_family ?? 'Poppins' }}"', 'sans-serif'],
                    },
                    colors: {
                        primary: '{{ $global_theme->primary_color ?? '#43A1D5' }}',
                        secondary: '#1C3B70',
                    }
                }
            }
        }
    </script>
    <style>
        body {
            -webkit-tap-highlight-color: transparent;
            overscroll-behavior-y: contain;
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .safe-bottom { padding-bottom: env(safe-area-inset-bottom, 0px); }
    </style>
    @stack('styles')
</head>
<body class="bg-[#F4F7FA] text-gray-800 font-sans antialiased min-h-screen flex flex-col">

    <!-- Global Toast Notifikasi Mobile -->
    <div id="global-toast-container" class="fixed top-16 left-3 right-3 z-[90] flex flex-col gap-2 pointer-events-none"></div>

    @hasSection('hide_mobile_header')
    @else
    <!-- Top App Header ala Gojek/Shopee -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-gray-100 px-4 h-14 flex items-center justify-between shadow-xs">
        <div class="flex items-center space-x-2.5 min-w-0">
            @if(isset($global_theme) && $global_theme->logo_path)
                <img src="{{ asset($global_theme->logo_path) }}" alt="Logo" class="h-8 w-auto object-contain shrink-0">
            @else
                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white flex items-center justify-center font-bold text-sm shrink-0">
                    <i class="fas fa-book-reader"></i>
                </div>
            @endif
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-gray-800 truncate leading-tight">{{ $global_settings['app_name'] ?? 'Flobamorasi LMS' }}</p>
                <p class="text-[10px] font-semibold text-primary truncate leading-tight">{{ auth()->user()->role->name ?? 'Pengguna' }}</p>
            </div>
        </div>

        <div class="flex items-center space-x-2 shrink-0">
            <button type="button" id="device-notif-btn" onclick="handleNotifButtonClick()" class="inline-flex items-center space-x-1.5 px-2.5 py-1.5 rounded-full text-[11px] font-bold border border-gray-200 bg-gray-50 text-gray-700 active:scale-95 transition">
                <i class="fas fa-bell" id="device-notif-icon"></i>
                <span id="device-notif-label">Notif HP</span>
            </button>

            <a href="{{ route('chat.index') }}" class="relative w-9 h-9 rounded-full bg-[#E5F3FA] text-[#1C3B70] flex items-center justify-center active:scale-95 transition" aria-label="Live Chat">
                <i class="fas fa-comment-dots text-base"></i>
                <span id="topbar-chat-badge" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-[9px] font-extrabold min-w-[1.1rem] h-[1.1rem] px-1 rounded-full flex items-center justify-center border-2 border-white">0</span>
            </a>

            <button type="button" onclick="openMobileMoreDrawer()" class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white font-bold text-xs flex items-center justify-center shadow-sm active:scale-95 transition" aria-label="Menu Akun">
                {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
            </button>
        </div>
    </header>
    @endif

    <!-- Banner Aktivasi Notifikasi Perangkat -->
    <div id="notif-enable-banner" class="hidden bg-gradient-to-r from-[#1C3B70] to-[#43A1D5] text-white px-4 py-2.5 flex items-center justify-between gap-2 text-xs z-20">
        <div class="flex items-center space-x-2 flex-1 min-w-0">
            <i class="fas fa-bell text-yellow-300 shrink-0 animate-bounce"></i>
            <span id="notif-banner-text" class="leading-snug">Aktifkan notif perangkat agar chat &amp; diskusi muncul di HP Anda.</span>
        </div>
        <div class="flex items-center space-x-1.5 shrink-0">
            <button type="button" onclick="enableDeviceNotifications()" class="px-3 py-1.5 rounded-full bg-white text-[#1C3B70] font-extrabold text-[11px] shadow-sm active:scale-95">
                Aktifkan
            </button>
            <button type="button" onclick="dismissNotifBanner()" class="p-1 text-blue-100 hover:text-white" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <!-- Konten Utama Mobile -->
    <main class="flex-1 w-full @hasSection('hide_bottom_nav') pb-0 @else pb-24 @endif">
        @yield('content')
    </main>

    <!-- Bottom Navigation Bar ala Shopee / Gojek -->
    @hasSection('hide_bottom_nav')
    @else
    <nav id="mobile-bottom-nav" class="fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-gray-200 shadow-[0_-4px_20px_rgba(15,23,42,0.08)] safe-bottom">
        <div class="grid grid-cols-5 items-end h-16 px-1 max-w-lg mx-auto">
            <!-- 1. Beranda -->
            <a href="{{ auth()->user()->hasRole('Siswa') ? route('siswa.dashboard') : route('dashboard') }}"
               class="flex flex-col items-center justify-center h-full space-y-0.5 {{ (request()->is('dashboard') || request()->routeIs('siswa.dashboard')) ? 'text-[#43A1D5]' : 'text-gray-400' }}">
                <i class="fas fa-home text-lg"></i>
                <span class="text-[10px] font-bold">Beranda</span>
            </a>

            <!-- 2. Tugas (Siswa) / E-Book (Guru & Admin) -->
            @if(auth()->user()->hasRole('Siswa'))
            <a href="{{ route('siswa.assignments.index') }}"
               class="flex flex-col items-center justify-center h-full space-y-0.5 {{ request()->routeIs('siswa.assignments.*') ? 'text-[#43A1D5]' : 'text-gray-400' }}">
                <i class="fas fa-clipboard-list text-lg"></i>
                <span class="text-[10px] font-bold">Tugas</span>
            </a>
            @else
            <a href="{{ route('ebooks.index') }}"
               class="flex flex-col items-center justify-center h-full space-y-0.5 {{ request()->routeIs('ebooks.*') ? 'text-[#43A1D5]' : 'text-gray-400' }}">
                <i class="fas fa-book text-lg"></i>
                <span class="text-[10px] font-bold">E-Book</span>
            </a>
            @endif

            <!-- 3. Tombol Tengah Mengambang: Live Chat & Diskusi -->
            <a href="{{ route('chat.index') }}" class="flex flex-col items-center justify-end pb-1.5 h-full relative group">
                <div class="w-12 h-12 -mt-5 rounded-full bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white shadow-lg shadow-blue-500/35 border-4 border-white flex items-center justify-center relative active:scale-95 transition">
                    <i class="fas fa-comments text-lg"></i>
                    <span id="mobile-bottom-chat-badge" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-[9px] font-extrabold min-w-[1.15rem] h-[1.15rem] px-1 rounded-full flex items-center justify-center border-2 border-white">0</span>
                </div>
                <span class="text-[10px] font-bold mt-0.5 {{ request()->routeIs('chat.*') ? 'text-[#43A1D5]' : 'text-gray-500' }}">Diskusi</span>
            </a>

            <!-- 4. About / Tim Pengembang -->
            <a href="{{ route('about.index') }}"
               class="flex flex-col items-center justify-center h-full space-y-0.5 {{ request()->routeIs('about.*') ? 'text-[#43A1D5]' : 'text-gray-400' }}">
                <i class="fas fa-info-circle text-lg"></i>
                <span class="text-[10px] font-bold">About</span>
            </a>

            <!-- 5. Menu Lainnya (Bottom Sheet Drawer) -->
            <button type="button" onclick="openMobileMoreDrawer()"
                    class="flex flex-col items-center justify-center h-full space-y-0.5 text-gray-500 hover:text-[#43A1D5]">
                <i class="fas fa-th-large text-lg"></i>
                <span class="text-[10px] font-bold">Menu</span>
            </button>
        </div>
    </nav>
    @endif

    <!-- Bottom Sheet Drawer: Semua Fitur & Pengaturan -->
    <div id="mobile-more-drawer" class="hidden fixed inset-0 z-50 bg-slate-900/55 backdrop-blur-xs flex items-end justify-center">
        <div class="bg-white w-full max-w-lg rounded-t-3xl shadow-2xl overflow-hidden animate-slide-up max-h-[85vh] flex flex-col">
            <div class="w-12 h-1.5 bg-gray-200 rounded-full mx-auto mt-3 mb-1"></div>

            <!-- Profil Singkat Pengguna -->
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white font-extrabold flex items-center justify-center text-base shadow-sm">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-800 text-sm">{{ auth()->user()->name ?? 'Pengguna' }}</h4>
                        <p class="text-xs text-[#43A1D5] font-semibold">
                            {{ auth()->user()->role->name ?? 'Pengguna' }}
                            @if(auth()->user()->classroom) • {{ auth()->user()->classroom->name }} @endif
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeMobileMoreDrawer()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Grid Semua Fitur ala Super-App -->
            <div class="p-5 overflow-y-auto space-y-5">
                <div class="grid grid-cols-4 gap-3 text-center">
                    <a href="{{ auth()->user()->hasRole('Siswa') ? route('siswa.dashboard') : route('dashboard') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-[#43A1D5] flex items-center justify-center text-lg mb-1.5"><i class="fas fa-home"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Beranda</span>
                    </a>

                    <a href="{{ route('chat.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-comments"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Live Chat</span>
                    </a>

                    @if(auth()->user()->hasRole('Siswa'))
                    <a href="{{ route('siswa.assignments.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-clipboard-list"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Tugas LKS</span>
                    </a>
                    @endif

                    @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Guru'))
                    <a href="{{ route('ebooks.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-book"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">E-Book</span>
                    </a>
                    <a href="{{ route('assignments.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-tasks"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Kelola Tugas</span>
                    </a>
                    @endif

                    @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin'))
                    <a href="{{ route('academics.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-graduation-cap"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Akademik</span>
                    </a>
                    <a href="{{ route('users.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-users"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Pengguna</span>
                    </a>
                    <a href="{{ route('settings.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-cog"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Pengaturan</span>
                    </a>
                    @endif

                    <a href="{{ route('about.index') }}" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-info-circle"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">About Tim</span>
                    </a>

                    <button type="button" onclick="closeMobileMoreDrawer(); handleNotifButtonClick();" class="flex flex-col items-center p-2 rounded-2xl active:bg-gray-50">
                        <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-lg mb-1.5"><i class="fas fa-bell"></i></div>
                        <span class="text-[11px] font-semibold text-gray-700 leading-tight">Notif HP</span>
                    </button>
                </div>

                <!-- Opsi Tambahan -->
                <div class="space-y-2 pt-3 border-t border-gray-100">
                    <a href="/" class="flex items-center justify-between px-4 py-3 rounded-2xl bg-gray-50 text-gray-700 text-sm font-semibold">
                        <span><i class="fas fa-globe text-[#43A1D5] mr-3 w-5 text-center"></i> Lihat Laman Publik</span>
                        <i class="fas fa-chevron-right text-xs text-gray-400"></i>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['view_mode' => 'desktop']) }}" class="flex items-center justify-between px-4 py-3 rounded-2xl bg-gray-50 text-gray-700 text-sm font-semibold">
                        <span><i class="fas fa-desktop text-[#1C3B70] mr-3 w-5 text-center"></i> Beralih ke Tampilan Desktop</span>
                        <i class="fas fa-chevron-right text-xs text-gray-400"></i>
                    </a>
                    <form action="/logout" method="POST">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center space-x-2 px-4 py-3.5 rounded-2xl bg-red-50 text-red-600 font-bold text-sm">
                            <i class="fas fa-sign-out-alt"></i> <span>Keluar Sistem</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script>
        function openMobileMoreDrawer() {
            document.getElementById('mobile-more-drawer').classList.remove('hidden');
        }
        function closeMobileMoreDrawer() {
            document.getElementById('mobile-more-drawer').classList.add('hidden');
        }
        document.getElementById('mobile-more-drawer')?.addEventListener('click', function (e) {
            if (e.target === this) closeMobileMoreDrawer();
        });

        (function () {
            const myId = {{ auth()->id() }};
            const myRole = @json(auth()->user()->role->name ?? '');
            const myClassroomId = @json(auth()->user()->classroom_id);
            const pusherKey = @json(config('services.pusher.key'));
            const pusherCluster = @json(config('services.pusher.cluster'));
            const vapidPublicKey = @json($global_vapid_public_key ?? null);
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            let swRegistration = null;
            let unreadTotal = 0;

            function isIosNonStandalone() {
                const ua = window.navigator.userAgent || '';
                const isIos = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
                return isIos && !isStandalone;
            }

            function urlBase64ToUint8Array(base64String) {
                const padding = '='.repeat((4 - base64String.length % 4) % 4);
                const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                const rawData = window.atob(base64);
                const outputArray = new Uint8Array(rawData.length);
                for (let i = 0; i < rawData.length; ++i) {
                    outputArray[i] = rawData.charCodeAt(i);
                }
                return outputArray;
            }

            function updateUnreadBadges(count) {
                unreadTotal = Math.max(0, count);
                ['topbar-chat-badge', 'mobile-bottom-chat-badge', 'dashboard-chat-badge'].forEach(id => {
                    const el = document.getElementById(id);
                    if (!el) return;
                    if (unreadTotal > 0) {
                        el.textContent = unreadTotal > 99 ? '99+' : unreadTotal;
                        el.classList.remove('hidden');
                    } else {
                        el.classList.add('hidden');
                    }
                });
            }

            window.flobamorasiRefreshUnread = function () {
                fetch('{{ route("chat.unread-summary") }}', { headers: { 'Accept': 'application/json' } })
                    .then(r => r.ok ? r.json() : null)
                    .then(data => {
                        if (data && typeof data.total_unread === 'number') {
                            updateUnreadBadges(data.total_unread);
                        }
                    })
                    .catch(() => {});
            };

            function playNotifSound() {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(784, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(1046.5, ctx.currentTime + 0.12);
                    gain.gain.setValueAtTime(0.08, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.28);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.3);
                } catch (e) {}
            }

            function escapeText(str) {
                const d = document.createElement('div');
                d.textContent = str == null ? '' : String(str);
                return d.innerHTML;
            }

            function showGlobalToast(data) {
                const container = document.getElementById('global-toast-container');
                if (!container) return;
                const toastId = 'gtoast-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6);
                const targetUrl = data.url || '{{ route("chat.index") }}';
                const roomLabel = data.room_label || (data.is_forum ? 'Forum Diskusi' : 'Pesan Baru');

                const wrap = document.createElement('a');
                wrap.href = targetUrl;
                wrap.id = toastId;
                wrap.className = 'block bg-white border-l-4 border-[#43A1D5] shadow-xl rounded-2xl p-3.5 transform transition-all duration-300 -translate-y-4 opacity-0 pointer-events-auto';
                wrap.innerHTML = `
                    <div class="flex items-start space-x-3">
                        <div class="w-9 h-9 rounded-full bg-[#E5F3FA] text-[#43A1D5] flex items-center justify-center shrink-0">
                            <i class="fas fa-comment-dots"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase text-[#1C3B70] bg-blue-50 px-2 py-0.5 rounded">${escapeText(roomLabel)}</span>
                                <span class="text-[10px] text-gray-400">${escapeText(data.created_at || 'Baru saja')}</span>
                            </div>
                            <h4 class="text-xs font-bold text-gray-800 mt-1 truncate">${escapeText(data.sender_name || 'Pengguna')}</h4>
                            <p class="text-xs text-gray-600 line-clamp-2 mt-0.5">${escapeText(data.body || '')}</p>
                        </div>
                    </div>
                `;
                container.appendChild(wrap);
                setTimeout(() => wrap.classList.remove('-translate-y-4', 'opacity-0'), 40);
                setTimeout(() => {
                    if (document.getElementById(toastId)) {
                        wrap.classList.add('-translate-y-4', 'opacity-0');
                        setTimeout(() => wrap.remove(), 300);
                    }
                }, 6500);
            }

            function triggerDeviceNotification(data) {
                if (!('Notification' in window) || Notification.permission !== 'granted') return;

                const title = (data.room_label ? data.room_label + ' • ' : '') + (data.sender_name || 'Flobamorasi LMS');
                const tag = data.id ? 'flobamorasi-msg-' + data.id : 'flobamorasi-chat';
                const targetUrl = data.url || '{{ route("chat.index") }}';
                const options = {
                    body: data.body || 'Ada pesan baru di Live Chat & Diskusi.',
                    icon: '{{ asset("favicon.ico") }}',
                    tag: tag,
                    renotify: true,
                    data: { url: targetUrl }
                };

                if (swRegistration && swRegistration.showNotification) {
                    swRegistration.showNotification(title, options).catch(() => {});
                } else {
                    try {
                        const n = new Notification(title, options);
                        n.onclick = function () {
                            window.focus();
                            window.location.href = targetUrl;
                        };
                    } catch (e) {}
                }
            }

            function handleIncomingGlobalMessage(data, fallbackType, fallbackTargetId, fallbackLabel) {
                if (!data || parseInt(data.sender_id, 10) === myId) return;

                const msgType = data.type || fallbackType || (data.is_forum ? 'group' : 'private');
                const msgTargetId = data.target_id || fallbackTargetId || data.classroom_id || data.sender_id;
                const activeRoomKey = msgType + '-' + msgTargetId;

                if (!data.room_label && fallbackLabel) data.room_label = fallbackLabel;
                if (!data.url) data.url = `/chat?type=${encodeURIComponent(msgType)}&target_id=${encodeURIComponent(msgTargetId)}`;

                if (window.__activeChatRoom === activeRoomKey) return;

                updateUnreadBadges(unreadTotal + 1);
                showGlobalToast(data);
                playNotifSound();
                triggerDeviceNotification(data);
            }

            async function syncPushSubscription() {
                if (!swRegistration || !('PushManager' in window) || !vapidPublicKey) return;
                if (Notification.permission !== 'granted') return;

                try {
                    let sub = await swRegistration.pushManager.getSubscription();
                    if (!sub) {
                        sub = await swRegistration.pushManager.subscribe({
                            userVisibleOnly: true,
                            applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
                        });
                    }

                    const subJson = sub.toJSON();
                    if (subJson && subJson.endpoint && subJson.keys) {
                        await fetch('{{ route("push.subscribe") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                endpoint: subJson.endpoint,
                                keys: subJson.keys,
                                content_encoding: 'aes128gcm'
                            })
                        });
                    }
                } catch (err) {
                    console.warn('Web Push subscription skipped:', err);
                }
            }

            function refreshNotifUi() {
                const btn = document.getElementById('device-notif-btn');
                const icon = document.getElementById('device-notif-icon');
                const label = document.getElementById('device-notif-label');
                const banner = document.getElementById('notif-enable-banner');
                const bannerText = document.getElementById('notif-banner-text');

                if (!('Notification' in window)) {
                    if (isIosNonStandalone() && banner && sessionStorage.getItem('flobamorasi_notif_dismissed') !== '1') {
                        bannerText.textContent = 'Pengguna iPhone/iPad: tekan Bagikan (Share) → "Tambah ke Layar Utama" agar notifikasi muncul di HP.';
                        banner.classList.remove('hidden');
                    }
                    return;
                }

                if (Notification.permission === 'granted') {
                    if (btn) {
                        btn.classList.remove('bg-gray-50', 'text-gray-700');
                        btn.classList.add('bg-green-50', 'border-green-200', 'text-green-700');
                    }
                    if (icon) icon.className = 'fas fa-bell text-green-600';
                    if (label) label.textContent = 'Aktif';
                    if (banner) banner.classList.add('hidden');
                } else if (Notification.permission === 'denied') {
                    if (icon) icon.className = 'fas fa-bell-slash text-red-500';
                    if (label) label.textContent = 'Diblokir';
                    if (banner) banner.classList.add('hidden');
                } else {
                    if (icon) icon.className = 'fas fa-bell text-amber-500';
                    if (label) label.textContent = 'Notif HP';
                    if (banner && sessionStorage.getItem('flobamorasi_notif_dismissed') !== '1') {
                        banner.classList.remove('hidden');
                    }
                }
            }

            window.enableDeviceNotifications = async function () {
                if (!('Notification' in window)) {
                    alert('Browser ini belum mendukung Notifikasi Perangkat. Gunakan Chrome/Edge atau tambahkan aplikasi ke Layar Utama.');
                    return;
                }
                const permission = await Notification.requestPermission();
                refreshNotifUi();
                if (permission === 'granted') {
                    await syncPushSubscription();
                    showGlobalToast({
                        room_label: 'Notifikasi HP',
                        sender_name: 'Notifikasi Perangkat Aktif!',
                        body: 'Pesan baru di Live Chat & Forum Diskusi akan muncul di HP Anda.',
                        url: '{{ route("chat.index") }}',
                        created_at: 'Sekarang'
                    });
                } else if (permission === 'denied') {
                    alert('Izin notifikasi ditolak browser. Silakan izinkan notifikasi lewat pengaturan situs browser.');
                }
            };

            window.handleNotifButtonClick = async function () {
                if (!('Notification' in window)) {
                    alert('Browser tidak mendukung Notification API.');
                    return;
                }
                if (Notification.permission === 'granted') {
                    await syncPushSubscription();
                    fetch('{{ route("push.test") }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                    }).then(() => {
                        triggerDeviceNotification({
                            id: 'test-' + Date.now(),
                            room_label: 'Tes Notifikasi',
                            sender_name: '{{ $global_settings["app_name"] ?? "Flobamorasi LMS" }}',
                            body: 'Notifikasi perangkat berfungsi dengan baik!',
                            url: '{{ route("chat.index") }}'
                        });
                    }).catch(() => {});
                } else {
                    await window.enableDeviceNotifications();
                }
            };

            window.dismissNotifBanner = function () {
                sessionStorage.setItem('flobamorasi_notif_dismissed', '1');
                const banner = document.getElementById('notif-enable-banner');
                if (banner) banner.classList.add('hidden');
            };

            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register('/sw.js')
                    .then(reg => {
                        swRegistration = reg;
                        return syncPushSubscription();
                    })
                    .catch(err => console.warn('SW registration failed:', err));
            }

            refreshNotifUi();
            window.flobamorasiRefreshUnread();

            if (typeof Pusher !== 'undefined' && pusherKey) {
                const pusher = new Pusher(pusherKey, { cluster: pusherCluster || 'ap1' });
                window.flobamorasiPusher = pusher;

                const userNotifChannel = pusher.subscribe('notifikasi-user-' + myId);
                userNotifChannel.bind('notif-chat', function (data) {
                    handleIncomingGlobalMessage(data, 'private', data.sender_id, 'Pesan Pribadi');
                });

                if (myRole === 'Siswa' && myClassroomId) {
                    const classNotifChannel = pusher.subscribe('kelas-' + myClassroomId);
                    classNotifChannel.bind('pesan-baru', function (data) {
                        handleIncomingGlobalMessage(data, 'group', myClassroomId, 'Forum Diskusi Kelas');
                    });
                } else if (myRole === 'Superadmin' || myRole === 'Admin' || myRole === 'Guru') {
                    const adminForumChannel = pusher.subscribe('notifikasi-forum-admin');
                    adminForumChannel.bind('notif-chat', function (data) {
                        handleIncomingGlobalMessage(data, 'group', data.classroom_id, data.room_label || 'Forum Kelas');
                    });
                }
            }
        })();
    </script>

    @stack('scripts')
</body>
</html>
