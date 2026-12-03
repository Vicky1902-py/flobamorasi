@extends('layouts.app')

@section('title', 'Membaca: ' . $course->title)

@section('content')
<div class="h-[calc(100vh-8rem)] flex flex-col md:flex-row bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    
    <!-- SIDEBAR KIRI -->
    <div class="w-full md:w-80 bg-gray-50 border-r border-gray-100 flex flex-col h-full z-10 shrink-0">
        
        <div class="p-5 border-b border-gray-200 bg-white flex flex-col justify-center">
            @if(auth()->user()->hasRole('Siswa'))
                <a href="{{ route('siswa.dashboard') }}" class="text-xs font-bold text-gray-400 hover:text-primary transition uppercase flex items-center mb-2">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dashboard
                </a>
            @else
                <a href="{{ route('ebooks.index') }}" class="text-xs font-bold text-gray-400 hover:text-primary transition uppercase flex items-center mb-2">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Pustaka
                </a>
            @endif
            <h3 class="font-bold text-gray-800 leading-tight">{{ $course->title }}</h3>
            <p class="text-xs text-[#43A1D5] font-semibold mt-1">{{ $course->subject->name ?? 'Mata Pelajaran' }}</p>
        </div>

        <div class="flex-1 overflow-y-auto p-4 space-y-4">
            @forelse($course->chapters as $chapter)
                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                    <div class="bg-gray-100/50 p-3 border-b border-gray-100">
                        <h4 class="text-sm font-bold text-gray-700 flex items-center"><i class="fas fa-bookmark text-[#43A1D5] mr-2"></i>{{ $chapter->title }}</h4>
                    </div>
                    
                    <div class="flex flex-col">
                        @forelse($chapter->lessons as $lesson)
                            <button 
                                data-id="{{ $lesson->id }}"
                                data-title="{{ $lesson->title }}" 
                                data-type="{{ $lesson->type }}" 
                                data-content="{{ $lesson->content }}" 
                                data-url="{{ $lesson->media_url }}"
                                onclick="renderContent(this.dataset.id, this.dataset.title, this.dataset.type, this.dataset.content, this.dataset.url)" 
                                class="text-left px-4 py-3 text-sm text-gray-600 hover:bg-[#E5F3FA] hover:text-[#43A1D5] focus:bg-[#E5F3FA] focus:text-[#43A1D5] transition border-b border-gray-50 last:border-0 flex items-start space-x-3 w-full outline-none group">
                                
                                <div class="mt-0.5">
                                    @if($lesson->type === 'video')
                                        <i class="fab fa-youtube text-red-400 w-4 text-center"></i>
                                    @elseif($lesson->type === 'document')
                                        <i class="fas fa-file-pdf text-blue-400 w-4 text-center"></i>
                                    @elseif($lesson->type === 'interactive')
                                        <i class="fas fa-clipboard-list text-purple-500 w-4 text-center group-focus:animate-bounce"></i>
                                    @else
                                        <i class="fas fa-file-alt text-gray-400 w-4 text-center"></i>
                                    @endif
                                </div>
                                <span class="font-medium leading-snug">{{ $lesson->title }}</span>
                            </button>
                        @empty
                            <div class="px-4 py-3 text-xs text-gray-400 italic">Materi belum tersedia.</div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="text-center p-6 text-gray-400">
                    <i class="fas fa-folder-open text-2xl mb-2"></i>
                    <p class="text-sm">Buku ini belum memiliki materi.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- AREA KANAN: KONTEN -->
    <div class="flex-1 bg-white flex flex-col h-full relative overflow-hidden" id="reader-container">
        
        <!-- STATE 1: WELCOME -->
        <div id="welcome-state" class="w-full h-full flex flex-col items-center justify-center p-8 text-center overflow-y-auto">
            <span class="px-3 py-1 bg-blue-50 text-[#43A1D5] text-xs font-bold rounded-full mb-4 inline-block tracking-widest">MODE BACA</span>
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">{{ $course->title }}</h1>
            <p class="text-gray-500 max-w-xl mb-10">{{ $course->description }}</p>
            
            <div class="text-gray-400 p-8 border-2 border-dashed border-gray-200 rounded-2xl max-w-md w-full bg-gray-50">
                <i class="fas fa-hand-pointer text-4xl mb-4 text-[#43A1D5]/50"></i>
                <h3 class="text-lg font-bold text-gray-600 mb-2">Pilih Materi di Daftar Isi</h3>
                <p class="text-sm">Klik salah satu materi di menu sebelah kiri untuk mulai membaca atau mengerjakan tugas.</p>
            </div>
        </div>

        <!-- STATE 2: KONTEN MATERI -->
        <div id="content-state" class="hidden w-full h-full flex-col">
            <div class="px-8 py-5 border-b border-gray-100 bg-white flex justify-between items-center z-10 shrink-0 shadow-sm">
                <h2 id="content-title" class="text-xl font-bold text-gray-800">Judul</h2>
                <span id="content-badge" class="px-3 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-full uppercase">Tipe</span>
            </div>
            
            <div class="flex-1 overflow-y-auto bg-gray-50/30">
                <div class="max-w-4xl mx-auto w-full p-6 md:p-8" id="content-body">
                    <!-- Javascript merender konten disini -->
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function renderContent(lessonId, title, type, contentText, mediaUrl) {
        document.getElementById('welcome-state').classList.add('hidden');
        const contentState = document.getElementById('content-state');
        contentState.classList.remove('hidden');
        contentState.classList.add('flex');

        document.getElementById('content-title').innerText = title;
        const badge = document.getElementById('content-badge');
        
        let displayType = type;
        if(type === 'interactive') displayType = 'Tugas / LKS';
        badge.innerText = displayType;
        
        if(type === 'video') { badge.className = 'px-3 py-1 bg-red-50 text-red-600 text-xs font-bold rounded-full uppercase'; }
        else if(type === 'document') { badge.className = 'px-3 py-1 bg-blue-50 text-blue-600 text-xs font-bold rounded-full uppercase'; }
        else if(type === 'interactive') { badge.className = 'px-3 py-1 bg-purple-50 text-purple-600 text-xs font-bold rounded-full uppercase'; }
        else { badge.className = 'px-3 py-1 bg-gray-100 text-gray-600 text-xs font-bold rounded-full uppercase'; }

        const body = document.getElementById('content-body');
        body.innerHTML = ''; 
        let htmlString = '';

        // 1. Tampilkan Teks / Instruksi (Jika Ada)
        if (contentText && contentText.trim() !== '') {
            const formattedText = contentText.replace(/\n/g, '<br>');
            let boxClass = type === 'interactive' ? 'border-purple-200 bg-purple-50/30 shadow-purple-900/5' : 'border-gray-100 bg-white shadow-sm';
            htmlString += `<div class="prose max-w-none text-gray-700 leading-relaxed mb-8 p-6 md:p-10 rounded-2xl border ${boxClass}">`;
            
            if(type === 'interactive') {
                htmlString += `<h4 class="text-purple-800 font-bold mb-4 flex items-center"><i class="fas fa-clipboard-list mr-2"></i> Instruksi Tugas:</h4>`;
            }
            
            htmlString += `${formattedText}</div>`;
        }

        // 2. Render Media Sesuai Tipe
        if (type === 'video' && mediaUrl && mediaUrl.trim() !== '') {
            let videoId = '';
            const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
            const match = mediaUrl.match(regExp);
            if (match && match[2].length === 11) {
                videoId = match[2];
                htmlString += `<div class="relative w-full overflow-hidden rounded-2xl shadow-md border border-gray-100 bg-black mb-8" style="padding-top: 56.25%;"><iframe class="absolute top-0 left-0 w-full h-full" src="https://www.youtube.com/embed/${videoId}?rel=0" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>`;
            }
        } 
        else if (type === 'document' && mediaUrl && mediaUrl.trim() !== '') {
            htmlString += `<div class="w-full rounded-2xl overflow-hidden shadow-md border border-gray-200 bg-white mb-4" style="height: 80vh;"><iframe src="${mediaUrl}" class="w-full h-full border-0" title="PDF Viewer"></iframe></div><div class="text-center mb-8"><a href="${mediaUrl}" target="_blank" download class="text-xs text-gray-400 hover:text-[#43A1D5] font-semibold"><i class="fas fa-download mr-1"></i> Jika dokumen tidak muncul, klik di sini untuk mengunduh</a></div>`;
        }
        else if (type === 'interactive') {
            // ==========================================
            // KHUSUS TUGAS / LKS: TAMPILKAN FORM PENGUMPULAN
            // ==========================================
            
            // Jika ada lampiran soal PDF, tampilkan tombol download
            if(mediaUrl && mediaUrl.trim() !== '') {
                htmlString += `<div class="mb-8 p-5 bg-blue-50 border border-blue-100 rounded-xl flex items-center justify-between">
                    <div>
                        <h5 class="font-bold text-blue-800 mb-1">Lampiran File Soal</h5>
                        <p class="text-xs text-blue-600">Unduh file lampiran ini untuk melihat soal tugas dengan jelas.</p>
                    </div>
                    <a href="${mediaUrl}" target="_blank" download class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-blue-700 transition">
                        <i class="fas fa-download mr-2"></i> Download Soal
                    </a>
                </div>`;
            }

            // PERBAIKAN 1: Form Action diubah menggunakan sintaks rute Laravel yang benar
            htmlString += `
            <div class="bg-white rounded-2xl shadow-md border border-gray-200 overflow-hidden">
                <div class="bg-purple-600 p-5 text-white">
                    <h3 class="font-bold text-lg"><i class="fas fa-paper-plane mr-2"></i> Lembar Pengumpulan Jawaban</h3>
                    <p class="text-purple-100 text-sm mt-1">Kerjakan tugas sesuai instruksi dan kumpulkan jawabanmu di bawah ini.</p>
                </div>
                
                <form action="/siswa/assignments/${lessonId}/submit" method="POST" enctype="multipart/form-data" class="p-6 md:p-8">
                    <!-- Gunakan CSRF Token murni HTML -->
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    
                    <div class="mb-6">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Jawaban Teks (Esai)</label>
                        <textarea name="answer_text" rows="5" placeholder="Ketik jawabanmu di sini jika guru memintamu menjawab langsung..." class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 outline-none transition"></textarea>
                    </div>

                    <div class="mb-8">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Atau Upload File Jawaban (Foto / PDF / Word)</label>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:bg-gray-50 transition cursor-pointer">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                            <input type="file" name="answer_file" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100 mx-auto">
                            <p class="text-xs text-gray-400 mt-2">Maksimal ukuran file: 10MB.</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end border-t border-gray-100 pt-6">
                        <!-- PERBAIKAN 2: Atribut onclick="alert(...)" dihapus agar form bisa disubmit -->
                        <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-purple-500/30 transition transform hover:-translate-y-0.5 flex items-center">
                            Kirim Jawaban Sekarang <i class="fas fa-paper-plane ml-2"></i>
                        </button>
                    </div>
                </form>
            </div>`;
        }

        body.innerHTML = htmlString;
        
        // ==========================================
        // SENSOR LEARNING TRAIL (REKAM JEJAK)
        // ==========================================
        if (lessonId) {
            fetch(`/siswa/lessons/${lessonId}/complete`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            }).catch(error => console.log('Sistem gagal merekam jejak:', error));
        }
    }
</script>
@endpush
@endsection