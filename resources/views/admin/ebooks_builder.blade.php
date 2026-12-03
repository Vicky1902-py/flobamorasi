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
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-bold bg-white border border-gray-200 text-gray-400 px-2 py-1 rounded">Urutan: {{ $chapter->sort_order }}</span>
                                <button type="button"
                                    data-id="{{ $chapter->id }}"
                                    data-title="{{ $chapter->title }}"
                                    data-description="{{ $chapter->description }}"
                                    data-order="{{ $chapter->sort_order }}"
                                    onclick="openEditChapterModal(this)"
                                    class="text-xs bg-white border border-gray-200 hover:border-amber-400 hover:text-amber-600 text-gray-600 px-2.5 py-1.5 rounded-lg font-medium transition" title="Edit Bab">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('ebooks.chapters.destroy', $chapter->id) }}" method="POST" onsubmit="return confirm('Hapus Bab ini beserta semua materinya?');" class="m-0">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs bg-white border border-gray-200 hover:border-red-400 hover:text-red-500 text-gray-500 px-2.5 py-1.5 rounded-lg font-medium transition" title="Hapus Bab">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                <button onclick="toggleLessonForm({{ $chapter->id }})" class="text-sm bg-white border border-gray-200 hover:border-[#43A1D5] hover:text-[#43A1D5] text-gray-600 px-3 py-1.5 rounded-lg font-medium transition flex items-center shadow-sm">
                                    <i class="fas fa-plus mr-1"></i> Materi
                                </button>
                            </div>
                        </div>

                        <!-- Form Tambah Materi -->
                        <div id="lesson_form_{{ $chapter->id }}" class="hidden bg-[#E5F3FA]/30 p-5 border-b border-gray-200">
                            <form action="{{ route('ebooks.lessons.store', $chapter->id) }}" method="POST" enctype="multipart/form-data" onsubmit="handleLessonFormSubmit(event, {{ $chapter->id }})" class="bg-white p-4 rounded-xl border border-[#43A1D5]/30 shadow-sm relative">
                                @csrf
                                <input type="hidden" name="uploaded_document_url" value="">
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
                                        <label class="block text-xs font-semibold text-gray-700 mb-1"><i class="fas fa-file-upload text-[#43A1D5] mr-1"></i> Upload File (PDF &gt; 25 MB didukung s/d 250 MB)</label>
                                        <input type="file" name="document_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip" class="w-full text-xs text-gray-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-[#43A1D5] file:border file:border-gray-200 hover:file:bg-gray-50">
                                        <p class="text-[11px] text-gray-400 mt-1">File di atas 1.5 MB otomatis diunggah bertahap (Chunked Upload) agar tidak gagal di server.</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1"><i class="fab fa-youtube text-red-500 mr-1"></i> Atau Tempel URL (Video/Dokumen)</label>
                                        <input type="url" name="media_url" placeholder="https://youtube.com/watch?v=..." class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none bg-white">
                                    </div>
                                </div>

                                <!-- Progress Bar Chunked Upload -->
                                <div id="upload-progress-box-{{ $chapter->id }}" class="hidden mb-4 p-3 rounded-lg bg-blue-50 border border-blue-200">
                                    <div class="flex justify-between items-center text-xs font-semibold text-[#1C3B70] mb-1.5">
                                        <span id="upload-status-text-{{ $chapter->id }}">Menyiapkan unggahan...</span>
                                        <span id="upload-percent-text-{{ $chapter->id }}">0%</span>
                                    </div>
                                    <div class="w-full bg-blue-100 rounded-full h-2 overflow-hidden">
                                        <div id="upload-progress-bar-{{ $chapter->id }}" class="bg-[#43A1D5] h-2 rounded-full transition-all duration-200" style="width: 0%"></div>
                                    </div>
                                </div>
                                
                                <button type="submit" id="submit-btn-{{ $chapter->id }}" class="bg-[#43A1D5] hover:bg-blue-500 text-white text-sm font-bold py-2 px-6 rounded-lg transition shadow-md">Simpan Materi</button>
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
                                    <div class="flex items-center space-x-1">
                                        @if($lesson->type == 'interactive')
                                            <button type="button" onclick="document.getElementById('lks-subs-{{ $lesson->id }}').classList.toggle('hidden')" class="text-xs font-bold px-2.5 py-1 rounded-lg bg-purple-50 text-purple-700 hover:bg-purple-100 transition mr-1" title="Lihat Jawaban Siswa">
                                                <i class="fas fa-inbox mr-1"></i> Jawaban ({{ $lesson->submissions->count() }})
                                            </button>
                                        @endif
                                        <button type="button"
                                            data-id="{{ $lesson->id }}"
                                            data-title="{{ $lesson->title }}"
                                            data-type="{{ $lesson->type }}"
                                            data-content="{{ $lesson->content }}"
                                            data-url="{{ $lesson->media_url }}"
                                            data-order="{{ $lesson->sort_order }}"
                                            onclick="openEditLessonModal(this)"
                                            class="text-gray-400 hover:text-[#43A1D5] p-2" title="Edit Materi"><i class="fas fa-edit"></i></button>
                                        <form action="{{ route('ebooks.lessons.destroy', $lesson->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus materi ini secara permanen?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-gray-400 hover:text-red-500 p-2" title="Hapus Materi"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </div>
                                </div>
                                @if($lesson->type == 'interactive')
                                <div id="lks-subs-{{ $lesson->id }}" class="hidden mx-3 mb-3 p-3.5 rounded-xl bg-purple-50/40 border border-purple-100 space-y-2.5">
                                    <h6 class="text-xs font-bold text-purple-900">Pengumpulan LKS: {{ $lesson->title }}</h6>
                                    @forelse($lesson->submissions as $lksSub)
                                    <div class="bg-white p-3 rounded-lg border border-purple-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                        <div class="text-xs space-y-1">
                                            <p class="font-bold text-gray-800">{{ $lksSub->user->name ?? 'Siswa' }} <span class="text-gray-400 font-normal">• {{ $lksSub->created_at->format('d M Y H:i') }}</span></p>
                                            @if($lksSub->answer_text)<p class="text-gray-600">{{ $lksSub->answer_text }}</p>@endif
                                            @if($lksSub->answer_file_url)<a href="{{ asset($lksSub->answer_file_url) }}" target="_blank" class="text-blue-600 font-bold underline inline-block"><i class="fas fa-paperclip mr-1"></i>Lihat File</a>@endif
                                        </div>
                                        <form action="{{ route('ebooks.lessons.grade', $lksSub->id) }}" method="POST" class="flex items-center space-x-2 shrink-0">
                                            @csrf
                                            <input type="number" name="score" min="0" max="100" value="{{ $lksSub->score }}" placeholder="Nilai" required class="w-16 px-2 py-1.5 rounded border border-gray-200 text-xs font-bold text-center">
                                            <input type="text" name="teacher_feedback" value="{{ $lksSub->teacher_feedback }}" placeholder="Feedback" class="w-36 px-2 py-1.5 rounded border border-gray-200 text-xs">
                                            <button type="submit" class="px-3 py-1.5 rounded bg-purple-600 text-white text-xs font-bold">Simpan</button>
                                        </form>
                                    </div>
                                    @empty
                                    <p class="text-xs text-gray-400 italic">Belum ada siswa yang mengumpulkan tugas ini.</p>
                                    @endforelse
                                </div>
                                @endif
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

