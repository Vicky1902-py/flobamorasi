@extends('layouts.app')

@section('title', 'Ruang Diskusi & Chat')

@push('styles')
<style>
    /* TRIK ANTI GAGAL: Memastikan perubahan tampilan hanya terjadi di layar HP */
    @media (max-width: 767px) {
        .mobile-hide { display: none !important; }
        .mobile-show { display: flex !important; width: 100% !important; }
    }
</style>
@endpush

@section('content')
<!-- Tempat Munculnya Notifikasi Pop-up (Toast) -->
<div id="toast-container" class="fixed top-20 right-5 z-50 flex flex-col gap-3 pointer-events-none"></div>

<!-- ========================================== -->
<!-- SAKLAR SEMENTARA: MATIKAN FITUR CHAT       -->
<!-- (Hapus tanda komentar HTML di bawah ini untuk mengaktifkan peringatan Lisensi) -->
<!--
<div class="absolute inset-0 bg-white/90 backdrop-blur-sm z-50 flex flex-col items-center justify-center text-center p-6 rounded-2xl">
    <div class="w-20 h-20 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center text-3xl mb-4 shadow-sm animate-bounce">
        <i class="fas fa-tools"></i>
    </div>
    <h2 class="text-2xl font-bold text-gray-800 mb-2">Lisensi On Progress</h2>
    <p class="text-sm text-gray-500 max-w-md mb-6">Fitur Live Chat & Ruang Diskusi sedang dalam peningkatan sistem dan pembaruan lisensi server. Silakan coba beberapa saat lagi.</p>
    <a href="{{ auth()->user()->hasRole('Siswa') ? route('siswa.dashboard') : route('dashboard') }}" class="px-6 py-3 bg-[#1C3B70] text-white rounded-xl font-bold shadow-md hover:bg-blue-900 transition pointer-events-auto">
        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
    </a>
</div>
-->
<!-- ========================================== -->

