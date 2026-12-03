@extends('layouts.app')

@section('title', 'Builder: ' . $course->title)

@section('content')
<div class="p-4 space-y-4">
    <!-- Header E-Book -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 space-y-3">
        <div class="flex items-center justify-between">
            <a href="{{ route('ebooks.index') }}" class="text-xs font-bold text-gray-500 flex items-center">
                <i class="fas fa-arrow-left mr-1.5"></i> Kembali
            </a>
            <a href="{{ route('ebooks.show', $course->id) }}" class="px-3 py-1.5 rounded-lg bg-[#43A1D5] text-white text-xs font-bold">
                <i class="fas fa-eye mr-1"></i> Mode Baca
            </a>
        </div>
        <div>
            <h2 class="text-base font-extrabold text-gray-800">{{ $course->title }}</h2>
            <p class="text-[11px] text-gray-500 mt-0.5">Pengampu: {{ $course->teacher->name ?? '-' }}</p>
        </div>
        <button type="button" onclick="document.getElementById('mobile-add-chapter').classList.toggle('hidden')" class="w-full py-2.5 rounded-xl bg-[#1C3B70] text-white text-xs font-bold">
            <i class="fas fa-folder-plus mr-1.5"></i> Tambah Bab Baru
        </button>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="bg-red-50 border border-red-200 p-3 rounded-2xl text-xs text-red-700 font-semibold">{{ $errors->first() }}</div>
    @endif

    <!-- Form Tambah Bab -->
    <div id="mobile-add-chapter" class="hidden bg-white rounded-2xl border border-gray-100 shadow-xs p-4">
        <form action="{{ route('ebooks.chapters.store', $course->id) }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="title" placeholder="Judul Bab (mis. Bab 1)" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <input type="number" name="sort_order" value="{{ $course->chapters->count() + 1 }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <textarea name="description" rows="2" placeholder="Deskripsi singkat (opsional)" class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs outline-none"></textarea>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#43A1D5] text-white text-xs font-bold">Simpan Bab</button>
        </form>
    </div>

    <!-- Daftar Bab & Materi -->
    <div class="space-y-3.5">
        @forelse($course->chapters as $chapter)
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden">
            <div class="bg-gray-50 px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                <div class="min-w-0">
                    <h4 class="text-sm font-extrabold text-gray-800 truncate">{{ $chapter->title }}</h4>
                    <p class="text-[10px] text-gray-500">Urutan {{ $chapter->sort_order }}</p>
                </div>
                <button type="button" onclick="toggleLessonForm({{ $chapter->id }})" class="px-3 py-1.5 rounded-lg bg-[#E5F3FA] text-[#1C3B70] text-xs font-bold shrink-0">
                    <i class="fas fa-plus mr-1"></i> Materi
                </button>
            </div>

            <!-- Form Tambah Materi (dengan Chunked Upload >25 MB) -->
            <div id="lesson_form_{{ $chapter->id }}" class="hidden bg-blue-50/40 p-3.5 border-b border-gray-100">
                <form action="{{ route('ebooks.lessons.store', $chapter->id) }}" method="POST" enctype="multipart/form-data" onsubmit="handleLessonFormSubmit(event, {{ $chapter->id }})" class="bg-white p-3.5 rounded-xl border border-blue-100 space-y-3">
                    @csrf
                    <input type="hidden" name="uploaded_document_url" value="">
                    <input type="text" name="title" placeholder="Judul Materi / Tugas" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-xs outline-none">
                    <div class="grid grid-cols-2 gap-2">
                        <select name="type" required class="w-full px-2.5 py-2 rounded-lg border border-gray-200 text-xs bg-white outline-none">
                            <option value="text">Artikel / Teks</option>
                            <option value="video">Video YouTube</option>
                            <option value="document">E-Book / PDF</option>
                            <option value="interactive">Tugas / LKS</option>
                        </select>
                        <input type="number" name="sort_order" value="{{ $chapter->lessons->count() + 1 }}" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-xs outline-none">
                    </div>
                    <textarea name="content" rows="2" placeholder="Isi teks / instruksi..." class="w-full px-3 py-2 rounded-lg border border-gray-200 text-xs outline-none"></textarea>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Upload PDF / Dokumen (s/d 250 MB)</label>
                        <input type="file" name="document_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip" class="w-full text-[11px] text-gray-500">
                    </div>
                    <input type="url" name="media_url" placeholder="Atau URL YouTube / Link" class="w-full px-3 py-2 rounded-lg border border-gray-200 text-xs outline-none">

                    <div id="upload-progress-box-{{ $chapter->id }}" class="hidden p-2.5 rounded-lg bg-blue-50 border border-blue-200">
                        <div class="flex justify-between text-[11px] font-bold text-[#1C3B70] mb-1">
                            <span id="upload-status-text-{{ $chapter->id }}">Mengunggah...</span>
                            <span id="upload-percent-text-{{ $chapter->id }}">0%</span>
                        </div>
                        <div class="w-full bg-blue-100 rounded-full h-1.5 overflow-hidden">
                            <div id="upload-progress-bar-{{ $chapter->id }}" class="bg-[#43A1D5] h-1.5 rounded-full" style="width: 0%"></div>
                        </div>
                    </div>

                    <button type="submit" id="submit-btn-{{ $chapter->id }}" class="w-full py-2.5 rounded-xl bg-[#43A1D5] text-white text-xs font-bold">Simpan Materi</button>
                </form>
            </div>

            <div class="divide-y divide-gray-50">
                @forelse($chapter->lessons as $lesson)
                    <div class="px-4 py-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h5 class="text-xs font-bold text-gray-800 truncate">{{ $lesson->title }}</h5>
                            <span class="text-[10px] text-gray-500">{{ $lesson->type === 'interactive' ? 'Tugas / LKS' : ucfirst($lesson->type) }}</span>
                        </div>
                        <form action="{{ route('ebooks.lessons.destroy', $lesson->id) }}" method="POST" onsubmit="return confirm('Hapus materi ini?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg bg-red-50 text-red-500 text-xs"><i class="fas fa-trash-alt"></i></button>
                        </form>
                    </div>
                @empty
                    <div class="p-4 text-center text-xs text-gray-400 italic">Belum ada materi.</div>
                @endforelse
            </div>
        </div>
        @empty
        <div class="bg-white rounded-2xl p-8 text-center text-xs text-gray-400 border border-dashed border-gray-200">Buku masih kosong. Tambahkan Bab baru.</div>
        @endforelse
    </div>
</div>

@push('scripts')
<script>
    function toggleLessonForm(chapterId) {
        document.getElementById('lesson_form_' + chapterId).classList.toggle('hidden');
    }

    async function handleLessonFormSubmit(event, chapterId) {
        const form = event.target;
        const fileInput = form.querySelector('input[name="document_file"]');
        const uploadedUrlInput = form.querySelector('input[name="uploaded_document_url"]');
        const file = fileInput && fileInput.files ? fileInput.files[0] : null;
        if (!file || file.size <= 1.5 * 1024 * 1024 || (uploadedUrlInput && uploadedUrlInput.value)) return true;

        event.preventDefault();
        const progressBox = document.getElementById('upload-progress-box-' + chapterId);
        const statusText = document.getElementById('upload-status-text-' + chapterId);
        const percentText = document.getElementById('upload-percent-text-' + chapterId);
        const progressBar = document.getElementById('upload-progress-bar-' + chapterId);
        const submitBtn = document.getElementById('submit-btn-' + chapterId);

        progressBox.classList.remove('hidden');
        submitBtn.disabled = true;

        const chunkSize = 1536 * 1024;
        const totalChunks = Math.ceil(file.size / chunkSize);
        const uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);
        const totalMb = (file.size / 1048576).toFixed(1);

        try {
            let finalUrl = null;
            for (let i = 0; i < totalChunks; i++) {
                const start = i * chunkSize;
                const end = Math.min(file.size, start + chunkSize);
                const fd = new FormData();
                fd.append('_token', '{{ csrf_token() }}');
                fd.append('upload_id', uploadId);
                fd.append('chunk_index', i);
                fd.append('total_chunks', totalChunks);
                fd.append('original_name', file.name);
                fd.append('target', 'lesson');
                fd.append('chunk', file.slice(start, end), file.name + '.part');

                const pct = Math.round(((i + 1) / totalChunks) * 100);
                statusText.textContent = `Mengunggah ${(end / 1048576).toFixed(1)} / ${totalMb} MB...`;
                percentText.textContent = pct + '%';
                progressBar.style.width = pct + '%';

                const resp = await fetch('{{ route("ebooks.upload-chunk") }}', { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                const res = await resp.json();
                if (!resp.ok || !res.success) throw new Error(res.message || 'Upload gagal');
                if (res.completed && res.url) finalUrl = res.url;
            }
            uploadedUrlInput.value = finalUrl;
            fileInput.disabled = true;
            form.submit();
        } catch (err) {
            statusText.textContent = 'Gagal: ' + (err.message || 'Error');
            submitBtn.disabled = false;
            fileInput.disabled = false;
        }
        return false;
    }
</script>
@endpush
@endsection
