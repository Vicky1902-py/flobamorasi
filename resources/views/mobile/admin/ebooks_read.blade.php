@extends('layouts.app')

@section('title', 'Membaca: ' . $course->title)
@section('hide_mobile_header', '1')
@section('hide_bottom_nav', '1')

@push('styles')
<style>
    .reader-fullscreen {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 80 !important;
    }
    .pdf-page-slot {
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 0 auto 0.85rem auto;
        background: #ffffff;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.28);
        border-radius: 6px;
        overflow: hidden;
    }
    .pdf-page-slot canvas { display: block; }
    .pdf-page-placeholder { color: #64748b; font-size: 0.8rem; font-weight: 600; }
</style>
@endpush

@section('content')
<div id="reader-shell" class="h-screen flex flex-col bg-white overflow-hidden">

    <!-- Header Ringkas Reader Mobile -->
    <div class="bg-white border-b border-gray-200 px-3 py-2.5 flex items-center justify-between gap-2 shrink-0 z-20 shadow-2xs">
        <div class="flex items-center space-x-2 min-w-0">
            <a href="{{ auth()->user()->hasRole('Siswa') ? route('siswa.dashboard') : route('ebooks.index') }}" class="w-9 h-9 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center shrink-0">
                <i class="fas fa-arrow-left text-sm"></i>
            </a>
            <div class="min-w-0">
                <h2 id="content-title" class="text-xs font-extrabold text-gray-800 truncate">{{ $course->title }}</h2>
                <p id="content-subtitle" class="text-[10px] font-semibold text-[#43A1D5] truncate">{{ $course->subject->name ?? 'Pilih Materi' }}</p>
            </div>
        </div>

        <div class="flex items-center space-x-1.5 shrink-0">
            <button type="button" onclick="openMobileTocSheet()" class="px-3 py-1.5 rounded-full bg-[#E5F3FA] text-[#1C3B70] text-xs font-bold flex items-center">
                <i class="fas fa-list-ul mr-1.5"></i> Daftar Isi
            </button>
            <button type="button" onclick="toggleReaderFullscreen()" class="w-9 h-9 rounded-full bg-[#1C3B70] text-white flex items-center justify-center text-xs" title="Layar Penuh">
                <i class="fas fa-expand" id="fullscreen-icon"></i>
            </button>
        </div>
    </div>

    <!-- State 1: Welcome Screen Mobile -->
    <div id="welcome-state" class="flex-1 overflow-y-auto p-4 bg-[#F4F7FA] space-y-4">
        @if(session('success'))
        <div class="p-3 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-xs font-semibold">{{ session('success') }}</div>
        @endif
        @if($errors->any())
        <div class="p-3 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">{{ $errors->first() }}</div>
        @endif
        <div class="bg-gradient-to-br from-[#1C3B70] to-[#43A1D5] rounded-2xl p-5 text-white shadow-md">
            <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-bold uppercase tracking-wider">Mode Baca E-Book</span>
            <h1 class="text-xl font-extrabold mt-2 leading-snug">{{ $course->title }}</h1>
            <p class="text-xs text-blue-100 mt-1">{{ $course->description ?? 'Pilih materi di bawah ini untuk mulai belajar.' }}</p>
        </div>

        @php
            $coverIsDocument = $course->cover_image && !preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $course->cover_image);
        @endphp
        @if($coverIsDocument)
            <button type="button"
                    data-id=""
                    data-title="Dokumen Utama: {{ $course->title }}"
                    data-type="document"
                    data-content=""
                    data-url="{{ asset($course->cover_image) }}"
                    data-pdf-url="{{ route('ebooks.cover.pdf', $course->id) }}"
                    onclick="selectLessonButton(this)"
                    class="w-full p-4 rounded-2xl bg-blue-50 border border-blue-200 flex items-center justify-between text-left">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center"><i class="fas fa-file-pdf"></i></div>
                    <div>
                        <p class="text-xs font-extrabold text-[#1C3B70]">Dokumen Utama Buku (PDF)</p>
                        <p class="text-[11px] text-blue-600">Ketuk untuk membuka file utama</p>
                    </div>
                </div>
                <i class="fas fa-chevron-right text-blue-400 text-xs"></i>
            </button>
        @endif

        <!-- Langsung Tampilkan Daftar Materi agar 1x Tap di HP -->
        <div class="space-y-3">
            @forelse($course->chapters as $chapter)
                <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden">
                    <div class="bg-gray-50 px-4 py-3 border-b border-gray-100">
                        <h3 class="text-xs font-extrabold text-gray-700"><i class="fas fa-bookmark text-[#43A1D5] mr-1.5"></i> {{ $chapter->title }}</h3>
                    </div>
                    <div class="divide-y divide-gray-50">
                        @forelse($chapter->lessons as $lesson)
                            <button type="button"
                                    data-id="{{ $lesson->id }}"
                                    data-title="{{ $lesson->title }}"
                                    data-type="{{ $lesson->type }}"
                                    data-content="{{ $lesson->content }}"
                                    data-url="{{ $lesson->media_url }}"
                                    data-pdf-url="{{ route('ebooks.lessons.pdf', $lesson->id) }}"
                                    data-submission='@json(($myLessonSubmissions[$lesson->id] ?? null))'
                                    onclick="selectLessonButton(this)"
                                    class="w-full px-4 py-3.5 flex items-center justify-between text-left active:bg-blue-50 transition">
                                <div class="flex items-center space-x-3 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-gray-100 flex items-center justify-center shrink-0">
                                        @if($lesson->type === 'video') <i class="fab fa-youtube text-red-500"></i>
                                        @elseif($lesson->type === 'document') <i class="fas fa-file-pdf text-blue-500"></i>
                                        @elseif($lesson->type === 'interactive') <i class="fas fa-clipboard-list text-purple-500"></i>
                                        @else <i class="fas fa-file-alt text-gray-500"></i> @endif
                                    </div>
                                    <span class="text-xs font-bold text-gray-800 truncate">{{ $lesson->title }}</span>
                                </div>
                                <i class="fas fa-chevron-right text-gray-300 text-xs ml-2"></i>
                            </button>
                        @empty
                            <div class="px-4 py-3 text-xs text-gray-400 italic">Materi belum tersedia.</div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl p-8 text-center text-xs text-gray-400">Buku ini belum memiliki materi.</div>
            @endforelse
        </div>
    </div>

    <!-- State 2: Area Baca Konten -->
    <div id="content-state" class="hidden flex-1 flex-col min-h-0">
        <div id="content-scroll-wrapper" class="flex-1 overflow-y-auto bg-[#F4F7FA] min-h-0 flex flex-col">
            <div id="content-body" class="w-full flex-1 flex flex-col p-4"></div>
        </div>
    </div>
