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
                                    <p class="font-bold text-gray-800">{{ $user->name }}</p>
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
                                    @if(auth()->id() != $user->id)
                                    <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 transition p-2 bg-red-50 rounded-lg hover:bg-red-100">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                    @else
                                    <span class="text-xs text-gray-400 italic">Anda</span>
                                    @endif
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
</script>
@endpush
@endsection