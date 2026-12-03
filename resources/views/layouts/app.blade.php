<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

    <!-- Backdrop Sidebar Mobile -->
    <div id="mobile-sidebar-backdrop" onclick="toggleAppSidebar(false)" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-30 md:hidden"></div>

    <!-- Area Sidebar Dinamis -->
    <aside id="app-sidebar" class="fixed md:static inset-y-0 left-0 w-72 bg-white shadow-xl h-full flex flex-col transform -translate-x-full md:translate-x-0 transition-transform duration-300 z-40">

        <!-- Logo Area -->
        <div class="h-20 flex items-center justify-between border-b border-gray-100 px-6">
            <div class="flex-1 flex items-center justify-center md:justify-center">
                @if(isset($global_theme) && $global_theme->logo_path)
                    <img src="{{ asset($global_theme->logo_path) }}" alt="Logo" class="max-h-12">
                @else
                    <h1 class="text-2xl font-bold text-primary">{{ $global_settings['app_name'] ?? 'Flobamorasi' }}</h1>
                @endif
            </div>
            <button type="button" onclick="toggleAppSidebar(false)" class="md:hidden text-gray-400 hover:text-gray-700 p-1">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>

        <!-- Menu Navigasi Dinamis -->
        <nav class="flex-1 p-5 space-y-2 overflow-y-auto">

            <a href="/dashboard" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ (request()->is('dashboard') || request()->routeIs('siswa.dashboard')) ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-home w-5 text-center"></i> <span>Dashboard Utama</span>
            </a>

            @if(auth()->user()->hasRole('Siswa'))
            <a href="{{ route('siswa.assignments.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('siswa.assignments.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-clipboard-list w-5 text-center"></i> <span>Tugas Saya</span>
            </a>
            @endif

            <a href="{{ route('chat.index') }}" class="flex items-center justify-between px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('chat.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <span class="flex items-center space-x-3">
                    <i class="fas fa-comments w-5 text-center"></i> <span>Live Chat &amp; Diskusi</span>
                </span>
                <span id="sidebar-chat-badge" class="hidden px-2 py-0.5 text-[11px] font-bold bg-red-500 text-white rounded-full">0</span>
            </a>

            @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin'))
            <a href="{{ route('academics.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('academics.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-graduation-cap w-5 text-center"></i> <span>Data Akademik</span>
            </a>
            @endif

            @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Guru'))
            <a href="{{ route('ebooks.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('ebooks.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-book w-5 text-center"></i> <span>Pustaka E-Book</span>
            </a>

            <a href="{{ route('assignments.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('assignments.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-tasks w-5 text-center"></i> <span>Manajemen Tugas</span>
            </a>
            @endif

            @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin'))
            <a href="{{ route('users.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('users.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-users w-5 text-center"></i> <span>Manajemen Pengguna</span>
            </a>

            <a href="{{ route('settings.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('settings.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-cog w-5 text-center"></i> <span>Pengaturan Sistem</span>
            </a>
            @endif

            <!-- Menu About (Profil Tim Pengembang LMS) - Bisa diakses seluruh pengguna -->
            <a href="{{ route('about.index') }}" class="flex items-center space-x-3 px-4 py-3 rounded-xl font-medium transition duration-300 {{ request()->routeIs('about.*') ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50 hover:text-primary' }}">
                <i class="fas fa-info-circle w-5 text-center"></i> <span>About &amp; Pengembang</span>
            </a>

            <!-- Area Bawah (Lihat Web & Keluar) -->
            <div class="mt-6 border-t border-gray-100 pt-5 space-y-2">
                <a href="{{ request()->fullUrlWithQuery(['view_mode' => 'mobile']) }}" class="flex items-center space-x-3 px-4 py-3 text-gray-600 hover:text-primary hover:bg-blue-50 rounded-xl font-medium transition duration-300">
                    <i class="fas fa-mobile-alt w-5 text-center"></i> <span>Mode Aplikasi HP</span>
                </a>

                <a href="/" target="_blank" class="flex items-center space-x-3 px-4 py-3 text-gray-600 hover:text-primary hover:bg-blue-50 rounded-xl font-medium transition duration-300">
                    <i class="fas fa-globe w-5 text-center"></i> <span>Lihat Laman Publik</span>
                </a>

                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center space-x-3 px-4 py-3 text-gray-500 hover:text-red-500 hover:bg-red-50 rounded-xl font-medium transition duration-300">
                        <i class="fas fa-sign-out-alt w-5 text-center"></i> <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>

        </nav>
    </aside>

    <!-- Global Toast Notifikasi Real-time -->
    <div id="global-toast-container" class="fixed top-24 right-4 z-[80] flex flex-col gap-3 pointer-events-none max-w-sm w-full"></div>

    <!-- Area Konten Utama -->
    <main class="flex-1 flex flex-col h-full min-w-0 relative overflow-hidden">

        <!-- Topbar Mewah -->
        <header class="h-20 bg-white/80 backdrop-blur-md border-b border-gray-100 flex items-center justify-between px-4 md:px-8 z-20 shrink-0">
            <button type="button" onclick="toggleAppSidebar(true)" class="md:hidden text-gray-600 hover:text-primary transition p-2 rounded-lg hover:bg-gray-100" aria-label="Buka Menu">
                <i class="fas fa-bars text-2xl"></i>
            </button>

            <div class="ml-auto flex items-center space-x-3 sm:space-x-4">
                <!-- Tombol Status / Aktivasi Notifikasi Perangkat -->
                <button type="button" id="device-notif-btn" onclick="handleNotifButtonClick()" class="hidden sm:inline-flex items-center space-x-2 px-3 py-1.5 rounded-full text-xs font-bold border border-gray-200 bg-gray-50 hover:bg-blue-50 hover:border-blue-200 text-gray-600 hover:text-[#43A1D5] transition" title="Atur notifikasi chat & diskusi ke perangkat">
                    <i class="fas fa-bell" id="device-notif-icon"></i>
                    <span id="device-notif-label">Aktifkan Notif</span>
                </button>

                <!-- Pintasan Lonceng Chat -->
                <a href="{{ route('chat.index') }}" class="relative w-10 h-10 rounded-full bg-gray-100 hover:bg-[#E5F3FA] text-gray-600 hover:text-[#43A1D5] flex items-center justify-center transition" title="Buka Live Chat & Diskusi">
                    <i class="fas fa-comment-dots text-lg"></i>
                    <span id="topbar-chat-badge" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold min-w-[1.25rem] h-5 px-1 rounded-full flex items-center justify-center border-2 border-white">0</span>
                </a>

                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-gray-700">{{ auth()->user()->name ?? 'Pengguna' }}</p>
                    <p class="text-xs text-primary font-medium">{{ auth()->user()->role->name ?? 'Role Tidak Diketahui' }}</p>
                </div>
                <!-- Avatar Inisial Dinamis -->
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-gradient-to-tr from-primary to-blue-400 text-white flex items-center justify-center font-bold shadow-md shadow-primary/30 border-2 border-white">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
            </div>
        </header>

        <!-- Banner Ajakan Aktifkan Notifikasi Device (untuk Siswa & Pengguna Baru) -->
        <div id="notif-enable-banner" class="hidden bg-gradient-to-r from-[#1C3B70] to-[#43A1D5] text-white px-4 md:px-8 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs md:text-sm shrink-0 z-10">
            <div class="flex items-center space-x-2.5">
                <i class="fas fa-bell text-yellow-300 animate-bounce"></i>
                <span id="notif-banner-text">Aktifkan notifikasi perangkat agar pesan Live Chat &amp; Forum Diskusi langsung muncul di HP/laptop Anda.</span>
            </div>
            <div class="flex items-center space-x-2">
                <button type="button" onclick="enableDeviceNotifications()" class="px-3.5 py-1.5 rounded-lg bg-white text-[#1C3B70] font-bold hover:bg-blue-50 transition shadow-sm text-xs">
                    Izinkan Notifikasi
                </button>
                <button type="button" onclick="dismissNotifBanner()" class="px-2 py-1 text-blue-100 hover:text-white text-xs" title="Nanti saja">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Area View Berubah-ubah (Yield) -->
        <div class="flex-1 overflow-y-auto @hasSection('full_bleed') p-2 md:p-3 @else p-5 md:p-10 @endif bg-gray-50/50">
            @yield('content')
        </div>

    </main>

    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script>
        function toggleAppSidebar(open) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            const isOpen = typeof open === 'boolean' ? open : sidebar.classList.contains('-translate-x-full');
            if (isOpen) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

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
                ['sidebar-chat-badge', 'topbar-chat-badge', 'dashboard-chat-badge'].forEach(id => {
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

            function showGlobalToast(data) {
                const container = document.getElementById('global-toast-container');
                if (!container) return;
                const toastId = 'gtoast-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6);
                const targetUrl = data.url || '{{ route("chat.index") }}';
                const roomLabel = data.room_label || (data.is_forum ? 'Forum Diskusi' : 'Pesan Baru');

                const wrap = document.createElement('a');
                wrap.href = targetUrl;
                wrap.id = toastId;
                wrap.className = 'block bg-white border-l-4 border-[#43A1D5] shadow-xl rounded-xl p-4 transform transition-all duration-300 translate-x-full opacity-0 pointer-events-auto hover:bg-blue-50/40';
                wrap.innerHTML = `
                    <div class="flex items-start space-x-3">
                        <div class="w-9 h-9 rounded-full bg-[#E5F3FA] text-[#43A1D5] flex items-center justify-center shrink-0">
                            <i class="fas fa-comment-dots"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#1C3B70] bg-blue-50 px-2 py-0.5 rounded">${escapeText(roomLabel)}</span>
                                <span class="text-[10px] text-gray-400">${escapeText(data.created_at || 'Baru saja')}</span>
                            </div>
                            <h4 class="text-sm font-bold text-gray-800 mt-1 truncate">${escapeText(data.sender_name || 'Pengguna')}</h4>
                            <p class="text-xs text-gray-600 line-clamp-2 mt-0.5">${escapeText(data.body || '')}</p>
                        </div>
                    </div>
                `;
                container.appendChild(wrap);
                setTimeout(() => wrap.classList.remove('translate-x-full', 'opacity-0'), 40);
                setTimeout(() => {
                    if (document.getElementById(toastId)) {
                        wrap.classList.add('translate-x-full', 'opacity-0');
                        setTimeout(() => wrap.remove(), 300);
                    }
                }, 7000);
            }

            function escapeText(str) {
                const d = document.createElement('div');
                d.textContent = str == null ? '' : String(str);
                return d.innerHTML;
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

                if (!data.room_label && fallbackLabel) {
                    data.room_label = fallbackLabel;
                }
                if (!data.url) {
                    data.url = `/chat?type=${encodeURIComponent(msgType)}&target_id=${encodeURIComponent(msgTargetId)}`;
                }

                // Jika pengguna sedang membuka percakapan yang sama di halaman /chat, jangan tampilkan notif ganda
                if (window.__activeChatRoom === activeRoomKey) {
                    return;
                }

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
                        bannerText.textContent = 'Pengguna iPhone/iPad: tekan Bagikan (Share) → "Tambah ke Layar Utama" agar notifikasi chat bisa muncul di perangkat Anda.';
                        banner.classList.remove('hidden');
                    }
                    return;
                }

                if (Notification.permission === 'granted') {
                    if (btn) {
                        btn.classList.remove('bg-gray-50', 'text-gray-600');
                        btn.classList.add('bg-green-50', 'border-green-200', 'text-green-700');
                    }
                    if (icon) icon.className = 'fas fa-bell text-green-600';
                    if (label) label.textContent = 'Notif Aktif';
                    if (banner) banner.classList.add('hidden');
                } else if (Notification.permission === 'denied') {
                    if (icon) icon.className = 'fas fa-bell-slash text-red-500';
                    if (label) label.textContent = 'Notif Diblokir';
                    if (banner) banner.classList.add('hidden');
                } else {
                    if (icon) icon.className = 'fas fa-bell text-amber-500';
                    if (label) label.textContent = 'Aktifkan Notif';
                    if (banner && sessionStorage.getItem('flobamorasi_notif_dismissed') !== '1') {
                        banner.classList.remove('hidden');
                    }
                }
            }

            window.enableDeviceNotifications = async function () {
                if (!('Notification' in window)) {
                    alert('Browser ini belum mendukung Notifikasi Perangkat. Gunakan Chrome/Edge/Firefox atau tambahkan aplikasi ke Layar Utama.');
                    return;
                }

                const permission = await Notification.requestPermission();
                refreshNotifUi();

                if (permission === 'granted') {
                    await syncPushSubscription();
                    showGlobalToast({
                        room_label: 'Notifikasi Perangkat',
                        sender_name: 'Notifikasi Diaktifkan!',
                        body: 'Pesan baru di Live Chat & Forum Diskusi akan muncul di perangkat Anda.',
                        url: '{{ route("chat.index") }}',
                        created_at: 'Sekarang'
                    });
                } else if (permission === 'denied') {
                    alert('Izin notifikasi ditolak di pengaturan browser. Silakan aktifkan izin notifikasi pada pengaturan situs di browser Anda.');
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
                    }).then(r => r.json()).then(() => {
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

            // Inisialisasi Service Worker, Unread Summary & Global Pusher Listener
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

                // 1. Saluran pribadi global untuk pesan Japri masuk ke pengguna ini
                const userNotifChannel = pusher.subscribe('notifikasi-user-' + myId);
                userNotifChannel.bind('notif-chat', function (data) {
                    handleIncomingGlobalMessage(data, 'private', data.sender_id, 'Pesan Pribadi');
                });

                // 2. Saluran forum kelas untuk Siswa atau saluran forum admin untuk Guru/Superadmin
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
