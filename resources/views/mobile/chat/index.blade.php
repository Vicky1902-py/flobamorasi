@extends('layouts.app')

@section('title', 'Live Chat & Diskusi')

@section('content')
<div class="pb-4">
    <!-- DAFTAR KONTAK & FORUM MOBILE -->
    <div id="mobile-chat-list">
        <!-- Header Pencarian & Filter ala Chat App -->
        <div class="bg-white px-4 pt-4 pb-3 border-b border-gray-100 sticky top-14 z-20 space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-gray-800">Pesan &amp; Diskusi</h2>
                    <p class="text-[11px] text-gray-500">Terhubung secara real-time</p>
                </div>
                <button type="button" onclick="window.handleNotifButtonClick && window.handleNotifButtonClick()" class="px-3 py-1.5 rounded-full bg-[#E5F3FA] text-[#1C3B70] text-xs font-bold active:scale-95 transition">
                    <i class="fas fa-bell mr-1"></i> Notif HP
                </button>
            </div>

            <!-- Search Bar -->
            <div class="relative">
                <i class="fas fa-search text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 text-xs"></i>
                <input type="text" id="chat-search-input" oninput="filterMobileChatContacts(this.value)" placeholder="Cari kelas, guru, atau teman..." class="w-full pl-9 pr-4 py-2.5 rounded-2xl bg-gray-100 text-xs outline-none focus:bg-white focus:ring-2 focus:ring-[#43A1D5]/30 transition">
            </div>

            <!-- Filter Tabs -->
            <div class="flex space-x-2">
                <button type="button" onclick="setChatFilter('all', this)" class="chat-filter-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#1C3B70] text-white">Semua</button>
                <button type="button" onclick="setChatFilter('group', this)" class="chat-filter-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600">Forum Kelas</button>
                <button type="button" onclick="setChatFilter('private', this)" class="chat-filter-pill px-3.5 py-1.5 rounded-full text-xs font-bold bg-gray-100 text-gray-600">Japri</button>
            </div>
        </div>

        <!-- Daftar Ruang Obrolan -->
        <div class="px-4 py-3 space-y-2.5" id="mobile-rooms-list">
            @if(auth()->user()->hasRole('Siswa') && auth()->user()->classroom_id)
                <button id="room-btn-group-{{ auth()->user()->classroom_id }}"
                        data-room-cat="group"
                        data-room-search="forum kelasku {{ strtolower(auth()->user()->classroom->name ?? '') }}"
                        onclick="openChat('group', {{ auth()->user()->classroom_id }}, 'Forum Kelas {{ addslashes(auth()->user()->classroom->name ?? '') }}')"
                        class="chat-room-item relative w-full flex items-center p-3.5 rounded-2xl bg-white border border-gray-100 shadow-2xs active:bg-blue-50 text-left transition">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white flex items-center justify-center text-lg mr-3.5 shrink-0">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center space-x-2">
                            <h4 class="text-sm font-extrabold text-gray-800 truncate">Forum Kelasku</h4>
                            <span class="px-2 py-0.5 rounded-full bg-blue-50 text-[#43A1D5] text-[9px] font-bold">GRUP</span>
                        </div>
                        <p class="text-xs text-gray-500 truncate mt-0.5">Diskusi bersama {{ auth()->user()->classroom->name ?? 'kelas' }}</p>
                    </div>
                    <div id="badge-group-{{ auth()->user()->classroom_id }}" class="hidden w-3 h-3 bg-red-500 rounded-full animate-pulse ml-2 shrink-0"></div>
                    <i class="fas fa-chevron-right text-gray-300 text-xs ml-2"></i>
                </button>
            @elseif(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Guru'))
                @foreach(\App\Models\Classroom::all() as $kelas)
                    <button id="room-btn-group-{{ $kelas->id }}"
                            data-room-cat="group"
                            data-room-search="kelas {{ strtolower($kelas->name) }} forum"
                            onclick="openChat('group', {{ $kelas->id }}, 'Forum Kelas {{ addslashes($kelas->name) }}')"
                            class="chat-room-item relative w-full flex items-center p-3.5 rounded-2xl bg-white border border-gray-100 shadow-2xs active:bg-blue-50 text-left transition">
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white flex items-center justify-center text-lg mr-3.5 shrink-0">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-extrabold text-gray-800 truncate">Forum Kelas {{ $kelas->name }}</h4>
                            <p class="text-xs text-blue-500 font-semibold truncate">Pantau Diskusi Siswa</p>
                        </div>
                        <div id="badge-group-{{ $kelas->id }}" class="hidden w-3 h-3 bg-red-500 rounded-full animate-pulse ml-2 shrink-0"></div>
                        <i class="fas fa-chevron-right text-gray-300 text-xs ml-2"></i>
                    </button>
                @endforeach
            @endif

            @foreach($users as $user)
                <button id="room-btn-private-{{ $user->id }}"
                        data-room-cat="private"
                        data-room-search="{{ strtolower($user->name) }}"
                        onclick="openChat('private', {{ $user->id }}, '{{ addslashes($user->name) }}')"
                        class="chat-room-item relative w-full flex items-center p-3.5 rounded-2xl bg-white border border-gray-100 shadow-2xs active:bg-gray-50 text-left transition">
                    <div class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-700 font-extrabold flex items-center justify-center text-base mr-3.5 shrink-0 uppercase">
                        {{ substr($user->name, 0, 1) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <h4 class="text-sm font-bold text-gray-800 truncate">{{ $user->name }}</h4>
                        <p class="text-xs text-gray-500 truncate">{{ $user->hasRole('Guru') || $user->hasRole('Superadmin') || $user->hasRole('Admin') ? 'Guru / Admin' : 'Siswa' }}</p>
                    </div>
                    <div id="badge-private-{{ $user->id }}" class="{{ in_array($user->id, $unreadPrivateSenders ?? []) ? '' : 'hidden' }} w-3 h-3 bg-red-500 rounded-full animate-pulse ml-2 shrink-0"></div>
                    <i class="fas fa-chevron-right text-gray-300 text-xs ml-2"></i>
                </button>
            @endforeach
        </div>
    </div>

    <!-- LAYAR OBROLAN PENUH ALA WHATSAPP / SHOPEE CHAT -->
    <div id="mobile-chat-room" class="hidden fixed inset-0 z-50 bg-[#F0F4F8] flex flex-col">
        <!-- Header Obrolan -->
        <div class="bg-white border-b border-gray-200 px-3 py-3 flex items-center justify-between shadow-xs shrink-0">
            <div class="flex items-center space-x-2.5 min-w-0">
                <button type="button" onclick="closeChatMobile()" class="w-9 h-9 rounded-full hover:bg-gray-100 flex items-center justify-center text-gray-600 shrink-0">
                    <i class="fas fa-arrow-left text-lg"></i>
                </button>
                <div id="active-chat-avatar" class="w-10 h-10 rounded-full bg-[#E5F3FA] text-[#1C3B70] font-extrabold flex items-center justify-center shrink-0">
                    <i class="fas fa-user"></i>
                </div>
                <div class="min-w-0">
                    <h3 id="active-chat-name" class="text-sm font-extrabold text-gray-800 truncate">Nama Kontak</h3>
                    <p class="text-[10px] text-green-600 font-semibold"><i class="fas fa-circle text-[7px] mr-1"></i> Real-time aktif</p>
                </div>
            </div>
            <button type="button" onclick="window.handleNotifButtonClick && window.handleNotifButtonClick()" class="px-2.5 py-1.5 rounded-full bg-gray-100 text-gray-600 text-[11px] font-bold shrink-0">
                <i class="fas fa-bell"></i>
            </button>
        </div>

        <!-- Daftar Pesan -->
        <div id="messages-container" class="flex-1 overflow-y-auto px-3.5 py-4 space-y-3"></div>

        <!-- Indikator Mengetik -->
        <div id="typing-indicator" class="hidden px-4 py-1.5 bg-white/90 text-[11px] text-gray-500 italic border-t border-gray-100 shrink-0">
            <i class="fas fa-pen text-[9px] mr-1 animate-pulse text-[#43A1D5]"></i> <span id="typing-text">Seseorang sedang mengetik...</span>
        </div>

        <!-- Indikator Mode Edit -->
        <div id="edit-indicator" class="hidden px-4 py-2 bg-amber-50 text-xs text-amber-800 border-t border-amber-200 flex justify-between items-center shrink-0">
            <span class="font-bold"><i class="fas fa-edit mr-1"></i> Mengedit pesan</span>
            <button type="button" onclick="cancelEdit()" class="text-xs font-bold text-red-500 px-2 py-0.5 bg-white rounded border border-amber-200">Batal</button>
        </div>

        <!-- Input Pesan -->
        <div class="bg-white border-t border-gray-200 p-2.5 shrink-0" style="padding-bottom: max(0.625rem, env(safe-area-inset-bottom));">
            <form id="chat-form" onsubmit="sendMessage(event)" class="flex items-center space-x-2">
                <input type="hidden" id="chat-type" value="">
                <input type="hidden" id="chat-target-id" value="">
                <input type="hidden" id="edit-message-id" value="">

                <input type="text" id="message-input" required autocomplete="off"
                       placeholder="Ketik pesan..."
                       class="flex-1 bg-gray-100 border border-transparent focus:bg-white focus:border-[#43A1D5] rounded-full px-4 py-2.5 text-sm outline-none">

                <button type="submit" class="w-11 h-11 rounded-full bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white flex items-center justify-center shadow-md active:scale-95 transition shrink-0">
                    <i class="fas fa-paper-plane text-sm"></i>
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
    let activeFilter = 'all';
    let typingTimeout;
    window.__activeChatRoom = null;

    const pusher = window.flobamorasiPusher || new Pusher(@json(config('services.pusher.key')), { cluster: @json(config('services.pusher.cluster')) });

    function chatEscapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function setChatFilter(cat, btn) {
        activeFilter = cat;
        document.querySelectorAll('.chat-filter-pill').forEach(b => {
            b.classList.remove('bg-[#1C3B70]', 'text-white');
            b.classList.add('bg-gray-100', 'text-gray-600');
        });
        btn.classList.remove('bg-gray-100', 'text-gray-600');
        btn.classList.add('bg-[#1C3B70]', 'text-white');
        filterMobileChatContacts(document.getElementById('chat-search-input').value);
    }

    function filterMobileChatContacts(query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll('.chat-room-item').forEach(el => {
            const catOk = activeFilter === 'all' || el.dataset.roomCat === activeFilter;
            const searchOk = !q || (el.dataset.roomSearch || '').includes(q);
            el.style.display = (catOk && searchOk) ? '' : 'none';
        });
    }

    @if(auth()->user()->hasRole('Siswa') && auth()->user()->classroom_id)
        const forumChannel = pusher.subscribe('kelas-{{ auth()->user()->classroom_id }}');
        forumChannel.bind('pesan-baru', function(data) { handleIncoming(data, 'group', {{ auth()->user()->classroom_id }}); });
        forumChannel.bind('mengetik', function(data) { handleTyping(data, 'group', {{ auth()->user()->classroom_id }}); });
        forumChannel.bind('pesan-dihapus', function(data) { handleDeletion(data); });
        forumChannel.bind('pesan-diedit', function(data) { handleUpdate(data); });
    @elseif(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Guru'))
        @foreach(\App\Models\Classroom::all() as $kls)
            const fCh_{{ $kls->id }} = pusher.subscribe('kelas-{{ $kls->id }}');
            fCh_{{ $kls->id }}.bind('pesan-baru', function(data) { handleIncoming(data, 'group', {{ $kls->id }}); });
            fCh_{{ $kls->id }}.bind('mengetik', function(data) { handleTyping(data, 'group', {{ $kls->id }}); });
            fCh_{{ $kls->id }}.bind('pesan-dihapus', function(data) { handleDeletion(data); });
            fCh_{{ $kls->id }}.bind('pesan-diedit', function(data) { handleUpdate(data); });
        @endforeach
    @endif

    @foreach($users as $user)
        @php
            $ids = [auth()->id(), $user->id]; sort($ids);
            $cName = 'japri-'.$ids[0].'-'.$ids[1];
        @endphp
        const ch_{{ $user->id }} = pusher.subscribe('{{ $cName }}');
        ch_{{ $user->id }}.bind('pesan-baru', function(data) { handleIncoming(data, 'private', {{ $user->id }}); });
        ch_{{ $user->id }}.bind('mengetik', function(data) { handleTyping(data, 'private', {{ $user->id }}); });
        ch_{{ $user->id }}.bind('pesan-dihapus', function(data) { handleDeletion(data); });
        ch_{{ $user->id }}.bind('pesan-diedit', function(data) { handleUpdate(data); });
    @endforeach

    function handleIncoming(data, type, targetId) {
        if (currentActiveType === type && currentActiveTarget == targetId) {
            renderMessage(data);
            document.getElementById('typing-indicator').classList.add('hidden');
            if (parseInt(data.sender_id, 10) !== myId && type === 'group') {
                fetch(`/chat/messages?type=${type}&target_id=${targetId}`).then(() => {
                    if (window.flobamorasiRefreshUnread) window.flobamorasiRefreshUnread();
                }).catch(() => {});
            }
        } else if (parseInt(data.sender_id, 10) !== myId) {
            const badge = document.getElementById('badge-' + type + '-' + targetId);
            if (badge) badge.classList.remove('hidden');
        }
    }

    function handleTyping(data, type, targetId) {
        if (currentActiveType === type && currentActiveTarget == targetId && parseInt(data.sender_id, 10) !== myId) {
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
            msgBody.insertAdjacentHTML('beforeend', ' <span class="text-[9px] opacity-75 ml-1 italic">(diedit)</span>');
        }
    }

    document.getElementById('message-input').addEventListener('input', function() {
        const type = document.getElementById('chat-type').value;
        const targetId = document.getElementById('chat-target-id').value;
        if (!type || !targetId) return;

        fetch('{{ route("chat.typing") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ type: type, target_id: targetId })
        }).catch(() => {});
    });

    function openChat(type, targetId, targetName) {
        currentActiveType = type;
        currentActiveTarget = targetId;
        window.__activeChatRoom = type + '-' + targetId;

        document.getElementById('mobile-chat-room').classList.remove('hidden');
        const bottomNav = document.getElementById('mobile-bottom-nav');
        if (bottomNav) bottomNav.classList.add('hidden');

        const badge = document.getElementById('badge-' + type + '-' + targetId);
        if (badge) badge.classList.add('hidden');

        document.getElementById('active-chat-name').innerText = targetName;
        document.getElementById('chat-type').value = type;
        document.getElementById('chat-target-id').value = targetId;

        const avatar = document.getElementById('active-chat-avatar');
        avatar.innerHTML = type === 'group' ? '<i class="fas fa-users"></i>' : chatEscapeHtml(targetName.charAt(0).toUpperCase());

        const container = document.getElementById('messages-container');
        container.innerHTML = '<div class="text-center text-[#43A1D5] my-10"><i class="fas fa-spinner fa-spin text-2xl mb-2"></i><p class="text-xs">Memuat riwayat...</p></div>';

        cancelEdit();

        fetch(`/chat/messages?type=${type}&target_id=${targetId}`)
            .then(res => res.json())
            .then(data => {
                container.innerHTML = '';
                if (data.messages && data.messages.length > 0) {
                    data.messages.forEach(msg => renderMessage(msg));
                } else {
                    container.innerHTML = '<div class="text-center text-xs text-gray-400 my-6">Mulai obrolan baru dengan ' + chatEscapeHtml(targetName) + '</div>';
                }
                container.scrollTop = container.scrollHeight;
                if (window.flobamorasiRefreshUnread) window.flobamorasiRefreshUnread();
            });
    }

    function closeChatMobile() {
        currentActiveType = null;
        currentActiveTarget = null;
        window.__activeChatRoom = null;
        document.getElementById('mobile-chat-room').classList.add('hidden');
        const bottomNav = document.getElementById('mobile-bottom-nav');
        if (bottomNav) bottomNav.classList.remove('hidden');
    }

    function sendMessage(e) {
        e.preventDefault();
        const input = document.getElementById('message-input');
        const body = input.value.trim();
        const editId = document.getElementById('edit-message-id').value;
        if (!body) return;

        const type = document.getElementById('chat-type').value;
        const targetId = document.getElementById('chat-target-id').value;

        let payload = { _token: '{{ csrf_token() }}', body: body };
        if (type === 'group') payload.classroom_id = targetId;
        else payload.receiver_id = targetId;

        input.value = '';

        if (editId) {
            fetch(`/chat/messages/${editId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            }).then(res => res.json()).then(data => {
                if (!data.success) alert("Gagal mengedit pesan.");
                cancelEdit();
            });
        } else {
            fetch('{{ route("chat.send") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            }).then(res => res.json()).then(data => {
                if (!data.success) alert("Gagal mengirim pesan.");
            });
        }
    }

    function toggleBubbleActions(id) {
        const panel = document.getElementById('msg-actions-' + id);
        if (panel) panel.classList.toggle('hidden');
    }

    function deleteMessage(id) {
        if (!confirm('Hapus pesan ini?')) return;
        fetch(`/chat/messages/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        }).then(res => res.json()).then(data => { if (!data.success) alert("Gagal menghapus pesan."); });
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
        const isMe = parseInt(data.sender_id, 10) === myId;
        const safeBody = chatEscapeHtml(data.body);
        const safeBodyAttr = safeBody.replace(/"/g, '&quot;');
        const safeSender = chatEscapeHtml(data.sender_name);

        const btnDelete = isAdmin ? `<button type="button" onclick="deleteMessage(${data.id})" class="px-2 py-0.5 rounded bg-red-50 text-red-600 text-[10px] font-bold"><i class="fas fa-trash mr-1"></i>Hapus</button>` : '';
        const btnEdit = isMe ? `<button type="button" data-msg-id="${data.id}" data-msg-body="${safeBodyAttr}" onclick="editMessage(this.dataset.msgId, this.dataset.msgBody)" class="px-2 py-0.5 rounded bg-blue-50 text-[#1C3B70] text-[10px] font-bold"><i class="fas fa-edit mr-1"></i>Edit</button>` : '';
        const hasActions = btnDelete !== '' || btnEdit !== '';

        let html = '';
        if (isMe) {
            html = `
            <div id="msg-container-${data.id}" class="flex flex-col items-end">
                <div ${hasActions ? `onclick="toggleBubbleActions(${data.id})"` : ''} class="max-w-[82%] bg-gradient-to-tr from-[#1C3B70] to-[#43A1D5] text-white rounded-2xl rounded-tr-xs px-3.5 py-2.5 shadow-xs text-xs leading-relaxed break-words">
                    <div id="msg-body-${data.id}">${safeBody}</div>
                </div>
                <div class="flex items-center space-x-2 mt-1">
                    <span class="text-[9px] text-gray-400">${chatEscapeHtml(data.created_at)}</span>
                    ${hasActions ? `<div id="msg-actions-${data.id}" class="hidden flex items-center space-x-1">${btnEdit}${btnDelete}</div>` : ''}
                </div>
            </div>`;
        } else {
            html = `
            <div id="msg-container-${data.id}" class="flex flex-col items-start">
                <span class="text-[10px] font-bold text-[#1C3B70] mb-0.5 ml-1">${safeSender}</span>
                <div ${hasActions ? `onclick="toggleBubbleActions(${data.id})"` : ''} class="max-w-[82%] bg-white border border-gray-200 text-gray-800 rounded-2xl rounded-tl-xs px-3.5 py-2.5 shadow-2xs text-xs leading-relaxed break-words">
                    <div id="msg-body-${data.id}">${safeBody}</div>
                </div>
                <div class="flex items-center space-x-2 mt-1 ml-1">
                    <span class="text-[9px] text-gray-400">${chatEscapeHtml(data.created_at)}</span>
                    ${hasActions ? `<div id="msg-actions-${data.id}" class="hidden flex items-center space-x-1">${btnDelete}</div>` : ''}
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
            if (targetBtn) targetBtn.click();
        }
    });
</script>
@endpush
