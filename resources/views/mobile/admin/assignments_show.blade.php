@extends('layouts.app')

@section('title', 'Penilaian: ' . $assignment->title)

@section('content')
<div class="p-4 space-y-4">
    <div class="flex items-center space-x-3">
        <a href="{{ route('assignments.index') }}" class="w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-600 shrink-0">
            <i class="fas fa-arrow-left text-sm"></i>
        </a>
        <div class="min-w-0">
            <h2 class="text-base font-extrabold text-gray-800 truncate">{{ $assignment->title }}</h2>
            <p class="text-[11px] text-gray-500">Kelas {{ $assignment->classroom->grade_level ?? '' }} {{ $assignment->classroom->name ?? '' }} • {{ $assignment->submissions->count() }} Terkumpul</p>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">{{ session('success') }}</div>
    @endif

    @php
        $tzLabel = config('app.timezone') === 'Asia/Makassar' ? 'WITA' : config('app.timezone');
    @endphp
    <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 space-y-2.5">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 text-[10px] font-bold">{{ $assignment->course->title ?? 'Mata Pelajaran' }}</span>
            <span class="px-2.5 py-0.5 rounded-full bg-red-50 text-red-600 text-[10px] font-bold">
                <i class="far fa-clock mr-1"></i>{{ \Carbon\Carbon::parse($assignment->deadline_date)->format('d M Y, H:i') }} {{ $tzLabel }}
            </span>
        </div>
        @if($assignment->description)
            <p class="text-xs text-gray-600 leading-relaxed">{{ $assignment->description }}</p>
        @endif
        @if($assignment->attachment_url)
            <a href="{{ asset($assignment->attachment_url) }}" target="_blank" class="inline-flex items-center px-3 py-2 rounded-xl bg-gray-50 border border-gray-200 text-xs font-bold text-gray-700">
                <i class="fas fa-paperclip text-purple-500 mr-1.5"></i> Lihat Lampiran Soal
            </a>
        @endif
    </div>

    <div class="space-y-3.5">
        @forelse($assignment->submissions as $submission)
            <div class="bg-white rounded-2xl border {{ $submission->score !== null ? 'border-green-200' : 'border-purple-200' }} shadow-xs p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-extrabold text-gray-800">{{ $submission->user->name ?? 'Siswa' }}</h4>
                        <p class="text-[10px] text-gray-400">{{ $submission->created_at->format('d M Y, H:i') }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $submission->score !== null ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                        {{ $submission->score !== null ? 'Nilai: ' . $submission->score : 'Belum Dinilai' }}
                    </span>
                </div>

                @if($submission->answer_text)
                    <div class="bg-gray-50 p-3 rounded-xl text-xs text-gray-700 whitespace-pre-wrap">{{ $submission->answer_text }}</div>
                @endif

                @if($submission->answer_file_url)
                    <a href="{{ asset($submission->answer_file_url) }}" target="_blank" class="inline-flex items-center px-3.5 py-2 rounded-xl bg-blue-50 text-blue-700 text-xs font-bold">
                        <i class="fas fa-file-download mr-1.5"></i> Lihat File Jawaban
                    </a>
                @endif

                <form action="{{ route('assignments.grade', $submission->id) }}" method="POST" class="pt-2 border-t border-gray-100 space-y-2.5">
                    @csrf
                    <div class="grid grid-cols-3 gap-2">
                        <input type="number" name="score" min="0" max="100" value="{{ $submission->score }}" placeholder="Nilai" required class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-bold text-center outline-none">
                        <input type="text" name="teacher_feedback" value="{{ $submission->teacher_feedback }}" placeholder="Catatan guru..." class="col-span-2 px-3 py-2 rounded-xl border border-gray-200 text-xs outline-none">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-purple-600 text-white text-xs font-bold">Simpan Nilai</button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center text-xs text-gray-400 border border-dashed border-gray-200">Belum ada pengumpulan tugas.</div>
        @endforelse
    </div>
</div>
@endsection
