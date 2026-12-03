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
            <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold text-[#43A1D5]">{{ $subject->code }}</span>
                    <h4 class="text-sm font-extrabold text-gray-800">{{ $subject->name }}</h4>
                </div>
                <form action="{{ route('academics.subjects.destroy', $subject->id) }}" method="POST" onsubmit="return confirm('Hapus mapel ini?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="p-2 rounded-xl bg-red-50 text-red-500 text-xs"><i class="fas fa-trash-alt"></i></button>
                </form>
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
            <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold text-gray-400">Tingkat {{ $class->grade_level }} • {{ $class->department ?? 'Umum' }}</span>
                    <h4 class="text-sm font-extrabold text-[#1C3B70]">{{ $class->name }}</h4>
                </div>
                <div class="flex space-x-2">
                    <a href="{{ route('academics.classrooms.show', $class->id) }}" class="px-3 py-2 rounded-xl bg-blue-50 text-blue-600 text-xs font-bold"><i class="fas fa-eye"></i></a>
                    <form action="{{ route('academics.classrooms.destroy', $class->id) }}" method="POST" onsubmit="return confirm('Hapus kelas ini?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3 py-2 rounded-xl bg-red-50 text-red-500 text-xs"><i class="fas fa-trash-alt"></i></button>
                    </form>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl p-6 text-center text-xs text-gray-400">Belum ada kelas terdaftar.</div>
            @endforelse
        </div>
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
</script>
@endpush
@endsection