<!-- Modal Edit Bab -->
<div id="edit-chapter-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-base font-bold text-gray-800">Edit Bab</h3>
            <button type="button" onclick="closeEditChapterModal()" class="text-gray-400 hover:text-red-500"><i class="fas fa-times"></i></button>
        </div>
        <form id="edit-chapter-form" action="" method="POST" class="p-6 space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Judul Bab</label>
                <input type="text" name="title" id="edit-chapter-title" required class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Urutan Tampil</label>
                <input type="number" name="sort_order" id="edit-chapter-order" required class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Singkat</label>
                <textarea name="description" id="edit-chapter-desc" rows="2" class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none"></textarea>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeEditChapterModal()" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-600 text-sm font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#1C3B70] text-white text-sm font-bold">Simpan Bab</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Materi -->
<div id="edit-lesson-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-base font-bold text-gray-800">Edit Materi / Tugas</h3>
            <button type="button" onclick="closeEditLessonModal()" class="text-gray-400 hover:text-red-500"><i class="fas fa-times"></i></button>
        </div>
        <form id="edit-lesson-form" action="" method="POST" enctype="multipart/form-data" onsubmit="handleLessonFormSubmit(event, 'edit')" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            @csrf @method('PUT')
            <input type="hidden" name="uploaded_document_url" value="">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Judul Materi / Tugas</label>
                <input type="text" name="title" id="edit-lesson-title" required class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tipe Konten</label>
                    <select name="type" id="edit-lesson-type" required class="w-full px-3 py-2 rounded-lg border border-gray-200 bg-white text-sm outline-none">
                        <option value="text">Artikel / Teks</option>
                        <option value="video">Video (YouTube)</option>
                        <option value="document">Upload E-Book / PDF</option>
                        <option value="interactive">Tugas / Lembar Kerja (LKS)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Urutan</label>
                    <input type="number" name="sort_order" id="edit-lesson-order" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Isi Teks / Instruksi</label>
                <textarea name="content" id="edit-lesson-content" rows="3" class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Ganti File PDF / Dokumen (Opsional, s/d 250 MB)</label>
                <input type="file" name="document_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip" class="w-full text-xs text-gray-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">URL Media / Video</label>
                <input type="url" name="media_url" id="edit-lesson-url" class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none">
            </div>
            <div id="upload-progress-box-edit" class="hidden p-3 rounded-lg bg-blue-50 border border-blue-200">
                <div class="flex justify-between text-xs font-semibold text-[#1C3B70] mb-1">
                    <span id="upload-status-text-edit">Mengunggah...</span>
                    <span id="upload-percent-text-edit">0%</span>
                </div>
                <div class="w-full bg-blue-100 rounded-full h-2 overflow-hidden">
                    <div id="upload-progress-bar-edit" class="bg-[#43A1D5] h-2 rounded-full" style="width: 0%"></div>
                </div>
            </div>
            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeEditLessonModal()" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-600 text-sm font-bold">Batal</button>
                <button type="submit" id="submit-btn-edit" class="px-5 py-2 rounded-lg bg-[#43A1D5] text-white text-sm font-bold">Simpan Perubahan</button>
            </div>
        </form>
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

    function openEditChapterModal(btn) {
        document.getElementById('edit-chapter-form').action = `/chapters/${btn.dataset.id}`;
        document.getElementById('edit-chapter-title').value = btn.dataset.title || '';
        document.getElementById('edit-chapter-desc').value = btn.dataset.description || '';
        document.getElementById('edit-chapter-order').value = btn.dataset.order || '1';
        document.getElementById('edit-chapter-modal').classList.remove('hidden');
    }
    function closeEditChapterModal() {
        document.getElementById('edit-chapter-modal').classList.add('hidden');
    }

    function openEditLessonModal(btn) {
        document.getElementById('edit-lesson-form').action = `/lessons/${btn.dataset.id}`;
        document.getElementById('edit-lesson-title').value = btn.dataset.title || '';
        document.getElementById('edit-lesson-type').value = btn.dataset.type || 'text';
        document.getElementById('edit-lesson-content').value = btn.dataset.content || '';
        document.getElementById('edit-lesson-url').value = btn.dataset.url || '';
        document.getElementById('edit-lesson-order').value = btn.dataset.order || '1';
        document.getElementById('edit-lesson-modal').classList.remove('hidden');
    }
    function closeEditLessonModal() {
        document.getElementById('edit-lesson-modal').classList.add('hidden');
    }

    async function handleLessonFormSubmit(event, chapterId) {
        const form = event.target;
        const fileInput = form.querySelector('input[name="document_file"]');
        const uploadedUrlInput = form.querySelector('input[name="uploaded_document_url"]');
        const file = fileInput && fileInput.files ? fileInput.files[0] : null;

        // File kecil <= 1.5 MB atau tidak ada file: submit normal
        const chunkThreshold = 1.5 * 1024 * 1024;
        if (!file || file.size <= chunkThreshold || (uploadedUrlInput && uploadedUrlInput.value)) {
            return true;
        }

        event.preventDefault();

        const progressBox = document.getElementById('upload-progress-box-' + chapterId);
        const statusText = document.getElementById('upload-status-text-' + chapterId);
        const percentText = document.getElementById('upload-percent-text-' + chapterId);
        const progressBar = document.getElementById('upload-progress-bar-' + chapterId);
        const submitBtn = document.getElementById('submit-btn-' + chapterId);

        progressBox.classList.remove('hidden', 'bg-red-50', 'border-red-200');
        progressBox.classList.add('bg-blue-50', 'border-blue-200');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengunggah File...';

        const chunkSize = 1536 * 1024; // 1.5 MB per chunk
        const totalChunks = Math.ceil(file.size / chunkSize);
        const uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);
        const totalMb = (file.size / (1024 * 1024)).toFixed(1);

        try {
            let finalUrl = null;

            for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
                const start = chunkIndex * chunkSize;
                const end = Math.min(file.size, start + chunkSize);
                const chunkBlob = file.slice(start, end);

                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('upload_id', uploadId);
                formData.append('chunk_index', chunkIndex);
                formData.append('total_chunks', totalChunks);
                formData.append('original_name', file.name);
                formData.append('target', 'lesson');
                formData.append('chunk', chunkBlob, file.name + '.part');

                const uploadedMb = (end / (1024 * 1024)).toFixed(1);
                const pct = Math.round(((chunkIndex + 1) / totalChunks) * 100);
                statusText.textContent = `Mengunggah ${file.name} (${uploadedMb} / ${totalMb} MB)...`;
                percentText.textContent = pct + '%';
                progressBar.style.width = pct + '%';

                const resp = await fetch('{{ route("ebooks.upload-chunk") }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: formData
                });

                const result = await resp.json();
                if (!resp.ok || !result.success) {
                    throw new Error(result.message || 'Gagal mengunggah bagian file.');
                }
                if (result.completed && result.url) {
                    finalUrl = result.url;
                }
            }

            if (!finalUrl) {
                throw new Error('Server tidak mengembalikan URL file hasil unggahan.');
            }

            uploadedUrlInput.value = finalUrl;
            // Matikan input file agar form submit kedua tidak mengunggah ulang file besar
            fileInput.disabled = true;
            statusText.textContent = 'Unggahan selesai! Menyimpan materi...';
            form.submit();
        } catch (err) {
            progressBox.classList.remove('bg-blue-50', 'border-blue-200');
            progressBox.classList.add('bg-red-50', 'border-red-200');
            statusText.textContent = 'Gagal: ' + (err.message || 'Terjadi kesalahan jaringan.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Simpan Materi';
            fileInput.disabled = false;
        }

        return false;
    }
</script>
@endpush
@endsection