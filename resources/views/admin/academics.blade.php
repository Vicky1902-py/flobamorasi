@extends('layouts.app')

@section('title', 'Data Akademik - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Data Induk Akademik</h2>
        <p class="text-gray-500 text-sm mt-1">Kelola daftar Rombongan Belajar (Kelas) dan Mata Pelajaran sekolah.</p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
        
        <!-- KOLOM KIRI: Manajemen Mata Pelajaran -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-book-open mr-2 text-primary"></i> Mata Pelajaran</h3>
            </div>
            
            <div class="p-6">
                <!-- Form Tambah Mapel -->
                <form action="{{ route('academics.subjects.store') }}" method="POST" class="mb-8 p-4 bg-gray-50 rounded-xl border border-gray-100">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Kode Mapel</label>
                            <input type="text" name="code" placeholder="Contoh: MP-KODING" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Mata Pelajaran</label>
                            <input type="text" name="name" placeholder="Contoh: Koding & Kecerdasan Artifisial" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-primary">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi Singkat (Opsional)</label>
                        <input type="text" name="description" placeholder="Materi pembelajaran bahasa pemrograman dan AI untuk SMK" class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-primary">
                    </div>
                    <button type="submit" class="w-full bg-primary hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg transition text-sm">Tambah Mapel</button>
                </form>

                <!-- Tabel Daftar Mapel -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="text-gray-500 border-b border-gray-200">
                                <th class="pb-2 font-semibold">Kode</th>
                                <th class="pb-2 font-semibold">Mata Pelajaran</th>
                                <th class="pb-2 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subjects as $subject)
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 font-medium text-primary">{{ $subject->code }}</td>
                                <td class="py-3 font-bold text-gray-800">{{ $subject->name }}</td>
                                <td class="py-3 text-right flex justify-end items-center space-x-2">
                                    <button type="button"
                                        data-id="{{ $subject->id }}"
                                        data-code="{{ $subject->code }}"
                                        data-name="{{ $subject->name }}"
                                        data-description="{{ $subject->description }}"
                                        onclick="openEditSubjectModal(this)"
                                        class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 p-2 rounded-lg transition" title="Edit Mapel">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('academics.subjects.destroy', $subject->id) }}" method="POST" onsubmit="return confirm('Hapus mapel ini?');" class="m-0">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-600 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="py-4 text-center text-gray-400 italic">Belum ada mata pelajaran.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Manajemen Kelas / Rombel -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-chalkboard text-primary mr-2"></i> Kelas & Program Keahlian</h3>
            </div>
            
            <div class="p-6">
                <!-- Form Tambah Kelas -->
                <form action="{{ route('academics.classrooms.store') }}" method="POST" class="mb-8 p-4 bg-gray-50 rounded-xl border border-gray-100">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tingkat</label>
                            <select name="grade_level" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-primary bg-white">
                                <option value="X">Kelas X</option>
                                <option value="XI">Kelas XI</option>
                                <option value="XII">Kelas XII</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Rombel / Kelas</label>
                            <input type="text" name="name" placeholder="Contoh: X RPL 1" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-primary">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jurusan / Keahlian</label>
                        <input type="text" name="department" placeholder="Contoh: Rekayasa Perangkat Lunak" class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-primary">
                    </div>
                    <button type="submit" class="w-full bg-primary hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg transition text-sm">Tambah Kelas</button>
                </form>

                <!-- Tabel Daftar Kelas -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="text-gray-500 border-b border-gray-200">
                                <th class="pb-2 font-semibold">Tingkat</th>
                                <th class="pb-2 font-semibold">Nama Kelas</th>
                                <th class="pb-2 font-semibold">Jurusan</th>
                                <th class="pb-2 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($classrooms as $class)
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 font-bold text-gray-700">{{ $class->grade_level }}</td>
                                <td class="py-3 font-bold text-primary">{{ $class->name }}</td>
                                <td class="py-3 text-gray-500 text-xs">{{ $class->department ?? '-' }}</td>
                                <!-- TOMBOL AKSI YANG DIPERBARUI -->
                                <td class="py-3 text-right flex justify-end items-center space-x-2">
                                    <a href="{{ route('academics.classrooms.show', $class->id) }}" class="text-blue-500 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 p-2 rounded-lg transition" title="Lihat Detail Siswa">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button"
                                        data-id="{{ $class->id }}"
                                        data-grade="{{ $class->grade_level }}"
                                        data-name="{{ $class->name }}"
                                        data-department="{{ $class->department }}"
                                        onclick="openEditClassroomModal(this)"
                                        class="text-amber-600 hover:text-amber-700 bg-amber-50 hover:bg-amber-100 p-2 rounded-lg transition" title="Edit Kelas">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('academics.classrooms.destroy', $class->id) }}" method="POST" onsubmit="return confirm('Hapus kelas ini? Semua data siswa di dalamnya mungkin akan kehilangan relasi kelas.');" class="m-0">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-600 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition" title="Hapus Kelas">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="py-4 text-center text-gray-400 italic">Belum ada kelas terdaftar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal Edit Mata Pelajaran -->