</div>

<!-- Bottom Sheet Daftar Isi -->
<div id="mobile-toc-sheet" class="hidden fixed inset-0 z-[90] bg-slate-900/60 backdrop-blur-xs flex items-end justify-center">
    <div class="bg-white w-full max-w-lg rounded-t-3xl shadow-2xl max-h-[80vh] flex flex-col overflow-hidden">
        <div class="w-12 h-1.5 bg-gray-200 rounded-full mx-auto mt-3 mb-1"></div>
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-gray-800">Daftar Isi Materi</h3>
            <button type="button" onclick="closeMobileTocSheet()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-4 overflow-y-auto space-y-3">
            @foreach($course->chapters as $chapter)
                <div class="border border-gray-100 rounded-2xl overflow-hidden">
                    <div class="bg-gray-50 px-3.5 py-2.5 text-xs font-extrabold text-gray-700">{{ $chapter->title }}</div>
                    <div class="divide-y divide-gray-50">
                        @foreach($chapter->lessons as $lesson)
                            <button type="button"
                                    data-id="{{ $lesson->id }}"
                                    data-title="{{ $lesson->title }}"
                                    data-type="{{ $lesson->type }}"
                                    data-content="{{ $lesson->content }}"
                                    data-url="{{ $lesson->media_url }}"
                                    data-pdf-url="{{ route('ebooks.lessons.pdf', $lesson->id) }}"
                                    data-submission='@json(($myLessonSubmissions[$lesson->id] ?? null))'
                                    onclick="selectLessonButton(this); closeMobileTocSheet();"
                                    class="lesson-nav-btn w-full px-3.5 py-3 text-left text-xs font-semibold text-gray-700 flex items-center space-x-2.5 active:bg-blue-50">
                                @if($lesson->type === 'video') <i class="fab fa-youtube text-red-500 w-4 text-center"></i>
                                @elseif($lesson->type === 'document') <i class="fas fa-file-pdf text-blue-500 w-4 text-center"></i>
                                @elseif($lesson->type === 'interactive') <i class="fas fa-clipboard-list text-purple-500 w-4 text-center"></i>
                                @else <i class="fas fa-file-alt text-gray-400 w-4 text-center"></i> @endif
                                <span class="truncate">{{ $lesson->title }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
    if (typeof pdfjsLib !== 'undefined') {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    let currentPdfDoc = null;
    let currentPdfTask = null;
    let currentPdfStreamUrl = null;
    let pdfState = {
        page: 1,
        numPages: 0,
        scaleMode: 'fit-width',
        customScale: 1.25,
        viewMode: 'continuous',
        observer: null,
        renderingPages: new Set(),
        renderedScales: new Map(),
    };
    let isFullscreenOverlay = false;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function openMobileTocSheet() { document.getElementById('mobile-toc-sheet').classList.remove('hidden'); }
    function closeMobileTocSheet() { document.getElementById('mobile-toc-sheet').classList.add('hidden'); }
    document.getElementById('mobile-toc-sheet')?.addEventListener('click', function (e) {
        if (e.target === this) closeMobileTocSheet();
    });

    function toggleReaderFullscreen() {
        const shell = document.getElementById('reader-shell');
        const icon = document.getElementById('fullscreen-icon');
        isFullscreenOverlay = !isFullscreenOverlay;

        if (isFullscreenOverlay) {
            shell.classList.add('reader-fullscreen');
            icon.className = 'fas fa-compress';
            if (shell.requestFullscreen) shell.requestFullscreen().catch(() => {});
        } else {
            shell.classList.remove('reader-fullscreen');
            icon.className = 'fas fa-expand';
            if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen().catch(() => {});
        }
        if (currentPdfDoc) setTimeout(() => rerenderActivePdf(), 200);
    }

    function cleanupPdfViewer() {
        if (pdfState.observer) { pdfState.observer.disconnect(); pdfState.observer = null; }
        if (currentPdfTask) { try { currentPdfTask.destroy(); } catch (e) {} currentPdfTask = null; }
        if (currentPdfDoc) { try { currentPdfDoc.destroy(); } catch (e) {} currentPdfDoc = null; }
        pdfState.renderingPages.clear();
        pdfState.renderedScales.clear();
        pdfState.numPages = 0;
        pdfState.page = 1;
    }

    function selectLessonButton(btn) {
        renderContent(
            btn.dataset.id,
            btn.dataset.title,
            btn.dataset.type,
            btn.dataset.content,
            btn.dataset.url,
            btn.dataset.pdfUrl,
            btn.dataset.submission ? JSON.parse(btn.dataset.submission) : null
        );
    }

    function isPdfUrl(url) {
        if (!url) return false;
        return url.split('?')[0].split('#')[0].toLowerCase().endsWith('.pdf');
    }

    function getGoogleDrivePreviewUrl(url) {
        if (!url) return null;
        const m = url.match(/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/);
        return m ? `https://drive.google.com/file/d/${m[1]}/preview` : null;
    }

    function renderContent(lessonId, title, type, contentText, mediaUrl, pdfStreamUrl, existingSubmission = null) {
        cleanupPdfViewer();

        document.getElementById('welcome-state').classList.add('hidden');
        const contentState = document.getElementById('content-state');
        contentState.classList.remove('hidden');
        contentState.classList.add('flex');

        const effectiveType = (type === 'text' && mediaUrl && mediaUrl.trim() !== '') ? 'document' : type;
        const hasPdf = isPdfUrl(mediaUrl);
        const drivePreviewUrl = getGoogleDrivePreviewUrl(mediaUrl);

        document.getElementById('content-title').innerText = title;
        const typeLabel = effectiveType === 'interactive' ? 'Tugas / LKS' : (effectiveType === 'document' && hasPdf ? 'Modul PDF' : effectiveType.toUpperCase());
        document.getElementById('content-subtitle').innerText = typeLabel;

        const body = document.getElementById('content-body');
        const scrollWrapper = document.getElementById('content-scroll-wrapper');
        body.innerHTML = '';

        const isPdf = effectiveType === 'document' && hasPdf;
        if (isPdf) {
            body.className = 'w-full flex-1 flex flex-col min-h-0 p-0';
            scrollWrapper.className = 'flex-1 overflow-hidden bg-slate-800 min-h-0 flex flex-col';
        } else {
            body.className = 'w-full p-4 space-y-4';
            scrollWrapper.className = 'flex-1 overflow-y-auto bg-[#F4F7FA] min-h-0 flex flex-col';
        }

        let htmlString = '';

        if (contentText && contentText.trim() !== '') {
            const formattedText = escapeHtml(contentText).replace(/\n/g, '<br>');
            htmlString += `<div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 text-xs leading-relaxed text-gray-700 ${isPdf ? 'm-2 mb-1' : ''}">${formattedText}</div>`;
        }

        if (effectiveType === 'video' && mediaUrl && mediaUrl.trim() !== '') {
            const match = mediaUrl.match(/^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/);
            if (match && match[2].length === 11) {
                htmlString += `<div class="relative w-full overflow-hidden rounded-2xl shadow-md bg-black aspect-video"><iframe class="absolute inset-0 w-full h-full" src="https://www.youtube.com/embed/${match[2]}?rel=0" frameborder="0" allowfullscreen></iframe></div>`;
            } else {
                htmlString += `<div class="bg-white rounded-2xl border border-gray-100 p-5 text-center"><a href="${escapeHtml(mediaUrl)}" target="_blank" class="inline-flex items-center px-5 py-2.5 bg-red-600 text-white rounded-xl text-xs font-bold">Buka Video</a></div>`;
            }
        } else if (isPdf) {
            const sourceUrl = pdfStreamUrl || mediaUrl;
            htmlString += `
            <div class="flex-1 flex flex-col min-h-0 bg-slate-800 text-white">
                <!-- Toolbar PDF Mobile Touch-Friendly -->
                <div class="bg-slate-900 border-b border-slate-700 px-2.5 py-2 flex items-center justify-between gap-1.5 overflow-x-auto no-scrollbar shrink-0">
                    <div class="flex items-center space-x-1 shrink-0">
                        <button type="button" onclick="prevPdfPage()" class="w-8 h-8 rounded-lg bg-slate-700 text-xs"><i class="fas fa-chevron-left"></i></button>
                        <div class="flex items-center bg-slate-800 border border-slate-700 rounded-lg px-2 py-1 text-xs">
                            <input id="pdf-page-input" type="number" min="1" value="1" onchange="jumpToPdfPage(this.value)" class="w-8 bg-transparent text-center font-bold outline-none">
                            <span class="text-slate-400">/<span id="pdf-page-count">-</span></span>
                        </div>
                        <button type="button" onclick="nextPdfPage()" class="w-8 h-8 rounded-lg bg-slate-700 text-xs"><i class="fas fa-chevron-right"></i></button>
                    </div>

                    <div class="flex items-center space-x-1 shrink-0">
                        <button type="button" onclick="zoomOutPdf()" class="w-8 h-8 rounded-lg bg-slate-700 text-xs"><i class="fas fa-search-minus"></i></button>
                        <button type="button" onclick="setPdfScaleMode('fit-width')" id="pdf-zoom-label" class="px-2.5 h-8 rounded-lg bg-slate-700 text-[11px] font-bold">Pas Lebar</button>
                        <button type="button" onclick="zoomInPdf()" class="w-8 h-8 rounded-lg bg-slate-700 text-xs"><i class="fas fa-search-plus"></i></button>
                        <button type="button" onclick="togglePdfViewMode()" class="px-2.5 h-8 rounded-lg bg-slate-700 text-[11px] font-bold" id="view-mode-label">Gulir</button>
                        <a href="${escapeHtml(sourceUrl)}" download class="w-8 h-8 rounded-lg bg-[#43A1D5] text-white flex items-center justify-center text-xs" title="Unduh"><i class="fas fa-download"></i></a>
                    </div>
                </div>

                <div id="pdf-loading-bar-wrap" class="bg-slate-900 px-3 py-2 border-b border-slate-700 shrink-0">
                    <div class="flex justify-between text-[11px] text-blue-300 font-semibold mb-1">
                        <span id="pdf-loading-text"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat PDF...</span>
                        <span id="pdf-loading-pct">0%</span>
                    </div>
                    <div class="w-full bg-slate-700 rounded-full h-1.5 overflow-hidden">
                        <div id="pdf-loading-bar" class="bg-[#43A1D5] h-1.5 rounded-full" style="width: 10%"></div>
                    </div>
                </div>

                <div id="pdf-stage" class="flex-1 overflow-auto p-2 bg-slate-700/80 min-h-0">
                    <div id="pdf-pages-container" class="flex flex-col items-center w-full"></div>
                </div>
            </div>`;
        } else if (effectiveType === 'document' && drivePreviewUrl) {
            htmlString += `<div class="w-full rounded-2xl overflow-hidden shadow-md bg-white" style="height: 75vh;"><iframe src="${escapeHtml(drivePreviewUrl)}" class="w-full h-full border-0" allow="autoplay"></iframe></div>`;
        } else if (effectiveType === 'document' && mediaUrl) {
            const sourceUrl = pdfStreamUrl || mediaUrl;
            htmlString += `
            <div class="bg-white rounded-2xl border border-gray-100 p-6 text-center shadow-xs">
                <i class="fas fa-file-alt text-4xl text-[#43A1D5] mb-3"></i>
                <h4 class="font-bold text-gray-800 text-sm mb-2">Dokumen Materi Siap Diunduh</h4>
                <a href="${escapeHtml(sourceUrl)}" target="_blank" download class="inline-flex items-center px-5 py-2.5 rounded-xl bg-[#43A1D5] text-white text-xs font-bold shadow-sm">
                    <i class="fas fa-download mr-2"></i> Buka / Unduh File
                </a>
            </div>`;
        } else if (effectiveType === 'interactive') {
            if (mediaUrl) {
                htmlString += `<div class="bg-blue-50 border border-blue-100 rounded-2xl p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-blue-900">Lampiran Soal</p>
                        <p class="text-[11px] text-blue-600 truncate">Unduh soal tugas di sini</p>
                    </div>
                    <a href="${escapeHtml(pdfStreamUrl || mediaUrl)}" target="_blank" download class="px-3.5 py-2 bg-blue-600 text-white rounded-xl text-xs font-bold shrink-0">Unduh</a>
                </div>`;
            }

            const isLocked = existingSubmission && existingSubmission.score !== null && existingSubmission.score !== undefined;
            const prevText = existingSubmission && existingSubmission.answer_text ? escapeHtml(existingSubmission.answer_text) : '';
            const prevFile = existingSubmission && existingSubmission.answer_file_url ? `/${existingSubmission.answer_file_url}` : null;

            if (isLocked) {
                htmlString += `
                <div class="bg-purple-50 border border-purple-200 rounded-2xl p-4 flex items-center space-x-3">
                    <div class="w-12 h-12 rounded-xl bg-white border-2 border-purple-200 flex flex-col items-center justify-center shrink-0">
                        <span class="text-[9px] font-bold text-purple-400">NILAI</span>
                        <span class="text-lg font-black text-purple-600">${escapeHtml(existingSubmission.score)}</span>
                    </div>
                    <div class="text-xs">
                        <p class="font-bold text-purple-900">Catatan Guru:</p>
                        <p class="text-purple-700 italic">"${escapeHtml(existingSubmission.teacher_feedback || 'Tidak ada catatan.')}"</p>
                    </div>
                </div>`;
            }

            htmlString += `
            <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden">
                <div class="bg-purple-600 p-4 text-white">
                    <h3 class="font-bold text-sm"><i class="fas fa-paper-plane mr-1.5"></i> Kumpulkan Jawaban</h3>
                </div>
                <form action="/siswa/lessons/${encodeURIComponent(lessonId)}/submit" method="POST" enctype="multipart/form-data" class="p-4 space-y-4">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Jawaban Teks</label>
                        <textarea name="answer_text" rows="4" ${isLocked ? 'disabled' : ''} placeholder="Ketik jawaban..." class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none focus:border-purple-500">${prevText}</textarea>
                    </div>
                    ${prevFile ? `<a href="${escapeHtml(prevFile)}" target="_blank" class="inline-block text-xs font-bold text-blue-600 underline">Lihat file yang sudah dikirim</a>` : ''}
                    ${!isLocked ? `
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Upload File (Foto / PDF / Word)</label>
                        <input type="file" name="answer_file" class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-full file:border-0 file:bg-purple-50 file:text-purple-700 file:font-bold">
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl bg-purple-600 text-white font-bold text-xs shadow-md">${existingSubmission ? 'Perbarui Jawaban' : 'Kirim Jawaban Sekarang'}</button>`
                    : `<div class="p-3 bg-gray-100 text-gray-500 rounded-xl text-xs font-bold text-center">Tugas sudah dinilai.</div>`}
                </form>
            </div>`;
        }

        body.innerHTML = htmlString;

        if (isPdf) {
            currentPdfStreamUrl = pdfStreamUrl || mediaUrl;
            initPdfJsViewer(currentPdfStreamUrl);
        }

        if (lessonId) {
            fetch(`/siswa/lessons/${lessonId}/complete`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json', 'Accept': 'application/json' }
            }).catch(() => {});
        }
    }

    async function initPdfJsViewer(url) {
        const loadingWrap = document.getElementById('pdf-loading-bar-wrap');
        const loadingText = document.getElementById('pdf-loading-text');
        const loadingPct = document.getElementById('pdf-loading-pct');
        const loadingBar = document.getElementById('pdf-loading-bar');

        if (typeof pdfjsLib === 'undefined') { renderNativePdfFallback(url); return; }

        try {
            currentPdfTask = pdfjsLib.getDocument({ url: url, rangeChunkSize: 262144, disableAutoFetch: true, disableStream: false });
            currentPdfTask.onProgress = function (progress) {
                if (progress && progress.total > 0) {
                    const pct = Math.min(100, Math.round((progress.loaded / progress.total) * 100));
                    loadingBar.style.width = pct + '%';
                    loadingPct.textContent = pct + '%';
                    loadingText.innerHTML = `<i class="fas fa-spinner fa-spin mr-1"></i> Memuat (${(progress.loaded / 1048576).toFixed(1)}/${(progress.total / 1048576).toFixed(1)} MB)...`;
                }
            };
            currentPdfDoc = await currentPdfTask.promise;
            pdfState.numPages = currentPdfDoc.numPages;
            pdfState.page = 1;
            document.getElementById('pdf-page-count').textContent = pdfState.numPages;
            document.getElementById('pdf-page-input').max = pdfState.numPages;
            if (loadingWrap) loadingWrap.classList.add('hidden');
            await buildPdfStage();
        } catch (err) {
            if (loadingWrap) loadingWrap.classList.add('hidden');
            renderNativePdfFallback(url);
        }
    }

    function renderNativePdfFallback(url) {
        const stage = document.getElementById('pdf-stage');
        if (!stage) return;
        stage.className = 'flex-1 bg-white flex flex-col min-h-0';
        stage.innerHTML = `
            <div class="bg-amber-50 text-amber-900 text-xs p-3 border-b border-amber-200 flex items-center justify-between gap-2">
                <span>Buka langsung jika PDF tidak tampil di layar ini:</span>
                <div class="flex space-x-1.5 shrink-0">
                    <a href="${escapeHtml(url)}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-[#1C3B70] text-white font-bold">Buka</a>
                    <a href="${escapeHtml(url)}" download class="px-2.5 py-1.5 rounded-lg bg-[#43A1D5] text-white font-bold">Unduh</a>
                </div>
            </div>
            <iframe src="${escapeHtml(url)}" class="w-full flex-1 border-0 min-h-[75vh]" title="PDF Viewer"></iframe>
        `;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const initialLessonId = @json($initialLessonId ?? null);
        if (initialLessonId) {
            const btn = document.querySelector(`button[data-id="${initialLessonId}"]`);
            if (btn) btn.click();
        }
    });

    async function computeEffectiveScale(pageObj) {
        const stage = document.getElementById('pdf-stage');
        const unscaled = pageObj.getViewport({ scale: 1.0 });
        const availW = Math.max(240, (stage ? stage.clientWidth : window.innerWidth) - 20);
        if (pdfState.scaleMode === 'fit-width') {
            const s = availW / unscaled.width;
            document.getElementById('pdf-zoom-label').textContent = Math.round(s * 100) + '%';
            return s;
        }
        document.getElementById('pdf-zoom-label').textContent = Math.round(pdfState.customScale * 100) + '%';
        return pdfState.customScale;
    }

    async function buildPdfStage() {
        if (!currentPdfDoc) return;
        const container = document.getElementById('pdf-pages-container');
        const stage = document.getElementById('pdf-stage');
        if (!container || !stage) return;

        if (pdfState.observer) { pdfState.observer.disconnect(); pdfState.observer = null; }
        pdfState.renderingPages.clear();
        pdfState.renderedScales.clear();
        container.innerHTML = '';

        const firstPage = await currentPdfDoc.getPage(1);
        const scale = await computeEffectiveScale(firstPage);
        const baseViewport = firstPage.getViewport({ scale });

        if (pdfState.viewMode === 'single') {
            const slot = createPageSlot(pdfState.page, baseViewport.width, baseViewport.height);
            container.appendChild(slot);
            await renderSinglePdfPage(pdfState.page, slot);
            return;
        }

        for (let p = 1; p <= pdfState.numPages; p++) {
            container.appendChild(createPageSlot(p, baseViewport.width, baseViewport.height));
        }

        pdfState.observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    renderSinglePdfPage(parseInt(entry.target.dataset.page, 10), entry.target);
                }
            });
        }, { root: stage, rootMargin: '600px 0px', threshold: 0.05 });

        container.querySelectorAll('.pdf-page-slot').forEach(slot => pdfState.observer.observe(slot));
        stage.onscroll = () => updateCurrentPageFromScroll();
    }

    function createPageSlot(pageNum, w, h) {
        const slot = document.createElement('div');
        slot.className = 'pdf-page-slot';
        slot.id = 'pdf-slot-' + pageNum;
        slot.dataset.page = pageNum;
        slot.style.width = Math.floor(w) + 'px';
        slot.style.minHeight = Math.floor(h) + 'px';
        slot.innerHTML = `<div class="pdf-page-placeholder p-6"><i class="fas fa-spinner fa-spin mr-1"></i> Hal ${pageNum}</div>`;
        return slot;
    }

    async function renderSinglePdfPage(pageNum, slot) {
        if (!currentPdfDoc || !slot || pdfState.renderingPages.has(pageNum)) return;
        pdfState.renderingPages.add(pageNum);
        try {
            const page = await currentPdfDoc.getPage(pageNum);
            const scale = await computeEffectiveScale(page);
            if (pdfState.renderedScales.get(pageNum) === scale && slot.querySelector('canvas')) return;

            const viewport = page.getViewport({ scale });
            const dpr = Math.min(window.devicePixelRatio || 1, 2.25);
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = Math.floor(viewport.width * dpr);
            canvas.height = Math.floor(viewport.height * dpr);
            canvas.style.width = Math.floor(viewport.width) + 'px';
            canvas.style.height = Math.floor(viewport.height) + 'px';
            slot.style.width = Math.floor(viewport.width) + 'px';
            slot.style.minHeight = Math.floor(viewport.height) + 'px';
            await page.render({ canvasContext: ctx, viewport: viewport, transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null }).promise;
            slot.innerHTML = '';
            slot.appendChild(canvas);
            pdfState.renderedScales.set(pageNum, scale);
        } finally {
            pdfState.renderingPages.delete(pageNum);
        }
    }

    function updateCurrentPageFromScroll() {
        const stage = document.getElementById('pdf-stage');
        if (!stage || pdfState.viewMode !== 'continuous') return;
        const stageRect = stage.getBoundingClientRect();
        const midY = stageRect.top + stageRect.height * 0.35;
        let closest = pdfState.page;
        let minDist = Infinity;
        document.querySelectorAll('.pdf-page-slot').forEach(slot => {
            const rect = slot.getBoundingClientRect();
            const d = Math.abs(rect.top - midY);
            if (rect.bottom > stageRect.top && rect.top < stageRect.bottom && d < minDist) {
                minDist = d;
                closest = parseInt(slot.dataset.page, 10);
            }
        });
        pdfState.page = closest;
        const input = document.getElementById('pdf-page-input');
        if (input && document.activeElement !== input) input.value = closest;
    }

    async function rerenderActivePdf() {
        if (!currentPdfDoc) return;
        await buildPdfStage();
        if (pdfState.viewMode === 'continuous') {
            document.getElementById('pdf-slot-' + pdfState.page)?.scrollIntoView({ block: 'start' });
        }
    }

    function setPdfScaleMode(mode) { pdfState.scaleMode = mode; rerenderActivePdf(); }
    async function zoomInPdf() {
        if (!currentPdfDoc) return;
        if (pdfState.scaleMode !== 'custom') {
            pdfState.customScale = await computeEffectiveScale(await currentPdfDoc.getPage(1));
            pdfState.scaleMode = 'custom';
        }
        pdfState.customScale = Math.min(3.0, +(pdfState.customScale + 0.25).toFixed(2));
        rerenderActivePdf();
    }
    async function zoomOutPdf() {
        if (!currentPdfDoc) return;
        if (pdfState.scaleMode !== 'custom') {
            pdfState.customScale = await computeEffectiveScale(await currentPdfDoc.getPage(1));
            pdfState.scaleMode = 'custom';
        }
        pdfState.customScale = Math.max(0.5, +(pdfState.customScale - 0.25).toFixed(2));
        rerenderActivePdf();
    }
    function togglePdfViewMode() {
        pdfState.viewMode = pdfState.viewMode === 'continuous' ? 'single' : 'continuous';
        document.getElementById('view-mode-label').textContent = pdfState.viewMode === 'continuous' ? 'Gulir' : '1 Hal';
        rerenderActivePdf();
    }
    function jumpToPdfPage(val) {
        let p = Math.max(1, Math.min(pdfState.numPages || 1, parseInt(val, 10) || 1));
        pdfState.page = p;
        document.getElementById('pdf-page-input').value = p;
        if (pdfState.viewMode === 'single') buildPdfStage();
        else document.getElementById('pdf-slot-' + p)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    function prevPdfPage() { if (pdfState.page > 1) jumpToPdfPage(pdfState.page - 1); }
    function nextPdfPage() { if (pdfState.page < pdfState.numPages) jumpToPdfPage(pdfState.page + 1); }
</script>
@endpush
@endsection
