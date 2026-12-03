@extends('layouts.app')

@section('title', 'E-Book Builder: ' . $course->title)

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    
    <!-- Header E-Book -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center justify-between">
        <div class="flex items-center space-x-6">
            <div class="w-20 h-20 rounded-xl overflow-hidden bg-gray-100 shrink-0 shadow-inner">
                @if($course->cover_image)
                    <img src="{{ asset($course->cover_image) }}" alt="Cover" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center text-[#43A1D5] text-2xl">
                        <i class="fas fa-book"></i>
                    </div>
                @endif
            </div>
            <div>
                <a href="{{ route('ebooks.index') }}" class="text-xs font-bold text-gray-400 hover:text-primary transition uppercase tracking-wider flex items-center mb-1">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali ke Pustaka
                </a>
                <h2 class="text-2xl font-bold text-gray-800 leading-tight">{{ $course->title }}</h2>
                <p class="text-sm text-gray-500 mt-1"><i class="fas fa-chalkboard-teacher mr-1"></i> Pengampu: {{ $course->teacher->name }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('ebooks.show', $course->id) }}" class="px-4 py-2 rounded-lg text-sm font-bold bg-[#43A1D5] text-white shadow-sm hover:bg-blue-600 transition">
                <i class="fas fa-eye mr-1"></i> Mode Baca
            </a>
            <span class="px-4 py-2 rounded-lg text-sm font-bold bg-green-50 text-green-600 border border-green-100">
                <i class="fas fa-check-circle mr-1"></i> {{ strtoupper($course->status) }}
            </span>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 mr-3 text-2xl"></i>
        <div>
            <p class="text-red-700 font-bold text-sm">Gagal Menyimpan:</p>
            <ul class="text-red-600 text-sm list-disc list-inside mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- KOLOM KIRI: Form Tambah Bab Baru -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 border-t-4 border-t-[#43A1D5]">
                <h3 class="text-lg font-bold text-gray-800 mb-4"><i class="fas fa-folder-plus mr-2 text-[#43A1D5]"></i> Tambah Bab Baru</h3>
                
                <form action="{{ route('ebooks.chapters.store', $course->id) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Bab</label>
                        <input type="text" name="title" placeholder="Contoh: Bab 1 - Masa Kolonial" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-[#43A1D5] focus:ring-2 focus:ring-[#43A1D5]/20 outline-none transition">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Urutan Tampil (Angka)</label>
                        <input type="number" name="sort_order" value="{{ $course->chapters->count() + 1 }}" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-[#43A1D5] outline-none">
                    </div>
                    <div class="mb-5">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Singkat (Opsional)</label>
                        <textarea name="description" rows="2" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-[#43A1D5] outline-none"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-[#1C3B70] hover:bg-blue-900 text-white font-bold py-2.5 px-4 rounded-xl transition shadow-sm">
                        Simpan Bab
                    </button>
                </form>
            </div>
        </div>

        <!-- KOLOM KANAN: Struktur E-Book (Bab & Materi) -->
        <div class="lg:col-span-2">
            
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-sitemap text-[#43A1D5] mr-2"></i> Struktur Materi</h3>
                    <span class="text-sm font-semibold text-gray-500">{{ $course->chapters->count() }} Bab</span>
                </div>
                
                <div class="p-6 space-y-6">
                    @forelse($course->chapters as $chapter)
                    
                    <!-- Box Bab -->
                    <div class="border border-gray-200 rounded-xl overflow-hidden relative">
                        <!-- Header Bab -->
                        <div class="bg-gray-50 p-4 flex justify-between items-center border-b border-gray-200">
                            <div>
                                <h4 class="font-bold text-gray-800">{{ $chapter->title }}</h4>
                                @if($chapter->description)
                                    <p class="text-xs text-gray-500 mt-1">{{ $chapter->description }}</p>
                                @endif
                            </div>
                            <div class="flex items-center space-x-3">
                                <span class="text-xs font-bold bg-white border border-gray-200 text-gray-400 px-2 py-1 rounded">Urutan: {{ $chapter->sort_order }}</span>
                                <button onclick="toggleLessonForm({{ $chapter->id }})" class="text-sm bg-white border border-gray-200 hover:border-[#43A1D5] hover:text-[#43A1D5] text-gray-600 px-3 py-1.5 rounded-lg font-medium transition flex items-center shadow-sm">
                                    <i class="fas fa-plus mr-1"></i> Materi
                                </button>
                            </div>
                        </div>

                        <!-- Form Tambah Materi -->
                        <div id="lesson_form_{{ $chapter->id }}" class="hidden bg-[#E5F3FA]/30 p-5 border-b border-gray-200">
                            <form action="{{ route('ebooks.lessons.store', $chapter->id) }}" method="POST" enctype="multipart/form-data" class="bg-white p-4 rounded-xl border border-[#43A1D5]/30 shadow-sm relative">
                                @csrf
                                <button type="button" onclick="toggleLessonForm({{ $chapter->id }})" class="absolute top-3 right-3 text-gray-400 hover:text-red-500"><i class="fas fa-times"></i></button>
                                <h5 class="text-sm font-bold text-[#1C3B70] mb-3">Tambah Materi ke {{ $chapter->title }}</h5>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Materi / Tugas</label>
                                        <input type="text" name="title" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none">
                                    </div>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tipe Konten</label>
                                            <select name="type" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none bg-white">
                                                <option value="text">Artikel / Teks</option>
                                                <option value="video">Video (YouTube)</option>
                                                <option value="document">Upload E-Book / PDF</option>
                                                <!-- OPSI BARU UNTUK TUGAS -->
                                                <option value="interactive">Tugas / Lembar Kerja (LKS)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1">Urutan</label>
                                            <input type="number" name="sort_order" value="{{ $chapter->lessons->count() + 1 }}" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Isi Teks / Instruksi Tugas (Opsional)</label>
                                    <textarea name="content" rows="3" placeholder="Tulis materi artikel di sini. ATAU jika ini Tugas/LKS, tuliskan instruksi pengerjaan tugasnya di sini." class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none"></textarea>
                                </div>
                                
                                <!-- AREA UPLOAD FILE ATAU LINK VIDEO -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 bg-gray-50 p-3 rounded-lg border border-gray-100">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1"><i class="fas fa-file-upload text-[#43A1D5] mr-1"></i> Upload File (PDF/Soal Tugas)</label>
                                        <input type="file" name="document_file" class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-[#43A1D5] file:border file:border-gray-200 hover:file:bg-gray-50">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1"><i class="fab fa-youtube text-red-500 mr-1"></i> Atau Tempel URL (Video Khusus)</label>
                                        <input type="url" name="media_url" placeholder="https://youtube.com/watch?v=..." class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none bg-white">
                                    </div>
                                </div>
                                
                                <button type="submit" class="bg-[#43A1D5] hover:bg-blue-500 text-white text-sm font-bold py-2 px-6 rounded-lg transition shadow-md">Simpan Materi</button>
                            </form>
                        </div>

                        <!-- Daftar Materi di dalam Bab -->
                        <div class="p-2 space-y-1 bg-white">
                            @forelse($chapter->lessons as $lesson)
                                <div class="flex items-center justify-between p-3 rounded-lg hover:bg-gray-50 transition border border-transparent hover:border-gray-100">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400">
                                            @if($lesson->type == 'video') <i class="fab fa-youtube text-red-500"></i>
                                            @elseif($lesson->type == 'document') <i class="fas fa-file-pdf text-blue-500"></i>
                                            @elseif($lesson->type == 'interactive') <i class="fas fa-clipboard-list text-purple-500"></i>
                                            @else <i class="fas fa-file-alt text-gray-500"></i> @endif
                                        </div>
                                        <div>
                                            <h5 class="text-sm font-bold text-gray-700">{{ $lesson->title }}</h5>
                                            <!-- Label Tipe Konten yang Disesuaikan -->
                                            <span class="text-xs font-medium {{ $lesson->type == 'interactive' ? 'text-purple-500 bg-purple-50 px-2 py-0.5 rounded' : 'text-gray-400' }}">
                                                {{ $lesson->type == 'interactive' ? 'Tugas / LKS' : ucfirst($lesson->type) }}
                                            </span>
                                            @if($lesson->media_url)
                                                <span class="text-xs text-green-500 ml-2"><i class="fas fa-check-circle"></i> File/Link Terlampir</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center">
    <button onclick="alert('Fitur Edit Materi akan kita bangun di tahap berikutnya!')" class="text-gray-400 hover:text-[#43A1D5] p-2" title="Edit Materi"><i class="fas fa-edit"></i></button>
    <form action="{{ route('ebooks.lessons.destroy', $lesson->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus materi ini secara permanen?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-gray-400 hover:text-red-500 p-2" title="Hapus Materi"><i class="fas fa-trash-alt"></i></button>
    </form>
</div>
                                </div>
                            @empty
                                <div class="p-4 text-center text-sm text-gray-400 italic">
                                    Belum ada materi di bab ini.
                                </div>
                            @endforelse
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-10">
                        <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center text-gray-300 text-2xl mx-auto mb-3">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <p class="text-gray-500 font-medium">Buku ini masih kosong.</p>
                        <p class="text-sm text-gray-400 mt-1">Silakan tambahkan Bab pertama melalui form di sebelah kiri.</p>
                    </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleLessonForm(chapterId) {
        const form = document.getElementById('lesson_form_' + chapterId);
        if (form.classList.contains('hidden')) {
            form.classList.remove('hidden');
        } else {
            form.classList.add('hidden');
        }
    }
</script>
@endpush
@endsection