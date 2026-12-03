@extends('layouts.app')

@section('title', 'Data Akademik - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="p-4 space-y-4">
    <div>
        <h2 class="text-xl font-extrabold text-gray-800">Data Akademik</h2>
        <p class="text-xs text-gray-500">Kelola Mata Pelajaran &amp; Kelas</p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">{{ session('success') }}</div>
    @endif

    <!-- Segmented Tab Switcher -->
    <div class="bg-gray-200/70 p-1 rounded-2xl grid grid-cols-2 gap-1">
        <button type="button" onclick="switchAcademicTab('subjects', this)" class="acad-tab-btn py-2 rounded-xl text-xs font-extrabold bg-white text-[#1C3B70] shadow-xs">Mata Pelajaran</button>
        <button type="button" onclick="switchAcademicTab('classrooms', this)" class="acad-tab-btn py-2 rounded-xl text-xs font-bold text-gray-600">Daftar Kelas</button>
    </div>

    <!-- TAB MAPEL -->
    <div id="tab-subjects" class="space-y-4">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4">
            <h3 class="text-sm font-extrabold text-gray-800 mb-3">Tambah Mata Pelajaran</h3>
            <form action="{{ route('academics.subjects.store') }}" method="POST" class="space-y-2.5">
                @csrf
                <div class="grid grid-cols-3 gap-2">
                    <input type="text" name="code" placeholder="Kode" required class="px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                    <input type="text" name="name" placeholder="Nama Mapel" required class="col-span-2 px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                </div>
                <input type="text" name="description" placeholder="Deskripsi singkat (opsional)" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#43A1D5] text-white text-xs font-bold">Tambah Mapel</button>
            </form>
        </div>

        <div class="space-y-2.5">
            @forelse($subjects as $subject)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[10px] font-bold text-[#43A1D5]">{{ $subject->code }}</span>
                    <h4 class="text-sm font-extrabold text-gray-800 truncate">{{ $subject->name }}</h4>
                </div>
                <div class="flex space-x-1.5 shrink-0">
                    <button type="button"
                        data-id="{{ $subject->id }}"
                        data-code="{{ $subject->code }}"
                        data-name="{{ $subject->name }}"
                        data-description="{{ $subject->description }}"
                        onclick="openEditSubjectModal(this)"
                        class="p-2 rounded-xl bg-blue-50 text-[#1C3B70] text-xs"><i class="fas fa-edit"></i></button>
                    <form action="{{ route('academics.subjects.destroy', $subject->id) }}" method="POST" onsubmit="return confirm('Hapus mapel ini?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="p-2 rounded-xl bg-red-50 text-red-500 text-xs"><i class="fas fa-trash-alt"></i></button>
                    </form>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl p-6 text-center text-xs text-gray-400">Belum ada mata pelajaran.</div>
            @endforelse
        </div>
    </div>

    <!-- TAB KELAS -->
    <div id="tab-classrooms" class="hidden space-y-4">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4">
            <h3 class="text-sm font-extrabold text-gray-800 mb-3">Tambah Kelas Baru</h3>
            <form action="{{ route('academics.classrooms.store') }}" method="POST" class="space-y-2.5">
                @csrf
                <div class="grid grid-cols-3 gap-2">
                    <select name="grade_level" required class="px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                        <option value="X">Kelas X</option>
                        <option value="XI">Kelas XI</option>
                        <option value="XII">Kelas XII</option>
                    </select>
                    <input type="text" name="name" placeholder="Nama Kelas (IPS 1)" required class="col-span-2 px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                </div>
                <input type="text" name="department" placeholder="Jurusan / Peminatan" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#43A1D5] text-white text-xs font-bold">Tambah Kelas</button>
            </form>
        </div>

        <div class="space-y-2.5">
            @forelse($classrooms as $class)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="text-[10px] font-bold text-gray-400">Tingkat {{ $class->grade_level }} • {{ $class->department ?? 'Umum' }}</span>
                    <h4 class="text-sm font-extrabold text-[#1C3B70] truncate">{{ $class->name }}</h4>
                </div>
                <div class="flex space-x-1.5 shrink-0">
                    <a href="{{ route('academics.classrooms.show', $class->id) }}" class="px-2.5 py-2 rounded-xl bg-blue-50 text-blue-600 text-xs font-bold"><i class="fas fa-eye"></i></a>
                    <button type="button"
                        data-id="{{ $class->id }}"
                        data-grade="{{ $class->grade_level }}"
                        data-name="{{ $class->name }}"
                        data-department="{{ $class->department }}"
                        onclick="openEditClassroomModal(this)"
                        class="px-2.5 py-2 rounded-xl bg-amber-50 text-amber-600 text-xs"><i class="fas fa-edit"></i></button>
                    <form action="{{ route('academics.classrooms.destroy', $class->id) }}" method="POST" onsubmit="return confirm('Hapus kelas ini?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-2.5 py-2 rounded-xl bg-red-50 text-red-500 text-xs"><i class="fas fa-trash-alt"></i></button>
                    </form>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl p-6 text-center text-xs text-gray-400">Belum ada kelas terdaftar.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Modal Edit Mata Pelajaran -->
<div id="editSubjectModal" class="hidden fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center">
    <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-2xl p-5 space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-gray-100">
            <h3 class="text-sm font-extrabold text-gray-800">Edit Mata Pelajaran</h3>
            <button type="button" onclick="closeAcademicModal('editSubjectModal')" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center"><i class="fas fa-times text-xs"></i></button>
        </div>
        <form id="editSubjectForm" method="POST" class="space-y-3">
            @csrf @method('PUT')
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="code" id="edit_subject_code" placeholder="Kode" required class="px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                <input type="text" name="name" id="edit_subject_name" placeholder="Nama Mapel" required class="col-span-2 px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <input type="text" name="description" id="edit_subject_description" placeholder="Deskripsi singkat (opsional)" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <div class="flex gap-2">
                <button type="button" onclick="closeAcademicModal('editSubjectModal')" class="flex-1 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-bold text-xs">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-[#43A1D5] text-white font-bold text-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kelas -->
<div id="editClassroomModal" class="hidden fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center">
    <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-2xl p-5 space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-gray-100">
            <h3 class="text-sm font-extrabold text-gray-800">Edit Data Kelas</h3>
            <button type="button" onclick="closeAcademicModal('editClassroomModal')" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center"><i class="fas fa-times text-xs"></i></button>
        </div>
        <form id="editClassroomForm" method="POST" class="space-y-3">
            @csrf @method('PUT')
            <div class="grid grid-cols-3 gap-2">
                <select name="grade_level" id="edit_classroom_grade" required class="px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    <option value="X">Kelas X</option>
                    <option value="XI">Kelas XI</option>
                    <option value="XII">Kelas XII</option>
                </select>
                <input type="text" name="name" id="edit_classroom_name" placeholder="Nama Kelas" required class="col-span-2 px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <input type="text" name="department" id="edit_classroom_department" placeholder="Jurusan / Peminatan" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <div class="flex gap-2">
                <button type="button" onclick="closeAcademicModal('editClassroomModal')" class="flex-1 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-bold text-xs">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-[#43A1D5] text-white font-bold text-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function switchAcademicTab(tab, btn) {
        document.getElementById('tab-subjects').classList.toggle('hidden', tab !== 'subjects');
        document.getElementById('tab-classrooms').classList.toggle('hidden', tab !== 'classrooms');
        document.querySelectorAll('.acad-tab-btn').forEach(b => {
            b.classList.remove('bg-white', 'text-[#1C3B70]', 'shadow-xs', 'font-extrabold');
            b.classList.add('text-gray-600', 'font-bold');
        });
        btn.classList.add('bg-white', 'text-[#1C3B70]', 'shadow-xs', 'font-extrabold');
        btn.classList.remove('text-gray-600', 'font-bold');
    }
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