<div class="h-[calc(100vh-8rem)] flex bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden relative">
    
    <!-- KIRI: DAFTAR KONTAK & KELAS -->
    <div id="sidebar-contacts" class="w-full md:w-80 bg-gray-50 border-r border-gray-100 flex flex-col h-full z-10 shrink-0 transition-all">
        <div class="p-5 border-b border-gray-200 bg-white flex items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-gray-800 text-lg">Pesan &amp; Diskusi</h3>
                <p class="text-xs text-gray-500 mt-1">Pilih ruang obrolan Anda</p>
            </div>
            <button type="button" onclick="window.handleNotifButtonClick && window.handleNotifButtonClick()" class="px-2.5 py-1.5 rounded-lg bg-[#E5F3FA] hover:bg-[#43A1D5] text-[#1C3B70] hover:text-white text-[11px] font-bold transition shrink-0" title="Aktifkan / Tes Notifikasi di Perangkat">
                <i class="fas fa-bell mr-1"></i> Notif HP
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-3 space-y-2">
            
            <h4 class="px-3 text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Forum Kelas</h4>
            
            <!-- Menu Forum: Logika Baru untuk Siswa vs Guru/Admin -->
            @if(auth()->user()->hasRole('Siswa') && auth()->user()->classroom_id)
                <button id="room-btn-group-{{ auth()->user()->classroom_id }}" onclick="openChat('group', {{ auth()->user()->classroom_id }}, 'Forum Kelas {{ addslashes(auth()->user()->classroom->name ?? '') }}')" 
                        class="relative w-full flex items-center p-3 rounded-xl hover:bg-[#E5F3FA] focus:bg-[#E5F3FA] transition text-left group outline-none">
                    <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold mr-3 shrink-0 group-hover:bg-blue-600 group-hover:text-white transition">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="flex-1 overflow-hidden">
                        <h4 class="text-sm font-bold text-gray-800 truncate">Forum Kelasku</h4>
                        <p class="text-xs text-blue-500 font-semibold truncate">Grup Diskusi Bersama</p>
                    </div>
                    <div id="badge-group-{{ auth()->user()->classroom_id }}" class="hidden absolute right-4 w-3 h-3 bg-red-500 rounded-full shadow-sm animate-pulse"></div>
                </button>
            @elseif(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Guru'))
                @php $semuaKelas = \App\Models\Classroom::all(); @endphp
                @foreach($semuaKelas as $kelas)
                    <button id="room-btn-group-{{ $kelas->id }}" onclick="openChat('group', {{ $kelas->id }}, 'Forum Kelas {{ addslashes($kelas->name) }}')" 
                            class="relative w-full flex items-center p-3 rounded-xl hover:bg-[#E5F3FA] focus:bg-[#E5F3FA] transition text-left group outline-none">
                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold mr-3 shrink-0 group-hover:bg-blue-600 group-hover:text-white transition">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="flex-1 overflow-hidden">
                            <h4 class="text-sm font-bold text-gray-800 truncate">Kelas {{ $kelas->name }}</h4>
                            <p class="text-xs text-blue-500 font-semibold truncate">Pantau Diskusi</p>
                        </div>
                        <div id="badge-group-{{ $kelas->id }}" class="hidden absolute right-4 w-3 h-3 bg-red-500 rounded-full shadow-sm animate-pulse"></div>
                    </button>
                @endforeach
            @endif
            
            <div class="my-3 border-b border-gray-200"></div>

            <h4 class="px-3 text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Pesan Pribadi (Japri)</h4>
            
            <!-- Daftar Kontak Pengguna -->
            @foreach($users as $user)
            <button id="room-btn-private-{{ $user->id }}" onclick="openChat('private', {{ $user->id }}, '{{ addslashes($user->name) }}')" 
                    class="relative w-full flex items-center p-3 rounded-xl hover:bg-gray-100 focus:bg-gray-200 transition text-left outline-none">
                <div class="w-10 h-10 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center font-bold mr-3 shrink-0 uppercase">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <div class="flex-1 overflow-hidden">
                    <h4 class="text-sm font-bold text-gray-800 truncate">{{ $user->name }}</h4>
                    <p class="text-xs text-gray-500 truncate">{{ $user->hasRole('Guru') || $user->hasRole('Superadmin') || $user->hasRole('Admin') ? 'Guru / Admin' : 'Siswa' }}</p>
                </div>
                <!-- Sinyal Titik Merah (Badge) -->
                <div id="badge-private-{{ $user->id }}" class="{{ in_array($user->id, $unreadPrivateSenders ?? []) ? '' : 'hidden' }} absolute right-4 top-1/2 transform -translate-y-1/2 w-3 h-3 bg-red-500 rounded-full shadow-sm animate-pulse"></div>
            </button>
            @endforeach
        </div>
    </div>

    <!-- KANAN: AREA OBROLAN -->
    <div id="chat-main-area" class="flex-1 bg-white hidden md:flex flex-col h-full relative z-20">
        
        <!-- Layar Kosong -->
        <div id="empty-chat" class="absolute inset-0 flex flex-col items-center justify-center bg-gray-50 z-20">
            <div class="w-24 h-24 bg-blue-50 text-[#43A1D5] rounded-full flex items-center justify-center text-4xl mb-4">
                <i class="fas fa-comments"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-700">Mulai Obrolan</h2>
            <p class="text-sm text-gray-500 mt-2">Pilih kontak atau forum kelas di sebelah kiri untuk melihat pesan.</p>
        </div>

        <!-- Header Obrolan Aktif -->
        <div class="px-4 md:px-6 py-4 border-b border-gray-100 bg-white flex justify-between items-center shadow-sm shrink-0">
            <div class="flex items-center space-x-3">
                <!-- Tombol Kembali (Khusus HP) -->
                <button onclick="closeChatMobile()" class="md:hidden text-gray-500 hover:text-[#43A1D5] p-2 -ml-2">
                    <i class="fas fa-arrow-left text-lg"></i>
                </button>

                <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold mr-1 shrink-0" id="active-chat-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="overflow-hidden">
                    <h3 class="font-bold text-gray-800 truncate" id="active-chat-name">Nama Kontak</h3>
                    <p class="text-xs text-green-500 font-medium"><i class="fas fa-circle text-[8px] mr-1"></i> Terhubung secara Real-time</p>
                </div>
            </div>
        </div>

        <!-- Box Pesan Masuk/Keluar -->
        <div class="flex-1 overflow-y-auto p-4 md:p-6 bg-gray-50 space-y-4" id="messages-container">
            <!-- Pesan akan di-render oleh Javascript di sini -->
        </div>

        <!-- Indikator Sedang Mengetik -->
        <div id="typing-indicator" class="hidden px-6 py-2 bg-gray-50 text-xs text-gray-500 italic border-t border-gray-200 shrink-0">
            <i class="fas fa-pen text-[10px] mr-1 animate-pulse text-[#43A1D5]"></i> <span id="typing-text">Seseorang sedang mengetik...</span>
        </div>

        <!-- Indikator Mode Edit -->
        <div id="edit-indicator" class="hidden px-4 py-2 bg-yellow-50 text-xs text-yellow-700 border-t border-gray-200 flex justify-between items-center shrink-0">
            <span class="font-bold"><i class="fas fa-edit mr-1"></i> Mode Edit Pesan</span>
            <button type="button" onclick="cancelEdit()" class="text-gray-400 hover:text-red-500 bg-white rounded px-2 shadow-sm border border-gray-200">Batal</button>
        </div>

        <!-- Area Ketik Pesan -->
        <div class="p-3 md:p-4 bg-white border-t border-gray-100 shrink-0">
            <form id="chat-form" onsubmit="sendMessage(event)" class="flex items-center space-x-2 md:space-x-3">
                <input type="hidden" id="chat-type" value="">
                <input type="hidden" id="chat-target-id" value="">
                <input type="hidden" id="edit-message-id" value="">
                
                <input type="text" id="message-input" required autocomplete="off"
                       placeholder="Ketik pesan Anda di sini..." 
                       class="flex-1 bg-gray-100 border-transparent focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-200 rounded-full px-4 md:px-5 py-2 md:py-3 text-sm transition outline-none">
                
                <button type="submit" class="w-10 h-10 md:w-12 md:h-12 rounded-full bg-[#43A1D5] hover:bg-blue-600 text-white flex items-center justify-center shadow-md transition transform hover:scale-105 shrink-0">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    const myId = {{ auth()->id() }};
    const isAdmin = {{ auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Guru') ? 'true' : 'false' }};
    let currentActiveType = null;
    let currentActiveTarget = null;
    let typingTimeout;
    window.__activeChatRoom = null;

    const pusher = window.flobamorasiPusher || new Pusher(@json(config('services.pusher.key')), { cluster: @json(config('services.pusher.cluster')) });

    function chatEscapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    // ==========================================
    // LANGGANAN KE FORUM
    // ==========================================
    @if(auth()->user()->hasRole('Siswa') && auth()->user()->classroom_id)
        const forumChannel = pusher.subscribe('kelas-{{ auth()->user()->classroom_id }}');
        forumChannel.bind('pesan-baru', function(data) { handleIncoming(data, 'group', {{ auth()->user()->classroom_id }}, 'Forum Kelas'); });
        forumChannel.bind('mengetik', function(data) { handleTyping(data, 'group', {{ auth()->user()->classroom_id }}); });
        forumChannel.bind('pesan-dihapus', function(data) { handleDeletion(data); });
        forumChannel.bind('pesan-diedit', function(data) { handleUpdate(data); });
    @elseif(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Guru'))
        @foreach(\App\Models\Classroom::all() as $kls)
            const fCh_{{ $kls->id }} = pusher.subscribe('kelas-{{ $kls->id }}');
            fCh_{{ $kls->id }}.bind('pesan-baru', function(data) { handleIncoming(data, 'group', {{ $kls->id }}, 'Forum Kelas {{ addslashes($kls->name) }}'); });
            fCh_{{ $kls->id }}.bind('mengetik', function(data) { handleTyping(data, 'group', {{ $kls->id }}); });
            fCh_{{ $kls->id }}.bind('pesan-dihapus', function(data) { handleDeletion(data); });
            fCh_{{ $kls->id }}.bind('pesan-diedit', function(data) { handleUpdate(data); });
        @endforeach
    @endif

    // ==========================================
    // LANGGANAN KE JAPRI
    // ==========================================
    @foreach($users as $user)
        @php
            $ids = [auth()->id(), $user->id]; sort($ids);
            $cName = 'japri-'.$ids[0].'-'.$ids[1];
        @endphp
        const ch_{{ $user->id }} = pusher.subscribe('{{ $cName }}');
        ch_{{ $user->id }}.bind('pesan-baru', function(data) { handleIncoming(data, 'private', {{ $user->id }}, '{{ addslashes($user->name) }}'); });
        ch_{{ $user->id }}.bind('mengetik', function(data) { handleTyping(data, 'private', {{ $user->id }}); });
        ch_{{ $user->id }}.bind('pesan-dihapus', function(data) { handleDeletion(data); });
        ch_{{ $user->id }}.bind('pesan-diedit', function(data) { handleUpdate(data); });
    @endforeach

    // ==========================================
    // LOGIKA PENERIMAAN DATA
    // ==========================================
    function handleIncoming(data, type, targetId, targetName) {
        if (currentActiveType === type && currentActiveTarget == targetId) {
            renderMessage(data);
            document.getElementById('typing-indicator').classList.add('hidden');
            if (parseInt(data.sender_id) !== myId && type === 'group') {
                fetch(`/chat/messages?type=${type}&target_id=${targetId}`).then(() => {
                    if (window.flobamorasiRefreshUnread) window.flobamorasiRefreshUnread();
                }).catch(() => {});
            }
        } else {
            if (parseInt(data.sender_id) !== myId) {
                const badge = document.getElementById('badge-' + type + '-' + targetId);
                if(badge) badge.classList.remove('hidden');
            }
        }
    }

    function handleTyping(data, type, targetId) {
        if(currentActiveType === type && currentActiveTarget == targetId && data.sender_id !== myId) {
            const indicator = document.getElementById('typing-indicator');
            document.getElementById('typing-text').innerText = data.sender_name + ' sedang mengetik...';
            indicator.classList.remove('hidden');
            
            clearTimeout(typingTimeout);
            typingTimeout = setTimeout(() => { indicator.classList.add('hidden'); }, 2000);
        }
    }

    function handleDeletion(data) {
        const msgContainer = document.getElementById('msg-container-' + data.id);
        if (msgContainer) msgContainer.remove();
    }

    function handleUpdate(data) {
        const msgBody = document.getElementById('msg-body-' + data.id);
        if (msgBody) {
            msgBody.innerText = data.body;
            msgBody.innerHTML += ' <span class="text-[9px] text-gray-200 ml-1 italic">(diedit)</span>';
        }
    }

    // ==========================================
    // DETEKSI KETIKAN & KIRIM SINYAL
    // ==========================================
    document.getElementById('message-input').addEventListener('input', function() {
        const type = document.getElementById('chat-type').value;
        const targetId = document.getElementById('chat-target-id').value;
        if(!type || !targetId) return;

        fetch('{{ route("chat.typing") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ type: type, target_id: targetId })
        });
    });

    // ==========================================
    // FUNGSI UTAMA UI
    // ==========================================
    function openChat(type, targetId, targetName) {
        currentActiveType = type;
        currentActiveTarget = targetId;
        window.__activeChatRoom = type + '-' + targetId;

        // RESPONSIF HP: Hanya menambah class CSS Media Query
        document.getElementById('sidebar-contacts').classList.add('mobile-hide');
        document.getElementById('chat-main-area').classList.add('mobile-show');

        document.getElementById('empty-chat').classList.add('hidden');
        const badge = document.getElementById('badge-' + type + '-' + targetId);
        if(badge) badge.classList.add('hidden');
        
        document.getElementById('active-chat-name').innerText = targetName;
        document.getElementById('chat-type').value = type;
        document.getElementById('chat-target-id').value = targetId;
        
        const avatar = document.getElementById('active-chat-avatar');
        avatar.innerHTML = type === 'group' ? '<i class="fas fa-users"></i>' : targetName.charAt(0).toUpperCase();
        
        const container = document.getElementById('messages-container');
        container.innerHTML = '<div class="text-center text-[#43A1D5] my-10"><i class="fas fa-spinner fa-spin text-2xl mb-2"></i><p class="text-xs">Memuat riwayat...</p></div>';
        
        cancelEdit(); // Reset mode edit

        // AMBIL RIWAYAT PESAN
        fetch(`/chat/messages?type=${type}&target_id=${targetId}`)
        .then(res => res.json())
        .then(data => {
            container.innerHTML = ''; 
            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => renderMessage(msg));
            } else {
                container.innerHTML = '<div class="text-center text-xs text-gray-400 my-4">Mulai obrolan baru dengan ' + chatEscapeHtml(targetName) + '</div>';
            }
            container.scrollTop = container.scrollHeight;
            if (window.flobamorasiRefreshUnread) window.flobamorasiRefreshUnread();
        });
        
        document.getElementById('message-input').focus();
    }

    // Tombol Kembali Khusus HP
    function closeChatMobile() {
        currentActiveType = null;
        currentActiveTarget = null;
        window.__activeChatRoom = null;
        document.getElementById('sidebar-contacts').classList.remove('mobile-hide');
        document.getElementById('chat-main-area').classList.remove('mobile-show');
    }

    function sendMessage(e) {
        e.preventDefault();
        const input = document.getElementById('message-input');
        const body = input.value.trim();
        const editId = document.getElementById('edit-message-id').value;
        if(!body) return;

        const type = document.getElementById('chat-type').value;
        const targetId = document.getElementById('chat-target-id').value;
        
        let payload = { _token: '{{ csrf_token() }}', body: body };
        if (type === 'group') payload.classroom_id = targetId;
        else payload.receiver_id = targetId;

        input.value = '';

        if(editId) {
            // MODE EDIT
            fetch(`/chat/messages/${editId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            }).then(res => res.json()).then(data => {
                if(!data.success) alert("Gagal mengedit pesan.");
                cancelEdit(); 
            });
        } else {
            // KIRIM BARU
            fetch('{{ route("chat.send") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            }).then(res => res.json()).then(data => { 
                if(!data.success) alert("Gagal mengirim pesan."); 
            });
        }
    }

    // ==========================================
    // FUNGSI AKSI PESAN (Edit & Delete)
    // ==========================================
    function deleteMessage(id) {
        if(!confirm('Anda yakin ingin menghapus pesan ini? Layar siswa juga akan terhapus.')) return;
        fetch(`/chat/messages/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        }).then(res => res.json()).then(data => { if(!data.success) alert("Gagal menghapus pesan."); });
    }

    function editMessage(id, text) {
        document.getElementById('edit-message-id').value = id;
        document.getElementById('message-input').value = text;
        document.getElementById('edit-indicator').classList.remove('hidden');
        document.getElementById('message-input').focus();
    }

    function cancelEdit() {
        document.getElementById('edit-message-id').value = '';
        document.getElementById('message-input').value = '';
        document.getElementById('edit-indicator').classList.add('hidden');
    }

    function renderMessage(data) {
        const container = document.getElementById('messages-container');
        const isMe = parseInt(data.sender_id) === myId;
        
        // Aturan Tombol: Admin bisa hapus semua. User biasa hanya bisa edit pesan sendiri.
        const safeBody = chatEscapeHtml(data.body);
        const safeBodyAttr = safeBody.replace(/"/g, '&quot;');
        const safeSender = chatEscapeHtml(data.sender_name);
        const btnDelete = isAdmin ? `<button onclick="deleteMessage(${data.id})" class="text-red-300 hover:text-red-600 p-1 mx-1 transition" title="Hapus"><i class="fas fa-trash text-[11px]"></i></button>` : '';
        const btnEdit = isMe ? `<button data-msg-id="${data.id}" data-msg-body="${safeBodyAttr}" onclick="editMessage(this.dataset.msgId, this.dataset.msgBody)" class="text-[#8cd2f6] hover:text-white p-1 mx-1 transition" title="Edit"><i class="fas fa-edit text-[11px]"></i></button>` : '';

        let html = '';
        if (isMe) {
            html = `
            <div id="msg-container-${data.id}" class="flex justify-end mb-4 group">
                <div class="flex items-end flex-row-reverse max-w-[85%] md:max-w-[75%]">
                    <div>
                        <div id="msg-body-${data.id}" class="bg-[#43A1D5] text-white rounded-2xl rounded-tr-sm px-4 py-3 shadow-sm text-sm break-words relative group">
                            ${safeBody}
                        </div>
                        <div class="text-right text-[10px] text-gray-400 mt-1">${chatEscapeHtml(data.created_at)}</div>
                    </div>
                    <!-- Menu Aksi Kiri (Tampil saat di-hover/sentuh) -->
                    <div class="flex flex-col opacity-0 group-hover:opacity-100 transition duration-200 pr-1 pb-4">
                        ${btnDelete} ${btnEdit}
                    </div>
                </div>
            </div>`;
        } else {
            html = `
            <div id="msg-container-${data.id}" class="flex justify-start mb-4 group">
                <div class="max-w-[85%] md:max-w-[75%]">
                    <div class="text-xs font-bold text-[#43A1D5] mb-1 ml-1 flex items-center">
                        ${safeSender} 
                        <span class="opacity-0 group-hover:opacity-100 transition duration-200 ml-2">${btnDelete}</span>
                    </div>
                    <div id="msg-body-${data.id}" class="bg-white border border-gray-200 text-gray-800 rounded-2xl rounded-tl-sm px-4 py-3 shadow-sm text-sm break-words">
                        ${safeBody}
                    </div>
                    <div class="text-left text-[10px] text-gray-400 mt-1 ml-1">${chatEscapeHtml(data.created_at)}</div>
                </div>
            </div>`;
        }
        container.insertAdjacentHTML('beforeend', html);
        container.scrollTop = container.scrollHeight; 
    }

    document.addEventListener('DOMContentLoaded', function () {
        const initType = @json($initialChatType ?? null);
        const initTarget = @json($initialTargetId ?? null);
        if (initType && initTarget) {
            const targetBtn = document.getElementById(`room-btn-${initType}-${initTarget}`);
            if (targetBtn) {
                targetBtn.click();
            }
        }
    });

    // ==========================================
    // NOTIFIKASI TOAST 
    // ==========================================
    function showNotification(name, message) {
        const container = document.getElementById('toast-container');
        const id = 'toast-' + Math.random().toString(36).substr(2, 9);
        
        const html = `
            <div id="${id}" class="bg-white border-l-4 border-[#43A1D5] shadow-lg rounded-r-lg p-4 w-72 transform transition-all duration-300 translate-x-full opacity-0 pointer-events-auto">
                <div class="flex items-start">
                    <div class="flex-1">
                        <h4 class="text-sm font-bold text-[#43A1D5] mb-1"><i class="fas fa-comment-dots mr-1"></i> Pesan dari ${name}</h4>
                        <p class="text-xs text-gray-700 whitespace-normal leading-relaxed line-clamp-3">${message}</p>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        
        const el = document.getElementById(id);
        setTimeout(() => el.classList.remove('translate-x-full', 'opacity-0'), 50);

        setTimeout(() => {
            if(document.getElementById(id)) {
                el.classList.add('translate-x-full', 'opacity-0');
                setTimeout(() => el.remove(), 300);
            }
        }, 8000);
    }
</script>
@endpush