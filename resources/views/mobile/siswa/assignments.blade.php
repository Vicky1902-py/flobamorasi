@extends('layouts.app')

@section('title', 'Tugas Saya - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="p-4 space-y-4">
    <div>
        <h2 class="text-xl font-extrabold text-gray-800">Daftar Tugas LKS</h2>
        <p class="text-xs text-gray-500 mt-0.5">Kerjakan dan kirim jawaban sebelum tenggat waktu.</p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3.5 rounded-2xl flex items-center text-xs text-green-700 font-semibold">
        <i class="fas fa-check-circle text-green-500 mr-2.5 text-base"></i> {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 p-3.5 rounded-2xl flex items-center text-xs text-red-700 font-semibold">
        <i class="fas fa-exclamation-circle text-red-500 mr-2.5 text-base"></i> {{ $errors->first() }}
    </div>
    @endif

    <div class="space-y-3.5">
        @forelse($assignments as $assignment)
            @php
                $submission = $assignment->submissions->first();
                $isOverdue = now() > \Carbon\Carbon::parse($assignment->deadline_date);
            @endphp

            <div class="bg-white rounded-2xl border {{ $submission ? 'border-green-200' : ($isOverdue ? 'border-red-200' : 'border-gray-100') }} shadow-xs overflow-hidden">
                <div class="p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-700 text-[10px] font-bold truncate">
                            {{ $assignment->course->title ?? 'Mata Pelajaran' }}
                        </span>
                        @if($submission)
                            <span class="px-2.5 py-0.5 rounded-full bg-green-100 text-green-700 text-[10px] font-bold shrink-0">
                                <i class="fas fa-check mr-1"></i> Terkumpul
                            </span>
                        @elseif($isOverdue)
                            <span class="px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-bold shrink-0">Terlambat</span>
                        @endif
                    </div>

                    <h3 class="text-sm font-extrabold text-gray-800">{{ $assignment->title }}</h3>
                    <p class="text-[11px] text-gray-500">
                        <i class="far fa-clock mr-1"></i> Deadline: <strong class="{{ $isOverdue && !$submission ? 'text-red-500' : 'text-gray-700' }}">{{ \Carbon\Carbon::parse($assignment->deadline_date)->format('d M Y, H:i') }}</strong>
                    </p>

                    <button type="button" onclick="toggleMobileTaskForm('form_{{ $assignment->id }}')" class="w-full py-2.5 rounded-xl bg-[#E5F3FA] text-[#1C3B70] text-xs font-extrabold flex items-center justify-center">
                        <span>{{ $submission ? 'Lihat Jawaban & Nilai' : 'Kerjakan Tugas' }}</span>
                        <i class="fas fa-chevron-down ml-1.5 text-[10px]"></i>
                    </button>
                </div>

                <div id="form_{{ $assignment->id }}" class="hidden p-4 pt-0 border-t border-gray-100 space-y-4">
                    <div class="pt-3 text-xs text-gray-600 leading-relaxed">
                        <p class="font-bold text-gray-800 mb-1">Instruksi:</p>
                        <p>{{ $assignment->description ?? 'Tidak ada instruksi tambahan.' }}</p>

                        @if($assignment->attachment_url)
                            <a href="{{ asset($assignment->attachment_url) }}" target="_blank" download class="mt-3 inline-flex items-center px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold">
                                <i class="fas fa-download mr-1.5"></i> Unduh File Soal
                            </a>
                        @endif
                    </div>

                    @if($submission && $submission->score !== null)
                        <div class="bg-purple-50 border border-purple-100 rounded-2xl p-3.5 flex items-center space-x-3.5">
                            <div class="w-14 h-14 rounded-2xl bg-white border-2 border-purple-200 flex flex-col items-center justify-center shrink-0">
                                <span class="text-[9px] font-bold text-purple-400">NILAI</span>
                                <span class="text-xl font-black text-purple-600">{{ $submission->score }}</span>
                            </div>
                            <div class="text-xs">
                                <p class="font-bold text-purple-900">Catatan Guru:</p>
                                <p class="text-purple-700 italic">"{{ $submission->teacher_feedback ?? 'Tidak ada catatan.' }}"</p>
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('siswa.assignments.submit', $assignment->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Jawaban Teks</label>
                            <textarea name="answer_text" rows="4" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none focus:border-[#43A1D5]" {{ ($submission && $submission->score !== null) ? 'disabled' : '' }}>{{ $submission->answer_text ?? '' }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Upload File Jawaban</label>
                            @if($submission && $submission->answer_file_url)
                                <a href="{{ asset($submission->answer_file_url) }}" target="_blank" class="inline-block text-xs font-bold text-blue-600 mb-2 underline">Lihat file yang dikirim</a>
                            @endif
                            @if(!$submission || $submission->score === null)
                                <input type="file" name="answer_file" class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:bg-blue-50 file:text-blue-700 file:font-bold">
                            @endif
                        </div>

                        @if(!$submission || $submission->score === null)
                            @if(!$isOverdue || $submission)
                                <button type="submit" class="w-full py-3 rounded-xl bg-[#43A1D5] text-white font-bold text-xs shadow-sm">
                                    <i class="fas fa-paper-plane mr-1.5"></i> {{ $submission ? 'Perbarui Jawaban' : 'Kirim Jawaban' }}
                                </button>
                            @else
                                <div class="p-3 bg-red-50 text-red-600 rounded-xl text-xs font-bold text-center">Batas waktu pengumpulan sudah lewat.</div>
                            @endif
                        @endif
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center border border-dashed border-gray-200">
                <i class="fas fa-clipboard-check text-3xl text-gray-300 mb-2"></i>
                <p class="text-xs font-bold text-gray-600">Tidak Ada Tugas Aktif</p>
            </div>
        @endforelse
    </div>
</div>

@push('scripts')
<script>
    function toggleMobileTaskForm(id) {
        document.getElementById(id).classList.toggle('hidden');
    }
</script>
@endpush
@endsection
