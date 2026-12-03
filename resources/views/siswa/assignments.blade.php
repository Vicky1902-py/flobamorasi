@extends('layouts.app')

@section('title', 'Tugas Saya - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-5xl mx-auto space-y-8">
    
    <div>
        <h2 class="text-3xl font-extrabold text-gray-800">Daftar Tugas LKS</h2>
        <p class="text-gray-500 mt-2">Kerjakan dan kumpulkan tugas sebelum batas waktu berakhir.</p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif
    
    @if($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 mr-3 text-lg"></i>
        <p class="text-red-700 font-medium">{{ $errors->first() }}</p>
    </div>
    @endif

    <div class="space-y-6">
        @forelse($assignments as $assignment)
            @php
                $submission = $assignment->submissions->first();
                $isOverdue = now() > \Carbon\Carbon::parse($assignment->deadline_date);
            @endphp
            
            <div class="bg-white rounded-2xl shadow-sm border {{ $submission ? 'border-green-200' : ($isOverdue ? 'border-red-200' : 'border-gray-200') }} overflow-hidden">
                <!-- Header Tugas -->
                <div class="p-6 {{ $submission ? 'bg-green-50/30' : ($isOverdue ? 'bg-red-50/30' : 'bg-gray-50/50') }} flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-gray-100">
                    <div>
                        <div class="flex items-center space-x-3 mb-2">
                            <span class="text-xs font-bold px-3 py-1 rounded-full bg-white border border-gray-200 text-gray-600 shadow-sm">
                                {{ $assignment->course->title ?? 'Mata Pelajaran' }}
                            </span>
                            @if($submission)
                                <span class="text-xs font-bold px-3 py-1 rounded-full bg-green-100 text-green-700"><i class="fas fa-check mr-1"></i> Terkumpul</span>
                            @elseif($isOverdue)
                                <span class="text-xs font-bold px-3 py-1 rounded-full bg-red-100 text-red-700"><i class="fas fa-times mr-1"></i> Terlambat</span>
                            @endif
                        </div>
                        <h3 class="text-xl font-bold text-gray-800">{{ $assignment->title }}</h3>
                        <p class="text-sm text-gray-500 mt-1"><i class="far fa-clock mr-1"></i> Tenggat Waktu: <strong class="{{ $isOverdue && !$submission ? 'text-red-500' : 'text-gray-700' }}">{{ \Carbon\Carbon::parse($assignment->deadline_date)->format('d F Y, H:i') }}</strong></p>
                    </div>
                    
                    <button onclick="toggleForm('form_{{ $assignment->id }}')" class="shrink-0 px-5 py-2.5 bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-700 hover:bg-gray-50 transition shadow-sm">
                        {{ $submission ? 'Lihat Jawaban' : 'Kerjakan Tugas' }} <i class="fas fa-chevron-down ml-2"></i>
                    </button>
                </div>

                <!-- Area Pengerjaan (Disembunyikan secara default) -->
                <div id="form_{{ $assignment->id }}" class="hidden p-6 md:p-8">
                    
                    <!-- Instruksi & Soal -->
                    <div class="mb-8 prose max-w-none text-gray-700">
                        <h4 class="font-bold text-lg mb-2 text-gray-800">Instruksi:</h4>
                        <p>{{ $assignment->description ?? 'Tidak ada instruksi tambahan.' }}</p>
                        
                        @if($assignment->attachment_url)
                            <div class="mt-4 p-4 bg-blue-50 border border-blue-100 rounded-xl inline-block">
                                <p class="text-sm font-bold text-blue-800 mb-2">File Lampiran Soal:</p>
                                <a href="{{ asset($assignment->attachment_url) }}" target="_blank" download class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-bold rounded-lg hover:bg-blue-700">
                                    <i class="fas fa-download mr-2"></i> Unduh File
                                </a>
                            </div>
                        @endif
                    </div>

                    <hr class="border-gray-100 mb-8">

                    <!-- Feedback Guru (Jika sudah dinilai) -->
                    @if($submission && $submission->score !== null)
                        <div class="bg-purple-50 border border-purple-100 rounded-2xl p-6 mb-8 flex flex-col md:flex-row items-center gap-6">
                            <div class="w-24 h-24 shrink-0 rounded-full bg-white border-4 border-purple-200 flex items-center justify-center flex-col shadow-sm">
                                <span class="text-xs font-bold text-purple-400">NILAI</span>
                                <span class="text-3xl font-black text-purple-600">{{ $submission->score }}</span>
                            </div>
                            <div>
                                <h4 class="font-bold text-purple-800 mb-1">Catatan dari Guru:</h4>
                                <p class="text-purple-700 text-sm italic">"{{ $submission->teacher_feedback ?? 'Tidak ada catatan.' }}"</p>
                            </div>
                        </div>
                    @endif

                    <!-- Form Pengumpulan Jawaban -->
                    <form action="{{ route('siswa.assignments.submit', $assignment->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Jawaban Teks (Opsional)</label>
                                <textarea name="answer_text" rows="5" class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-[#43A1D5] outline-none transition" {{ ($submission && $submission->score !== null) ? 'disabled' : '' }}>{{ $submission->answer_text ?? '' }}</textarea>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Upload File Jawaban (Opsional)</label>
                                @if($submission && $submission->answer_file_url)
                                    <div class="mb-3 p-3 bg-gray-50 rounded-lg border border-gray-200 text-sm">
                                        File saat ini: <a href="{{ asset($submission->answer_file_url) }}" target="_blank" class="text-blue-500 font-bold hover:underline">Lihat File</a>
                                    </div>
                                @endif
                                
                                @if(!$submission || $submission->score === null)
                                <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:bg-gray-50 transition cursor-pointer h-[132px] flex flex-col justify-center">
                                    <input type="file" name="answer_file" class="block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 mx-auto">
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Tombol Submit -->
                        @if(!$submission || $submission->score === null)
                            @if(!$isOverdue)
                                <button type="submit" class="bg-[#43A1D5] hover:bg-blue-600 text-white font-bold py-3 px-8 rounded-xl shadow-md transition flex items-center">
                                    <i class="fas fa-paper-plane mr-2"></i> {{ $submission ? 'Perbarui Jawaban' : 'Kirim Jawaban' }}
                                </button>
                            @else
                                <div class="p-4 bg-red-50 text-red-600 rounded-xl font-bold text-center border border-red-100">
                                    Batas waktu pengumpulan sudah terlewat. Anda tidak dapat mengirim atau memperbarui jawaban lagi.
                                </div>
                            @endif
                        @else
                            <div class="p-4 bg-gray-100 text-gray-500 rounded-xl font-bold text-center border border-gray-200">
                                Tugas sudah dinilai dan tidak dapat diubah lagi.
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white p-12 rounded-3xl border border-gray-100 text-center text-gray-400 border-dashed">
                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-gray-300">
                    <i class="fas fa-glass-cheers"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-600 mb-1">Hore! Tidak Ada Tugas</h3>
                <p class="text-sm">Belum ada tugas yang diberikan oleh guru untuk kelasmu.</p>
            </div>
        @endforelse
    </div>
</div>

@push('scripts')
<script>
    function toggleForm(formId) {
        const form = document.getElementById(formId);
        if (form.classList.contains('hidden')) {
            form.classList.remove('hidden');
        } else {
            form.classList.add('hidden');
        }
    }
</script>
@endpush
@endsection