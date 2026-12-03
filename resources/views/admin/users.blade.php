@extends('layouts.app')

@section('title', 'Manajemen Pengguna - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-7xl mx-auto">
    
    <div class="mb-8 flex justify-between items-end">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Manajemen Pengguna</h2>
            <p class="text-gray-500 text-sm mt-1">Kelola akun Admin, Guru, dan Siswa beserta penempatan kelasnya.</p>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 mr-3 text-lg"></i>
        <p class="text-red-700 font-medium">{{ $errors->first() }}</p>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Form Tambah Pengguna (Kolom Kiri) -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-5 border-b border-gray-100 pb-3"><i class="fas fa-user-plus mr-2 text-primary"></i> Tambah Pengguna Baru</h3>
                
                <form action="{{ route('users.store') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Username</label>
                        <input type="text" name="username" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Kata Sandi</label>
                        <input type="password" name="password" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Peran (Role)</label>
                        <select name="role_id" id="role_select" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition bg-white" onchange="toggleKelasInput()">
                            <option value="">-- Pilih Peran --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Pilihan Kelas (Hanya muncul jika Role Siswa / ID 4) -->
                    <div class="mb-6 hidden" id="classroom_field">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Pilih Kelas / Rombel</label>
                        <select name="classroom_id" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition bg-white">
                            <option value="">-- Pilih Kelas Siswa --</option>
                            @foreach($classrooms as $room)
                                <option value="{{ $room->id }}">{{ $room->name }} ({{ $room->department }})</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="w-full bg-primary hover:bg-blue-600 text-white font-bold py-3 px-4 rounded-xl shadow-md transition transform hover:-translate-y-0.5">
                        Simpan Pengguna
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabel Daftar Pengguna (Kolom Kanan) -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 text-gray-500 text-sm border-b border-gray-100">
                                <th class="px-6 py-4 font-semibold">Nama & Email</th>
                                <th class="px-6 py-4 font-semibold">Username</th>
                                <th class="px-6 py-4 font-semibold">Role & Kelas</th>
                                <th class="px-6 py-4 font-semibold text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            @foreach($users as $user)
                            <tr class="border-b border-gray-50 hover:bg-gray-50/50 transition">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-gray-800">{{ $user->name }}
                                        @if($user->status === 'inactive')
                                            <span class="ml-1.5 px-2 py-0.5 text-[10px] font-bold rounded-full bg-red-100 text-red-600">Nonaktif</span>
                                        @endif
                                    </p>
                                    <p class="text-gray-500 text-xs">{{ $user->email }}</p>
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $user->username }}</td>
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full 
                                        @if($user->role->name == 'Superadmin') bg-purple-100 text-purple-700 
                                        @elseif($user->role->name == 'Guru') bg-blue-100 text-blue-700 
                                        @else bg-green-100 text-green-700 @endif">
                                        {{ $user->role->name ?? 'N/A' }}
                                    </span>
                                    @if($user->classroom)
                                        <span class="block mt-1 text-xs font-medium text-gray-500"><i class="fas fa-chalkboard mr-1"></i> {{ $user->classroom->name }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center space-x-2">
                                        <button type="button"
                                            data-id="{{ $user->id }}"
                                            data-name="{{ $user->name }}"
                                            data-username="{{ $user->username }}"
                                            data-email="{{ $user->email }}"
                                            data-role="{{ $user->role_id }}"
                                            data-classroom="{{ $user->classroom_id }}"
                                            data-status="{{ $user->status ?? 'active' }}"
                                            onclick="openEditUserModal(this)"
                                            class="text-blue-600 hover:text-blue-800 transition p-2 bg-blue-50 rounded-lg hover:bg-blue-100" title="Edit Pengguna">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        @if(auth()->id() != $user->id)
                                        <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 hover:text-red-700 transition p-2 bg-red-50 rounded-lg hover:bg-red-100" title="Hapus Pengguna">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                        @else
                                        <span class="text-xs text-gray-400 italic">Anda</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    </div>
</div>

<!-- MODAL EDIT PENGGUNA -->
<div id="editUserModal" class="hidden fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-lg p-6">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-user-edit text-[#43A1D5] mr-2"></i> Edit Data Pengguna</h3>
            <button type="button" onclick="closeEditUserModal()" class="text-gray-400 hover:text-gray-600 text-lg"><i class="fas fa-times"></i></button>
        </div>
        <form id="editUserForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="edit_user_name" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:border-primary outline-none text-sm">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" id="edit_user_username" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:border-primary outline-none text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                <input type="email" name="email" id="edit_user_email" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:border-primary outline-none text-sm">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Role</label>
                    <select name="role_id" id="edit_user_role" onchange="toggleEditKelasInput()" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:border-primary outline-none text-sm bg-white">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Status Akun</label>
                    <select name="status" id="edit_user_status" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:border-primary outline-none text-sm bg-white">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div id="edit_classroom_field" class="hidden">
                <label class="block text-sm font-semibold text-gray-700 mb-1">Kelas (Khusus Siswa)</label>
                <select name="classroom_id" id="edit_user_classroom" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:border-primary outline-none text-sm bg-white">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($classrooms as $class)
                        <option value="{{ $class->id }}">{{ $class->grade_level }} - {{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Reset Password (Opsional)</label>
                <input type="password" name="password" id="edit_user_password" placeholder="Kosongkan jika tidak ingin mengubah password" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 focus:border-primary outline-none text-sm">
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeEditUserModal()" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-bold text-sm">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#43A1D5] hover:bg-blue-600 text-white font-bold text-sm shadow-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleKelasInput() {
        const roleSelect = document.getElementById('role_select');
        const classroomField = document.getElementById('classroom_field');
        
        // Cek apakah opsi yang dipilih adalah Siswa (Biasanya ID role 4, atau sesuaikan dengan teks 'Siswa')
        const selectedText = roleSelect.options[roleSelect.selectedIndex].text;
        
        if (selectedText.toLowerCase() === 'siswa') {
            classroomField.classList.remove('hidden');
        } else {
            classroomField.classList.add('hidden');
        }
    }

    function toggleEditKelasInput() {
        const roleSelect = document.getElementById('edit_user_role');
        const classroomField = document.getElementById('edit_classroom_field');
        const selectedText = roleSelect.options[roleSelect.selectedIndex]?.text || '';
        classroomField.classList.toggle('hidden', selectedText.toLowerCase() !== 'siswa');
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
</script>
@endpush
@endsection