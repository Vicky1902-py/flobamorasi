@extends('layouts.app')

@section('title', 'Manajemen Tugas - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="p-4 space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-gray-800">Manajemen Tugas</h2>
            <p class="text-xs text-gray-500">Buat &amp; nilai tugas LKS siswa</p>
        </div>
        <button type="button" onclick="document.getElementById('mobile-create-task').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-purple-600 text-white text-xs font-bold shadow-sm">
            <i class="fas fa-plus mr-1"></i> Buat Tugas
        </button>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="bg-red-50 border border-red-200 p-3 rounded-2xl text-xs text-red-700 font-semibold">{{ $errors->first() }}</div>
    @endif

    <!-- Form Buat Tugas -->
    <div id="mobile-create-task" class="hidden bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <form action="{{ route('assignments.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input type="text" name="title" placeholder="Judul Tugas / LKS" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <select name="course_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                <option value="" disabled selected>-- Pilih E-Book --</option>
                @foreach($courses as $course)<option value="{{ $course->id }}">{{ $course->title }}</option>@endforeach
            </select>
            <select name="classroom_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                <option value="" disabled selected>-- Pilih Kelas --</option>
                @foreach($classrooms as $class)<option value="{{ $class->id }}">{{ $class->grade_level }} {{ $class->name }}</option>@endforeach
            </select>
            <input type="datetime-local" name="deadline_date" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <textarea name="description" rows="2" placeholder="Instruksi pengerjaan..." class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs outline-none"></textarea>
            <input type="file" name="attachment_file" class="w-full text-xs text-gray-500">
            <button type="submit" class="w-full py-3 rounded-xl bg-purple-600 text-white text-xs font-bold">Terbitkan Tugas</button>
        </form>
    </div>

    <!-- Daftar Tugas Card -->
    <div class="space-y-3">
        @forelse($assignments as $assignment)
            @php
                $deadline = \Carbon\Carbon::parse($assignment->deadline_date);
                $isOverdue = now() > $deadline;
            @endphp
            <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 text-[10px] font-bold truncate">{{ $assignment->course->title ?? 'E-Book' }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-green-100 text-green-700 text-[10px] font-bold shrink-0">{{ $assignment->submissions->count() }} Terkumpul</span>
                </div>
                <h4 class="text-sm font-extrabold text-gray-800">{{ $assignment->title }}</h4>
                <div class="flex items-center justify-between text-[11px] text-gray-500">
                    <span><i class="fas fa-chalkboard mr-1"></i> {{ $assignment->classroom->grade_level ?? '' }} {{ $assignment->classroom->name ?? '' }}</span>
                    <span class="{{ $isOverdue ? 'text-red-500 font-bold' : '' }}">{{ $deadline->format('d M Y, H:i') }}</span>
                </div>
                @if($assignment->attachment_url)
                <a href="{{ asset($assignment->attachment_url) }}" target="_blank" class="inline-flex items-center text-[11px] font-bold text-[#43A1D5] underline">
                    <i class="fas fa-paperclip mr-1"></i> Lampiran Soal
                </a>
                @endif
                <div class="flex items-center justify-end space-x-2 pt-2 border-t border-gray-50">
                    <a href="{{ route('assignments.show', $assignment->id) }}" class="flex-1 py-2 rounded-xl bg-purple-50 text-purple-700 text-xs font-bold text-center">
                        <i class="fas fa-eye mr-1"></i> Periksa &amp; Nilai
                    </a>
                    <button type="button"
                        data-id="{{ $assignment->id }}"
                        data-title="{{ $assignment->title }}"
                        data-course="{{ $assignment->course_id }}"
                        data-classroom="{{ $assignment->classroom_id }}"
                        data-deadline="{{ $deadline->format('Y-m-d\TH:i') }}"
                        data-description="{{ $assignment->description }}"
                        onclick="openEditAssignmentModal(this)"
                        class="px-3 py-2 rounded-xl bg-blue-50 text-[#1C3B70] text-xs"><i class="fas fa-edit"></i></button>
                    <form action="{{ route('assignments.destroy', $assignment->id) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3 py-2 rounded-xl bg-red-50 text-red-500 text-xs"><i class="fas fa-trash-alt"></i></button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center text-xs text-gray-400 border border-dashed border-gray-200">Belum ada tugas dibuat.</div>
        @endforelse
    </div>
</div>

<!-- Modal Edit Tugas Mobile -->
<div id="editAssignmentModal" class="hidden fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center">
    <div class="bg-white w-full sm:max-w-md rounded-t-3xl sm:rounded-2xl p-5 max-h-[90vh] overflow-y-auto space-y-3">
        <div class="flex items-center justify-between pb-2 border-b border-gray-100">
            <h3 class="text-sm font-extrabold text-gray-800">Edit Tugas</h3>
            <button type="button" onclick="closeEditAssignmentModal()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center"><i class="fas fa-times text-xs"></i></button>
        </div>
        <form id="editAssignmentForm" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf @method('PUT')
            <input type="text" name="title" id="edit_assign_title" placeholder="Judul Tugas" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <select name="course_id" id="edit_assign_course" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                @foreach($courses as $c)
                    <option value="{{ $c->id }}">{{ $c->title }}</option>
                @endforeach
            </select>
            <select name="classroom_id" id="edit_assign_classroom" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                @foreach($classrooms as $class)
                    <option value="{{ $class->id }}">{{ $class->grade_level }} - {{ $class->name }}</option>
                @endforeach
            </select>
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Tenggat Waktu</label>
                <input type="datetime-local" name="deadline_date" id="edit_assign_deadline" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <textarea name="description" id="edit_assign_description" rows="3" placeholder="Instruksi / Deskripsi Tugas" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none"></textarea>
            <div>
                <label class="block text-[11px] font-bold text-gray-600 mb-1">Ganti Lampiran Soal (Opsional)</label>
                <input type="file" name="attachment_file" class="w-full text-xs text-gray-500">
            </div>
            <div class="flex gap-2">
                <button type="button" onclick="closeEditAssignmentModal()" class="flex-1 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-bold text-xs">Batal</button>
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-purple-600 text-white font-bold text-xs">Simpan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openEditAssignmentModal(btn) {
        document.getElementById('editAssignmentForm').action = "{{ url('/assignments') }}/" + btn.dataset.id;
        document.getElementById('edit_assign_title').value = btn.dataset.title || '';
        document.getElementById('edit_assign_course').value = btn.dataset.course || '';
        document.getElementById('edit_assign_classroom').value = btn.dataset.classroom || '';
        document.getElementById('edit_assign_deadline').value = btn.dataset.deadline || '';
        document.getElementById('edit_assign_description').value = btn.dataset.description || '';
        document.getElementById('editAssignmentModal').classList.remove('hidden');
    }
    function closeEditAssignmentModal() {
        document.getElementById('editAssignmentModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