<div id="editSubjectModal" class="hidden fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md p-6">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-book text-primary mr-2"></i> Edit Mata Pelajaran</h3>
            <button type="button" onclick="closeAcademicModal('editSubjectModal')" class="text-gray-400 hover:text-gray-600 text-lg"><i class="fas fa-times"></i></button>
        </div>
        <form id="editSubjectForm" method="POST" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kode</label>
                    <input type="text" name="code" id="edit_subject_code" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm outline-none">
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nama Mapel</label>
                    <input type="text" name="name" id="edit_subject_name" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi (Opsional)</label>
                <textarea name="description" id="edit_subject_description" rows="2" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm outline-none"></textarea>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeAcademicModal('editSubjectModal')" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-bold text-sm">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary hover:bg-blue-600 text-white font-bold text-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kelas -->
<div id="editClassroomModal" class="hidden fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-100 w-full max-w-md p-6">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-chalkboard-teacher text-primary mr-2"></i> Edit Data Kelas</h3>
            <button type="button" onclick="closeAcademicModal('editClassroomModal')" class="text-gray-400 hover:text-gray-600 text-lg"><i class="fas fa-times"></i></button>
        </div>
        <form id="editClassroomForm" method="POST" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tingkat</label>
                    <select name="grade_level" id="edit_classroom_grade" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-sm outline-none">
                        <option value="X">Kelas X</option>
                        <option value="XI">Kelas XI</option>
                        <option value="XII">Kelas XII</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nama Kelas</label>
                    <input type="text" name="name" id="edit_classroom_name" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Jurusan / Peminatan</label>
                <input type="text" name="department" id="edit_classroom_department" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm outline-none">
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeAcademicModal('editClassroomModal')" class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-bold text-sm">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary hover:bg-blue-600 text-white font-bold text-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openEditSubjectModal(btn) {
        document.getElementById('editSubjectForm').action = "{{ url('/academics/subjects') }}/" + btn.dataset.id;
        document.getElementById('edit_subject_code').value = btn.dataset.code || '';
        document.getElementById('edit_subject_name').value = btn.dataset.name || '';
        document.getElementById('edit_subject_description').value = btn.dataset.description || '';
        document.getElementById('editSubjectModal').classList.remove('hidden');
    }
    function openEditClassroomModal(btn) {
        document.getElementById('editClassroomForm').action = "{{ url('/academics/classrooms') }}/" + btn.dataset.id;
        document.getElementById('edit_classroom_grade').value = btn.dataset.grade || 'X';
        document.getElementById('edit_classroom_name').value = btn.dataset.name || '';
        document.getElementById('edit_classroom_department').value = btn.dataset.department || '';
        document.getElementById('editClassroomModal').classList.remove('hidden');
    }
    function closeAcademicModal(id) {
        document.getElementById(id).classList.add('hidden');
    }
</script>
@endpush
@endsection