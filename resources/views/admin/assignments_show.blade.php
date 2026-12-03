@extends('layouts.app')

@section('title', 'Penilaian: ' . $assignment->title)

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    
    <!-- Header Tombol Kembali -->
    <div class="flex items-center space-x-4 mb-2">
        <a href="{{ route('assignments.index') }}" class="w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-sm text-gray-500 hover:text-purple-600 hover:shadow transition border border-gray-100">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Detail & Penilaian Tugas</h2>
            <p class="text-gray-500 text-sm mt-1">Periksa jawaban siswa dan berikan nilai yang sesuai.</p>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    <!-- KARTU INFORMASI TUGAS -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden relative">
        <div class="absolute top-0 right-0 w-32 h-32 bg-purple-50 rounded-bl-full -z-0"></div>
        <div class="p-6 relative z-10 flex flex-col md:flex-row md:items-start justify-between gap-6">
            
            <div class="flex-1">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="px-3 py-1 bg-purple-100 text-purple-700 text-xs font-bold rounded-full">{{ $assignment->course->title ?? 'Mata Pelajaran' }}</span>
                    <span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-bold rounded-full"><i class="fas fa-chalkboard text-blue-500 mr-1"></i> Kelas {{ $assignment->classroom->grade_level ?? '' }} {{ $assignment->classroom->name ?? '' }}</span>
                </div>
                <h3 class="text-2xl font-extrabold text-gray-800 mb-2">{{ $assignment->title }}</h3>
                <div class="prose max-w-none text-sm text-gray-600">
                    <p>{{ $assignment->description ?? 'Tidak ada instruksi khusus.' }}</p>
                </div>
                
                @if($assignment->attachment_url)
                <div class="mt-4">
                    <a href="{{ asset($assignment->attachment_url) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-gray-50 border border-gray-200 text-gray-700 text-sm font-bold rounded-lg hover:bg-gray-100 transition">
                        <i class="fas fa-paperclip text-purple-500 mr-2"></i> Lihat Lampiran Soal
                    </a>
                </div>
                @endif
            </div>

            <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 min-w-[200px] shrink-0 text-center">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Tenggat Waktu</p>
                @php
                    $deadline = \Carbon\Carbon::parse($assignment->deadline_date);
                    $isOverdue = now() > $deadline;
                @endphp
                <p class="text-lg font-bold {{ $isOverdue ? 'text-red-500' : 'text-gray-800' }}">
                    {{ $deadline->format('d M Y') }}<br>
                    <span class="text-sm">{{ $deadline->format('H:i') }} {{ config('app.timezone') === 'Asia/Makassar' ? 'WITA' : config('app.timezone') }}</span>
                </p>
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Terkumpul</p>
                    <p class="text-2xl font-black text-purple-600">{{ $assignment->submissions->count() }} <span class="text-sm text-gray-400 font-medium">Siswa</span></p>
                </div>
            </div>
        </div>
    </div>

    <!-- AREA PENILAIAN SISWA -->
    <div>
        <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-inbox text-purple-500 mr-2"></i> Daftar Pengumpulan
        </h3>
        
        <div class="space-y-6">
            @forelse($assignment->submissions as $submission)
                <div class="bg-white rounded-2xl shadow-sm border {{ $submission->score !== null ? 'border-green-200' : 'border-purple-200' }} overflow-hidden">
                    
                    <!-- Header Siswa -->
                    <div class="p-4 {{ $submission->score !== null ? 'bg-green-50/50' : 'bg-purple-50/50' }} border-b border-gray-100 flex justify-between items-center">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-purple-500 to-blue-400 text-white flex items-center justify-center font-bold shadow-sm">
                                {{ substr($submission->user->name ?? 'S', 0, 1) }}
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">{{ $submission->user->name ?? 'Siswa Tidak Diketahui' }}</h4>
                                <p class="text-xs text-gray-500">Dikumpulkan: {{ $submission->created_at->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                        <div>
                            @if($submission->score !== null)
                                <span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full"><i class="fas fa-check-circle mr-1"></i> Sudah Dinilai</span>
                            @else
                                <span class="px-3 py-1 bg-yellow-100 text-yellow-700 text-xs font-bold rounded-full"><i class="fas fa-clock mr-1"></i> Menunggu Penilaian</span>
                            @endif
                        </div>
                    </div>

                    <!-- Body Konten Jawaban & Form Nilai -->
                    <div class="p-6 grid grid-cols-1 lg:grid-cols-3 gap-8">
                        
                        <!-- Area Jawaban Siswa -->
                        <div class="lg:col-span-2 space-y-4">
                            @if($submission->answer_text)
                                <div>
                                    <h5 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Jawaban Teks:</h5>
                                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 text-gray-700 text-sm whitespace-pre-wrap">{{ $submission->answer_text }}</div>
                                </div>
                            @endif

                            @if($submission->answer_file_url)
                                <div>
                                    <h5 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">File Lampiran:</h5>
                                    <a href="{{ asset($submission->answer_file_url) }}" target="_blank" class="inline-flex items-center p-3 pr-5 bg-blue-50 border border-blue-100 rounded-xl hover:bg-blue-100 transition group">
                                        <div class="w-10 h-10 bg-white rounded-lg flex items-center justify-center text-blue-500 mr-3 shadow-sm group-hover:scale-105 transition transform">
                                            <i class="fas fa-file-download text-lg"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-blue-800">Unduh & Periksa File</p>
                                            <p class="text-xs text-blue-600">Klik untuk melihat jawaban dokumen/foto.</p>
                                        </div>
                                    </a>
                                </div>
                            @endif
                        </div>

                        <!-- Area Form Penilaian Guru -->
                        <div class="lg:col-span-1 bg-gray-50 p-5 rounded-xl border border-gray-200 relative">
                            <form action="{{ route('assignments.grade', $submission->id) }}" method="POST">
                                @csrf
                                <h5 class="text-sm font-bold text-gray-800 mb-4 border-b border-gray-200 pb-2">Berikan Penilaian</h5>
                                
                                <div class="mb-4">
                                    <label class="block text-xs font-bold text-gray-600 mb-1">Nilai (0 - 100)</label>
                                    <input type="number" name="score" min="0" max="100" value="{{ $submission->score }}" required class="w-full px-4 py-3 rounded-lg border {{ $submission->score !== null ? 'border-green-300 bg-green-50 text-green-700 font-bold text-xl' : 'border-gray-300 text-lg font-bold' }} focus:border-purple-500 outline-none text-center transition">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-xs font-bold text-gray-600 mb-1">Catatan / Feedback (Opsional)</label>
                                    <textarea name="teacher_feedback" rows="3" placeholder="Contoh: Kerja bagus, tingkatkan lagi!" class="w-full px-3 py-2 rounded-lg border border-gray-300 focus:border-purple-500 outline-none text-sm transition">{{ $submission->teacher_feedback }}</textarea>
                                </div>

                                <button type="submit" class="w-full {{ $submission->score !== null ? 'bg-green-600 hover:bg-green-700' : 'bg-purple-600 hover:bg-purple-700' }} text-white font-bold py-2.5 px-4 rounded-lg transition shadow-sm flex justify-center items-center">
                                    <i class="fas fa-save mr-2"></i> {{ $submission->score !== null ? 'Perbarui Nilai' : 'Simpan Nilai' }}
                                </button>
                            </form>
                        </div>
                        
                    </div>
                </div>
            @empty
                <div class="bg-white p-12 rounded-3xl border border-gray-100 text-center text-gray-400 border-dashed">
                    <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-gray-300">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-600 mb-1">Belum Ada Pengumpulan</h3>
                    <p class="text-sm">Belum ada siswa di kelas ini yang mengirimkan jawaban tugas.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection