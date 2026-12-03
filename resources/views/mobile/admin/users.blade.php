@extends('layouts.app')

@section('title', 'Manajemen Pengguna - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="p-4 space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-800">Pengguna</h2>
            <p class="text-xs text-gray-500">Total {{ $users->count() }} akun terdaftar</p>
        </div>
        <button type="button" onclick="document.getElementById('mobile-add-user').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-[#1C3B70] text-white text-xs font-bold shadow-sm">
            <i class="fas fa-user-plus mr-1"></i> Tambah
        </button>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="bg-red-50 border border-red-200 p-3 rounded-2xl text-xs text-red-700 font-semibold">{{ $errors->first() }}</div>
    @endif

    <!-- Form Tambah Pengguna -->
    <div id="mobile-add-user" class="hidden bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <form action="{{ route('users.store') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="name" placeholder="Nama Lengkap" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <input type="text" name="username" placeholder="Username" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <input type="email" name="email" placeholder="Email" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <input type="password" name="password" placeholder="Kata Sandi (min. 6 karakter)" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <select name="role_id" id="role_select" required onchange="toggleKelasInput()" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                <option value="">-- Pilih Peran --</option>
                @foreach($roles as $role)<option value="{{ $role->id }}">{{ $role->name }}</option>@endforeach
            </select>
            <div class="hidden" id="classroom_field">
                <select name="classroom_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    <option value="">-- Pilih Kelas Siswa --</option>
                    @foreach($classrooms as $room)<option value="{{ $room->id }}">{{ $room->name }} ({{ $room->department }})</option>@endforeach
                </select>
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-[#43A1D5] text-white text-xs font-bold">Simpan Pengguna</button>
        </form>
    </div>

    <!-- Search User -->
    <div class="relative">
        <i class="fas fa-search text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 text-xs"></i>
        <input type="text" oninput="filterMobileUsers(this.value)" placeholder="Cari nama, username, atau email..." class="w-full pl-9 pr-4 py-2.5 rounded-2xl bg-white border border-gray-200 text-xs outline-none">
    </div>

    <!-- Kartu Daftar Pengguna -->
    <div class="space-y-2.5">
        @foreach($users as $user)
        <div class="mobile-user-card bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between gap-2" data-search="{{ strtolower($user->name . ' ' . $user->username . ' ' . $user->email) }}">
            <div class="min-w-0">
                <div class="flex items-center space-x-2">
                    <h4 class="text-sm font-extrabold text-gray-800 truncate">{{ $user->name }}</h4>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold shrink-0 {{ ($user->role->name ?? '') === 'Superadmin' ? 'bg-purple-100 text-purple-700' : (($user->role->name ?? '') === 'Guru' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700') }}">
                        {{ $user->role->name ?? 'N/A' }}
                    </span>
                    @if($user->status === 'inactive')
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold shrink-0 bg-red-100 text-red-600">Nonaktif</span>
                    @endif
                </div>
                <p class="text-[11px] text-gray-500 truncate mt-0.5">{{ $user->username }} • {{ $user->email }}</p>
                @if($user->classroom)
                    <p class="text-[10px] font-semibold text-[#43A1D5] mt-0.5"><i class="fas fa-chalkboard mr-1"></i> {{ $user->classroom->name }}</p>
                @endif
            </div>

            <div class="flex items-center space-x-1.5 shrink-0">
                <button type="button"
                    data-id="{{ $user->id }}"
                    data-name="{{ $user->name }}"
                    data-username="{{ $user->username }}"
                    data-email="{{ $user->email }}"
                    data-role="{{ $user->role_id }}"
                    data-classroom="{{ $user->classroom_id }}"
                    data-status="{{ $user->status ?? 'active' }}"
                    onclick="openEditUserModal(this)"
                    class="p-2.5 rounded-xl bg-blue-50 text-[#1C3B70] text-xs"><i class="fas fa-edit"></i></button>
                @if(auth()->id() != $user->id)
                <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus pengguna ini?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="p-2.5 rounded-xl bg-red-50 text-red-500 text-xs"><i class="fas fa-trash-alt"></i></button>
                </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>

<!-- Mobile Bottom Sheet Edit User -->
<div id="editUserModal" class="hidden fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center">
    <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-2xl p-5 max-h-[90vh] overflow-y-auto space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-gray-100">
            <h3 class="text-sm font-extrabold text-gray-800"><i class="fas fa-user-edit text-[#43A1D5] mr-1.5"></i> Edit Pengguna</h3>
            <button type="button" onclick="closeEditUserModal()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center"><i class="fas fa-times text-xs"></i></button>
        </div>
        <form id="editUserForm" method="POST" class="space-y-3">
            @csrf @method('PUT')
            <input type="text" name="name" id="edit_user_name" placeholder="Nama Lengkap" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <input type="text" name="username" id="edit_user_username" placeholder="Username" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <input type="email" name="email" id="edit_user_email" placeholder="Email" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <div class="grid grid-cols-2 gap-2">
                <select name="role_id" id="edit_user_role" onchange="toggleEditKelasInput()" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <select name="status" id="edit_user_status" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
            <div id="edit_classroom_field" class="hidden">
                <select name="classroom_id" id="edit_user_classroom" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($classrooms as $class)
                        <option value="{{ $class->id }}">{{ $class->grade_level }} - {{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <input type="password" name="password" id="edit_user_password" placeholder="Password Baru (kosongkan jika tetap)" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <div class="flex gap-2 pt-1">
                <button type="button" onclick="closeEditUserModal()" class="flex-1 py-3 rounded-xl bg-gray-100 text-gray-700 font-bold text-xs">Batal</button>
                <button type="submit" class="flex-1 py-3 rounded-xl bg-[#43A1D5] text-white font-bold text-xs shadow-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleKelasInput() {
        const sel = document.getElementById('role_select');
        const txt = sel.options[sel.selectedIndex]?.text || '';
        document.getElementById('classroom_field').classList.toggle('hidden', txt.toLowerCase() !== 'siswa');
    }
    function toggleEditKelasInput() {
        const sel = document.getElementById('edit_user_role');
        const txt = sel.options[sel.selectedIndex]?.text || '';
        document.getElementById('edit_classroom_field').classList.toggle('hidden', txt.toLowerCase() !== 'siswa');
    }
    function openEditUserModal(btn) {
        document.getElementById('editUserForm').action = "{{ url('/users') }}/" + btn.dataset.id;
        document.getElementById('edit_user_name').value = btn.dataset.name || '';
        document.getElementById('edit_user_username').value = btn.dataset.username || '';
        document.getElementById('edit_user_email').value = btn.dataset.email || '';
        document.getElementById('edit_user_role').value = btn.dataset.role || '';
        document.getElementById('edit_user_classroom').value = btn.dataset.classroom || '';
        document.getElementById('edit_user_status').value = btn.dataset.status || 'active';
        document.getElementById('edit_user_password').value = '';
        toggleEditKelasInput();
        document.getElementById('editUserModal').classList.remove('hidden');
    }
    function closeEditUserModal() {
        document.getElementById('editUserModal').classList.add('hidden');
    }
    function filterMobileUsers(q) {
        const needle = (q || '').toLowerCase().trim();
        document.querySelectorAll('.mobile-user-card').forEach(el => {
            el.style.display = (!needle || (el.dataset.search || '').includes(needle)) ? '' : 'none';
        });
    }
</script>
@endpush
@endsection
