@extends('layouts.app')

@section('title', 'Membaca: ' . $course->title)
@section('full_bleed', '1')

@push('styles')
<style>
    .reader-fullscreen {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 70 !important;
        border-radius: 0 !important;
        border: none !important;
        margin: 0 !important;
    }
    .pdf-page-slot {
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 0 auto 1rem auto;
        background: #ffffff;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.25);
        border-radius: 6px;
        overflow: hidden;
        position: relative;
    }
    .pdf-page-slot canvas {
        display: block;
    }
    .pdf-page-placeholder {
        color: #64748b;
        font-size: 0.85rem;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
<div id="reader-shell" class="h-[calc(100vh-5.5rem)] flex flex-col md:flex-row bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden transition-all">

    <!-- SIDEBAR KIRI: DAFTAR ISI -->
    <div id="toc-sidebar" class="w-full md:w-72 lg:w-80 bg-gray-50 border-b md:border-b-0 md:border-r border-gray-200 flex flex-col max-h-64 md:max-h-none md:h-full z-10 shrink-0 transition-all">
        <div class="p-4 border-b border-gray-200 bg-white flex flex-col justify-center">
            @if(auth()->user()->hasRole('Siswa'))
                <a href="{{ route('siswa.dashboard') }}" class="text-xs font-bold text-gray-400 hover:text-primary transition uppercase flex items-center mb-1.5">
                    <i class="fas fa-arrow-left mr-1.5"></i> Kembali ke Dashboard
                </a>
            @else
                <a href="{{ route('ebooks.index') }}" class="text-xs font-bold text-gray-400 hover:text-primary transition uppercase flex items-center mb-1.5">
                    <i class="fas fa-arrow-left mr-1.5"></i> Kembali ke Pustaka
                </a>
            @endif
            <h3 class="font-bold text-gray-800 leading-tight text-sm md:text-base">{{ $course->title }}</h3>
            <p class="text-xs text-[#43A1D5] font-semibold mt-0.5">{{ $course->subject->name ?? 'Mata Pelajaran' }}</p>
        </div>

        <div class="flex-1 overflow-y-auto p-3 space-y-3">
            @php
                $coverIsDocument = $course->cover_image && !preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $course->cover_image);
            @endphp
            @if($coverIsDocument)
                <button
                    type="button"
                    data-id=""
                    data-title="Dokumen Utama: {{ $course->title }}"
                    data-type="document"
                    data-content=""
                    data-url="{{ asset($course->cover_image) }}"
                    data-pdf-url="{{ route('ebooks.cover.pdf', $course->id) }}"
                    onclick="selectLessonButton(this)"
                    class="lesson-nav-btn w-full text-left px-3.5 py-3 rounded-xl bg-blue-50 border border-blue-200 text-xs md:text-sm font-bold text-[#1C3B70] hover:bg-[#E5F3FA] transition flex items-center space-x-2.5">
                    <i class="fas fa-file-pdf text-blue-600 w-4 text-center"></i>
                    <span class="truncate">Dokumen Utama (PDF)</span>
                </button>
            @endif
            @forelse($course->chapters as $chapter)
                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                    <div class="bg-gray-100/60 px-3 py-2.5 border-b border-gray-100">
                        <h4 class="text-xs md:text-sm font-bold text-gray-700 flex items-center">
                            <i class="fas fa-bookmark text-[#43A1D5] mr-2"></i>{{ $chapter->title }}
                        </h4>
                    </div>

                    <div class="flex flex-col">
                        @forelse($chapter->lessons as $lesson)
                            <button
                                type="button"
                                data-id="{{ $lesson->id }}"
                                data-title="{{ $lesson->title }}"
                                data-type="{{ $lesson->type }}"
                                data-content="{{ $lesson->content }}"
                                data-url="{{ $lesson->media_url }}"
                                data-pdf-url="{{ route('ebooks.lessons.pdf', $lesson->id) }}"
                                data-submission='@json(($myLessonSubmissions[$lesson->id] ?? null))'
                                onclick="selectLessonButton(this)"
                                class="lesson-nav-btn text-left px-3.5 py-2.5 text-xs md:text-sm text-gray-600 hover:bg-[#E5F3FA] hover:text-[#43A1D5] focus:bg-[#E5F3FA] focus:text-[#43A1D5] transition border-b border-gray-50 last:border-0 flex items-start space-x-2.5 w-full outline-none group">

                                <div class="mt-0.5 shrink-0">
                                    @if($lesson->type === 'video')
                                        <i class="fab fa-youtube text-red-400 w-4 text-center"></i>
                                    @elseif($lesson->type === 'document')
                                        <i class="fas fa-file-pdf text-blue-500 w-4 text-center"></i>
                                    @elseif($lesson->type === 'interactive')
                                        <i class="fas fa-clipboard-list text-purple-500 w-4 text-center"></i>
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

    <!-- AREA KANAN: KONTEN & PDF READER -->
    <div class="flex-1 bg-white flex flex-col h-full min-w-0 relative overflow-hidden" id="reader-container">

        <!-- STATE 1: WELCOME -->
        <div id="welcome-state" class="w-full h-full flex flex-col items-center justify-center p-8 text-center overflow-y-auto">
            @if(session('success'))
            <div class="mb-4 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm font-semibold max-w-md w-full">
                <i class="fas fa-check-circle mr-1.5"></i> {{ session('success') }}
            </div>
            @endif
            @if($errors->any())
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-semibold max-w-md w-full">
                <i class="fas fa-exclamation-circle mr-1.5"></i> {{ $errors->first() }}
            </div>
            @endif
            <span class="px-3 py-1 bg-blue-50 text-[#43A1D5] text-xs font-bold rounded-full mb-4 inline-block tracking-widest">MODE BACA</span>
            <h1 class="text-2xl md:text-4xl font-bold text-gray-900 mb-3">{{ $course->title }}</h1>
            <p class="text-gray-500 max-w-xl mb-8 text-sm md:text-base">{{ $course->description }}</p>

            <div class="text-gray-400 p-8 border-2 border-dashed border-gray-200 rounded-2xl max-w-md w-full bg-gray-50">
                <i class="fas fa-hand-pointer text-4xl mb-4 text-[#43A1D5]/50"></i>
                <h3 class="text-lg font-bold text-gray-600 mb-2">Pilih Materi di Daftar Isi</h3>
                <p class="text-sm">Klik salah satu materi di menu sebelah kiri untuk mulai membaca modul, melihat video, atau mengerjakan tugas.</p>
            </div>
        </div>

        <!-- STATE 2: KONTEN MATERI -->
        <div id="content-state" class="hidden w-full h-full flex-col min-h-0">
            <!-- Header Materi -->
            <div class="px-4 md:px-6 py-3 border-b border-gray-200 bg-white flex flex-wrap justify-between items-center gap-2 z-20 shrink-0 shadow-sm">
                <div class="flex items-center space-x-2.5 min-w-0">
                    <button type="button" id="btn-toggle-toc" onclick="toggleTocSidebar()" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-[#E5F3FA] text-gray-700 hover:text-[#43A1D5] text-xs font-bold transition flex items-center shrink-0" title="Sembunyikan / Tampilkan Daftar Isi">
                        <i class="fas fa-bars mr-1.5"></i> <span class="hidden sm:inline">Daftar Isi</span>
                    </button>
                    <h2 id="content-title" class="text-sm md:text-lg font-bold text-gray-800 truncate">Judul</h2>
                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <span id="content-badge" class="px-2.5 py-1 bg-gray-100 text-gray-600 text-[11px] font-bold rounded-full uppercase">Tipe</span>
                    <button type="button" id="btn-reader-fullscreen" onclick="toggleReaderFullscreen()" class="px-3 py-1.5 rounded-lg bg-[#1C3B70] hover:bg-[#43A1D5] text-white text-xs font-bold transition flex items-center shadow-sm" title="Perluas Ruang Baca / Layar Penuh">
                        <i class="fas fa-expand mr-1.5" id="fullscreen-icon"></i>
                        <span id="fullscreen-label">Layar Penuh</span>
                    </button>
                </div>
            </div>

            <!-- Body Scrollable / Full Stage -->
            <div id="content-scroll-wrapper" class="flex-1 overflow-y-auto bg-gray-50/40 min-h-0 flex flex-col">
                <div class="max-w-4xl mx-auto w-full p-5 md:p-8 flex-1 flex flex-col" id="content-body">
                    <!-- Javascript merender konten disini -->
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<!-- PDF.js CDN (v3.11.174 UMD build untuk kompatibilitas maksimal desktop & mobile + streaming Range) -->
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
        scaleMode: 'fit-width', // 'fit-width' | 'fit-page' | 'custom'
        customScale: 1.25,
        viewMode: 'continuous', // 'continuous' | 'single'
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

    function toggleTocSidebar(forceHide = null) {
        const sidebar = document.getElementById('toc-sidebar');
        const shouldHide = forceHide !== null ? forceHide : !sidebar.classList.contains('hidden');
        if (shouldHide) {
            sidebar.classList.add('hidden');
        } else {
            sidebar.classList.remove('hidden');
        }
        // Re-fit PDF width jika sedang terbuka dalam mode fit-width
        if (currentPdfDoc && (pdfState.scaleMode === 'fit-width' || pdfState.scaleMode === 'fit-page')) {
            setTimeout(() => rerenderActivePdf(), 180);
        }
    }

    function toggleReaderFullscreen() {
        const shell = document.getElementById('reader-shell');
        const icon = document.getElementById('fullscreen-icon');
        const label = document.getElementById('fullscreen-label');
        const toc = document.getElementById('toc-sidebar');

        isFullscreenOverlay = !isFullscreenOverlay;

        if (isFullscreenOverlay) {
            shell.classList.add('reader-fullscreen');
            toc.classList.add('hidden');
            icon.className = 'fas fa-compress mr-1.5';
            label.textContent = 'Keluar Penuh';
            if (shell.requestFullscreen) {
                shell.requestFullscreen().catch(() => {});
            }
        } else {
            shell.classList.remove('reader-fullscreen');
            icon.className = 'fas fa-expand mr-1.5';
            label.textContent = 'Layar Penuh';
            if (document.fullscreenElement && document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        }

        if (currentPdfDoc) {
            setTimeout(() => rerenderActivePdf(), 220);
        }
    }

    document.addEventListener('fullscreenchange', () => {
        if (!document.fullscreenElement && isFullscreenOverlay) {
            isFullscreenOverlay = false;
            const shell = document.getElementById('reader-shell');
            shell.classList.remove('reader-fullscreen');
            document.getElementById('fullscreen-icon').className = 'fas fa-expand mr-1.5';
            document.getElementById('fullscreen-label').textContent = 'Layar Penuh';
            if (currentPdfDoc) {
                setTimeout(() => rerenderActivePdf(), 220);
            }
        }
    });

    function cleanupPdfViewer() {
        if (pdfState.observer) {
            pdfState.observer.disconnect();
            pdfState.observer = null;
        }
        if (currentPdfTask) {
            try { currentPdfTask.destroy(); } catch (e) {}
            currentPdfTask = null;
        }
        if (currentPdfDoc) {
            try { currentPdfDoc.destroy(); } catch (e) {}
            currentPdfDoc = null;
        }
        pdfState.renderingPages.clear();
        pdfState.renderedScales.clear();
        pdfState.numPages = 0;
        pdfState.page = 1;
    }

    function selectLessonButton(btn) {
        document.querySelectorAll('.lesson-nav-btn').forEach(el => {
            el.classList.remove('bg-[#E5F3FA]', 'text-[#43A1D5]', 'font-bold');
        });
        btn.classList.add('bg-[#E5F3FA]', 'text-[#43A1D5]');

        // Pada layar HP, otomatis sembunyikan daftar isi agar ruang baca luas
        if (window.innerWidth < 768) {
            toggleTocSidebar(true);
        }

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
        const clean = url.split('?')[0].split('#')[0].toLowerCase();
        return clean.endsWith('.pdf');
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
        const badge = document.getElementById('content-badge');

        let displayType = effectiveType;
        if (effectiveType === 'interactive') displayType = 'Tugas / LKS';
        if (effectiveType === 'document') displayType = hasPdf ? 'Modul PDF' : 'Dokumen';
        badge.innerText = displayType;

        if (effectiveType === 'video') { badge.className = 'px-2.5 py-1 bg-red-50 text-red-600 text-[11px] font-bold rounded-full uppercase'; }
        else if (effectiveType === 'document') { badge.className = 'px-2.5 py-1 bg-blue-50 text-blue-600 text-[11px] font-bold rounded-full uppercase'; }
        else if (effectiveType === 'interactive') { badge.className = 'px-2.5 py-1 bg-purple-50 text-purple-600 text-[11px] font-bold rounded-full uppercase'; }
        else { badge.className = 'px-2.5 py-1 bg-gray-100 text-gray-600 text-[11px] font-bold rounded-full uppercase'; }

        const body = document.getElementById('content-body');
        const scrollWrapper = document.getElementById('content-scroll-wrapper');
        body.innerHTML = '';

        // Buka lebar penuh tanpa batasan max-w-4xl untuk dokumen PDF agar gambar dan tulisan terbaca jelas
        if (effectiveType === 'document' && hasPdf) {
            body.className = 'w-full max-w-none flex-1 flex flex-col min-h-0 p-0';
            scrollWrapper.className = 'flex-1 overflow-hidden bg-slate-800 min-h-0 flex flex-col';
        } else {
            body.className = 'max-w-4xl mx-auto w-full p-5 md:p-8';
            scrollWrapper.className = 'flex-1 overflow-y-auto bg-gray-50/40 min-h-0 flex flex-col';
        }

        let htmlString = '';

        // 1. Tampilkan Teks / Instruksi (Jika Ada)
        if (contentText && contentText.trim() !== '') {
            const formattedText = escapeHtml(contentText).replace(/\n/g, '<br>');
            let boxClass = effectiveType === 'interactive' ? 'border-purple-200 bg-purple-50/30 shadow-purple-900/5' : 'border-gray-100 bg-white shadow-sm';
            let marginClass = (effectiveType === 'document' && hasPdf) ? 'm-3 md:m-4 mb-2 p-4 md:p-5' : 'mb-8 p-6 md:p-10';
            htmlString += `<div class="prose max-w-none text-gray-700 leading-relaxed rounded-2xl border ${boxClass} ${marginClass}">`;
            if (effectiveType === 'interactive') {
                htmlString += `<h4 class="text-purple-800 font-bold mb-4 flex items-center"><i class="fas fa-clipboard-list mr-2"></i> Instruksi Tugas:</h4>`;
            }
            htmlString += `${formattedText}</div>`;
        }

        // 2. Render Media Sesuai Tipe
        if (effectiveType === 'video' && mediaUrl && mediaUrl.trim() !== '') {
            const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
            const match = mediaUrl.match(regExp);
            if (match && match[2].length === 11) {
                const videoId = match[2];
                htmlString += `<div class="relative w-full overflow-hidden rounded-2xl shadow-md border border-gray-100 bg-black mb-8" style="padding-top: 56.25%;"><iframe class="absolute top-0 left-0 w-full h-full" src="https://www.youtube.com/embed/${videoId}?rel=0" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>`;
            } else {
                htmlString += `<div class="bg-white rounded-2xl border border-gray-200 p-6 text-center"><a href="${escapeHtml(mediaUrl)}" target="_blank" class="inline-flex items-center px-5 py-2.5 bg-red-600 text-white rounded-xl font-bold text-sm"><i class="fas fa-play mr-2"></i> Buka Video</a></div>`;
            }
        } else if (effectiveType === 'document' && mediaUrl && mediaUrl.trim() !== '') {
            const sourceUrl = pdfStreamUrl || mediaUrl;

            if (hasPdf) {
                htmlString += `
                <div class="flex-1 flex flex-col min-h-0 bg-slate-800 text-white">
                    <!-- Toolbar PDF Reader -->
                    <div class="bg-slate-900 border-b border-slate-700 px-3 md:px-4 py-2 flex flex-wrap items-center justify-between gap-2 shrink-0 z-10">
                        <!-- Navigasi Halaman -->
                        <div class="flex items-center space-x-1.5">
                            <button type="button" onclick="prevPdfPage()" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-slate-600 text-xs font-semibold transition" title="Halaman Sebelumnya">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <div class="flex items-center space-x-1 text-xs bg-slate-800 border border-slate-700 rounded px-2 py-1">
                                <input id="pdf-page-input" type="number" min="1" value="1" onchange="jumpToPdfPage(this.value)" class="w-11 bg-transparent text-center font-bold text-white outline-none">
                                <span class="text-slate-400">/ <span id="pdf-page-count">-</span></span>
                            </div>
                            <button type="button" onclick="nextPdfPage()" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-slate-600 text-xs font-semibold transition" title="Halaman Berikutnya">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>

                        <!-- Kontrol Zoom & Mode Ruang Baca -->
                        <div class="flex items-center flex-wrap gap-1.5">
                            <button type="button" onclick="zoomOutPdf()" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-slate-600 text-xs font-bold transition" title="Perkecil">
                                <i class="fas fa-search-minus"></i>
                            </button>
                            <span id="pdf-zoom-label" class="text-xs font-bold px-2 py-1 bg-slate-800 rounded border border-slate-700 min-w-[78px] text-center">Pas Lebar</span>
                            <button type="button" onclick="zoomInPdf()" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-slate-600 text-xs font-bold transition" title="Perbesar">
                                <i class="fas fa-search-plus"></i>
                            </button>
                            <button type="button" onclick="setPdfScaleMode('fit-width')" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-[#43A1D5] text-xs font-semibold transition" title="Sesuaikan Lebar Layar">
                                <i class="fas fa-arrows-alt-h mr-1"></i><span class="hidden sm:inline">Pas Lebar</span>
                            </button>
                            <button type="button" onclick="setPdfScaleMode('fit-page')" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-[#43A1D5] text-xs font-semibold transition" title="Sesuaikan 1 Layar Penuh">
                                <i class="fas fa-compress-arrows-alt mr-1"></i><span class="hidden sm:inline">1 Layar</span>
                            </button>
                            <button type="button" id="btn-view-mode" onclick="togglePdfViewMode()" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-[#43A1D5] text-xs font-semibold transition" title="Ganti Mode Gulir / Per Halaman">
                                <i class="fas fa-scroll mr-1"></i><span id="view-mode-label">Mode: Gulir</span>
                            </button>
                        </div>

                        <!-- Aksi Ekstra -->
                        <div class="flex items-center space-x-1.5">
                            <a href="${escapeHtml(sourceUrl)}" target="_blank" class="px-2.5 py-1.5 rounded bg-slate-700 hover:bg-slate-600 text-xs font-semibold transition flex items-center" title="Buka PDF di Tab Baru">
                                <i class="fas fa-external-link-alt mr-1"></i><span class="hidden md:inline">Tab Baru</span>
                            </a>
                            <a href="${escapeHtml(sourceUrl)}" download class="px-2.5 py-1.5 rounded bg-[#43A1D5] hover:bg-blue-500 text-white text-xs font-bold transition flex items-center" title="Unduh PDF">
                                <i class="fas fa-download mr-1"></i><span class="hidden md:inline">Unduh</span>
                            </a>
                        </div>
                    </div>

                    <!-- Progress Memuat PDF Besar -->
                    <div id="pdf-loading-bar-wrap" class="bg-slate-900/95 px-4 py-2 border-b border-slate-700 shrink-0">
                        <div class="flex items-center justify-between text-xs text-blue-300 font-semibold mb-1">
                            <span id="pdf-loading-text"><i class="fas fa-spinner fa-spin mr-1.5"></i> Memuat dokumen PDF (mode streaming)...</span>
                            <span id="pdf-loading-pct">0%</span>
                        </div>
                        <div class="w-full bg-slate-700 rounded-full h-1.5 overflow-hidden">
                            <div id="pdf-loading-bar" class="bg-[#43A1D5] h-1.5 rounded-full transition-all duration-200" style="width: 10%"></div>
                        </div>
                    </div>

                    <!-- Area Kanvas Halaman PDF -->
                    <div id="pdf-stage" class="flex-1 overflow-auto p-3 md:p-6 bg-slate-700/70 min-h-0">
                        <div id="pdf-pages-container" class="flex flex-col items-center w-full"></div>
                    </div>
                </div>`;
            } else if (drivePreviewUrl) {
                htmlString += `<div class="w-full rounded-2xl overflow-hidden shadow-md border border-gray-200 bg-white mb-4" style="height: 80vh;"><iframe src="${escapeHtml(drivePreviewUrl)}" class="w-full h-full border-0" allow="autoplay"></iframe></div>`;
            } else {
                const safeSrc = escapeHtml(sourceUrl);
                htmlString += `
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 md:p-8 text-center">
                    <div class="w-16 h-16 bg-blue-50 text-[#43A1D5] rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">
                        <i class="fas fa-file-word"></i>
                    </div>
                    <h4 class="font-bold text-gray-800 text-lg mb-2">Dokumen Materi Siap Diunduh</h4>
                    <p class="text-sm text-gray-500 mb-6">Format dokumen ini dibuka langsung melalui aplikasi pembaca dokumen di perangkat Anda.</p>
                    <a href="${safeSrc}" target="_blank" download class="inline-flex items-center px-6 py-3 bg-[#43A1D5] hover:bg-blue-600 text-white font-bold rounded-xl shadow-md transition">
                        <i class="fas fa-download mr-2"></i> Buka / Unduh Dokumen
                    </a>
                </div>`;
            }
        } else if (effectiveType === 'interactive') {
            if (mediaUrl && mediaUrl.trim() !== '') {
                const downloadUrl = pdfStreamUrl || mediaUrl;
                htmlString += `<div class="mb-6 p-5 bg-blue-50 border border-blue-100 rounded-xl flex items-center justify-between gap-4">
                    <div>
                        <h5 class="font-bold text-blue-800 mb-1">Lampiran File Soal</h5>
                        <p class="text-xs text-blue-600">Unduh file lampiran ini untuk melihat soal tugas dengan jelas.</p>
                    </div>
                    <a href="${escapeHtml(downloadUrl)}" target="_blank" download class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-bold shadow-sm hover:bg-blue-700 transition shrink-0">
                        <i class="fas fa-download mr-2"></i> Download Soal
                    </a>
                </div>`;
            }

            if (existingSubmission && existingSubmission.score !== null && existingSubmission.score !== undefined) {
                htmlString += `
                <div class="bg-purple-50 border border-purple-200 rounded-2xl p-5 mb-6 flex items-center gap-5">
                    <div class="w-20 h-20 rounded-full bg-white border-4 border-purple-200 flex flex-col items-center justify-center shrink-0">
                        <span class="text-[10px] font-bold text-purple-400">NILAI</span>
                        <span class="text-2xl font-black text-purple-600">${escapeHtml(existingSubmission.score)}</span>
                    </div>
                    <div>
                        <h4 class="font-bold text-purple-900">Sudah Dinilai Guru</h4>
                        <p class="text-sm text-purple-700 italic mt-1">"${escapeHtml(existingSubmission.teacher_feedback || 'Tidak ada catatan.')}"</p>
                    </div>
                </div>`;
            }

            const isLocked = existingSubmission && existingSubmission.score !== null && existingSubmission.score !== undefined;
            const prevText = existingSubmission && existingSubmission.answer_text ? escapeHtml(existingSubmission.answer_text) : '';
            const prevFile = existingSubmission && existingSubmission.answer_file_url ? `/${existingSubmission.answer_file_url}` : null;

            htmlString += `
            <div class="bg-white rounded-2xl shadow-md border border-gray-200 overflow-hidden">
                <div class="bg-purple-600 p-5 text-white">
                    <h3 class="font-bold text-lg"><i class="fas fa-paper-plane mr-2"></i> Lembar Pengumpulan Jawaban</h3>
                    <p class="text-purple-100 text-sm mt-1">Kerjakan tugas sesuai instruksi dan kumpulkan jawabanmu di bawah ini.</p>
                </div>

                <form action="/siswa/lessons/${encodeURIComponent(lessonId)}/submit" method="POST" enctype="multipart/form-data" class="p-6 md:p-8">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">

                    <div class="mb-6">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Jawaban Teks (Esai)</label>
                        <textarea name="answer_text" rows="5" ${isLocked ? 'disabled' : ''} placeholder="Ketik jawabanmu di sini jika guru memintamu menjawab langsung..." class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:border-purple-500 focus:ring-2 focus:ring-purple-200 outline-none transition">${prevText}</textarea>
                    </div>

                    ${prevFile ? `<div class="mb-4 p-3 bg-gray-50 rounded-xl border border-gray-200 text-sm">File jawaban terkumpul: <a href="${escapeHtml(prevFile)}" target="_blank" class="text-blue-600 font-bold underline">Lihat File</a></div>` : ''}

                    ${!isLocked ? `
                    <div class="mb-8">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Atau Upload File Jawaban (Foto / PDF / Word)</label>
                        <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:bg-gray-50 transition cursor-pointer">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-3"></i>
                            <input type="file" name="answer_file" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100 mx-auto">
                            <p class="text-xs text-gray-400 mt-2">Maksimal ukuran file: 250MB.</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end border-t border-gray-100 pt-6">
                        <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-purple-500/30 transition transform hover:-translate-y-0.5 flex items-center">
                            ${existingSubmission ? 'Perbarui Jawaban' : 'Kirim Jawaban Sekarang'} <i class="fas fa-paper-plane ml-2"></i>
                        </button>
                    </div>` : `<div class="p-4 bg-gray-100 text-gray-500 rounded-xl font-bold text-center">Tugas sudah dinilai dan tidak dapat diubah lagi.</div>`}
                </form>
            </div>`;
        }

        body.innerHTML = htmlString;

        if (effectiveType === 'document' && hasPdf) {
            currentPdfStreamUrl = pdfStreamUrl || mediaUrl;
            initPdfJsViewer(currentPdfStreamUrl);
        }

        // SENSOR LEARNING TRAIL (REKAM JEJAK)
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

    async function initPdfJsViewer(url) {
        const container = document.getElementById('pdf-pages-container');
        const loadingWrap = document.getElementById('pdf-loading-bar-wrap');
        const loadingText = document.getElementById('pdf-loading-text');
        const loadingPct = document.getElementById('pdf-loading-pct');
        const loadingBar = document.getElementById('pdf-loading-bar');

        if (typeof pdfjsLib === 'undefined') {
            renderNativePdfFallback(url);
            return;
        }

        try {
            currentPdfTask = pdfjsLib.getDocument({
                url: url,
                rangeChunkSize: 262144, // 256 KB per byte-range chunk untuk PDF > 25 MB
                disableAutoFetch: true,
                disableStream: false,
            });

            currentPdfTask.onProgress = function (progress) {
                if (progress && progress.total > 0) {
                    const pct = Math.min(100, Math.round((progress.loaded / progress.total) * 100));
                    loadingBar.style.width = pct + '%';
                    loadingPct.textContent = pct + '%';
                    const loadedMb = (progress.loaded / (1024 * 1024)).toFixed(1);
                    const totalMb = (progress.total / (1024 * 1024)).toFixed(1);
                    loadingText.innerHTML = `<i class="fas fa-spinner fa-spin mr-1.5"></i> Memuat data PDF (${loadedMb} / ${totalMb} MB)...`;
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
            console.error('PDF.js error:', err);
            if (loadingWrap) loadingWrap.classList.add('hidden');
            renderNativePdfFallback(url, 'Mode streaming PDF.js dialihkan ke penampil browser standar.');
        }
    }

    function renderNativePdfFallback(url, note = '') {
        const stage = document.getElementById('pdf-stage');
        if (!stage) return;
        stage.className = 'flex-1 bg-white flex flex-col min-h-0 p-0';
        stage.innerHTML = `
            <div class="bg-amber-50 text-amber-900 text-xs px-4 py-2.5 border-b border-amber-200 flex flex-wrap items-center justify-between gap-2">
                <span>${escapeHtml(note || 'Gunakan tombol di kanan jika pratinjau PDF tidak muncul di browser Anda.')}</span>
                <div class="flex items-center space-x-2">
                    <a href="${escapeHtml(url)}" target="_blank" class="px-3 py-1.5 rounded-lg bg-[#1C3B70] text-white font-bold">Buka Tab Baru</a>
                    <a href="${escapeHtml(url)}" download class="px-3 py-1.5 rounded-lg bg-[#43A1D5] text-white font-bold">Unduh PDF</a>
                </div>
            </div>
            <iframe src="${escapeHtml(url)}" class="w-full flex-1 border-0 min-h-[75vh]" title="PDF Viewer"></iframe>
        `;
    }

    async function computeEffectiveScale(pageObj) {
        const stage = document.getElementById('pdf-stage');
        const unscaledViewport = pageObj.getViewport({ scale: 1.0 });
        const availableWidth = Math.max(280, (stage ? stage.clientWidth : 800) - 40);
        const availableHeight = Math.max(320, (stage ? stage.clientHeight : 600) - 40);

        if (pdfState.scaleMode === 'fit-width') {
            const fitScale = availableWidth / unscaledViewport.width;
            updateZoomLabel('Pas Lebar (' + Math.round(fitScale * 100) + '%)');
            return fitScale;
        }
        if (pdfState.scaleMode === 'fit-page') {
            const fitScale = Math.min(availableWidth / unscaledViewport.width, availableHeight / unscaledViewport.height);
            updateZoomLabel('1 Layar (' + Math.round(fitScale * 100) + '%)');
            return fitScale;
        }
        updateZoomLabel(Math.round(pdfState.customScale * 100) + '%');
        return pdfState.customScale;
    }

    function updateZoomLabel(text) {
        const lbl = document.getElementById('pdf-zoom-label');
        if (lbl) lbl.textContent = text;
    }

    async function buildPdfStage() {
        if (!currentPdfDoc) return;
        const container = document.getElementById('pdf-pages-container');
        const stage = document.getElementById('pdf-stage');
        if (!container || !stage) return;

        if (pdfState.observer) {
            pdfState.observer.disconnect();
            pdfState.observer = null;
        }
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

        // Mode Gulir (Continuous): buat slot ringan dulu & render lazy memakai IntersectionObserver
        for (let pageNum = 1; pageNum <= pdfState.numPages; pageNum++) {
            const slot = createPageSlot(pageNum, baseViewport.width, baseViewport.height);
            container.appendChild(slot);
        }

        pdfState.observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const pageNum = parseInt(entry.target.dataset.page, 10);
                    renderSinglePdfPage(pageNum, entry.target);
                    updateCurrentPageFromScroll();
                }
            });
        }, {
            root: stage,
            rootMargin: '800px 0px',
            threshold: 0.05
        });

        container.querySelectorAll('.pdf-page-slot').forEach(slot => pdfState.observer.observe(slot));
        stage.onscroll = () => updateCurrentPageFromScroll();
    }

    function createPageSlot(pageNum, estWidth, estHeight) {
        const slot = document.createElement('div');
        slot.className = 'pdf-page-slot';
        slot.id = 'pdf-slot-' + pageNum;
        slot.dataset.page = pageNum;
        slot.style.width = Math.floor(estWidth) + 'px';
        slot.style.minHeight = Math.floor(estHeight) + 'px';
        slot.innerHTML = `<div class="pdf-page-placeholder p-8"><i class="fas fa-spinner fa-spin mr-2"></i> Halaman ${pageNum}</div>`;
        return slot;
    }

    async function renderSinglePdfPage(pageNum, slot) {
        if (!currentPdfDoc || !slot) return;
        if (pdfState.renderingPages.has(pageNum)) return;

        pdfState.renderingPages.add(pageNum);
        try {
            const page = await currentPdfDoc.getPage(pageNum);
            const scale = await computeEffectiveScale(page);

            if (pdfState.renderedScales.get(pageNum) === scale && slot.querySelector('canvas')) {
                return;
            }

            const viewport = page.getViewport({ scale });
            const dpr = Math.min(window.devicePixelRatio || 1, 2.5);

            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = Math.floor(viewport.width * dpr);
            canvas.height = Math.floor(viewport.height * dpr);
            canvas.style.width = Math.floor(viewport.width) + 'px';
            canvas.style.height = Math.floor(viewport.height) + 'px';

            slot.style.width = Math.floor(viewport.width) + 'px';
            slot.style.minHeight = Math.floor(viewport.height) + 'px';

            const renderContext = {
                canvasContext: ctx,
                viewport: viewport,
                transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null,
            };

            await page.render(renderContext).promise;
            slot.innerHTML = '';
            slot.appendChild(canvas);
            pdfState.renderedScales.set(pageNum, scale);
        } catch (err) {
            console.error('Render page error:', pageNum, err);
        } finally {
            pdfState.renderingPages.delete(pageNum);
        }
    }

    function updateCurrentPageFromScroll() {
        const stage = document.getElementById('pdf-stage');
        if (!stage || pdfState.viewMode !== 'continuous') return;
        const stageRect = stage.getBoundingClientRect();
        const midY = stageRect.top + stageRect.height * 0.35;
        let closestPage = pdfState.page;
        let minDist = Infinity;

        document.querySelectorAll('.pdf-page-slot').forEach(slot => {
            const rect = slot.getBoundingClientRect();
            const dist = Math.abs(rect.top - midY);
            if (rect.bottom > stageRect.top && rect.top < stageRect.bottom && dist < minDist) {
                minDist = dist;
                closestPage = parseInt(slot.dataset.page, 10);
            }
        });

        pdfState.page = closestPage;
        const input = document.getElementById('pdf-page-input');
        if (input && document.activeElement !== input) {
            input.value = closestPage;
        }
    }

    async function rerenderActivePdf() {
        if (!currentPdfDoc) return;
        await buildPdfStage();
        if (pdfState.viewMode === 'continuous') {
            const slot = document.getElementById('pdf-slot-' + pdfState.page);
            if (slot) slot.scrollIntoView({ block: 'start' });
        }
    }

    function setPdfScaleMode(mode) {
        pdfState.scaleMode = mode;
        rerenderActivePdf();
    }

    async function zoomInPdf() {
        if (!currentPdfDoc) return;
        if (pdfState.scaleMode !== 'custom') {
            const firstPage = await currentPdfDoc.getPage(1);
            pdfState.customScale = await computeEffectiveScale(firstPage);
            pdfState.scaleMode = 'custom';
        }
        pdfState.customScale = Math.min(3.0, +(pdfState.customScale + 0.25).toFixed(2));
        rerenderActivePdf();
    }

    async function zoomOutPdf() {
        if (!currentPdfDoc) return;
        if (pdfState.scaleMode !== 'custom') {
            const firstPage = await currentPdfDoc.getPage(1);
            pdfState.customScale = await computeEffectiveScale(firstPage);
            pdfState.scaleMode = 'custom';
        }
        pdfState.customScale = Math.max(0.5, +(pdfState.customScale - 0.25).toFixed(2));
        rerenderActivePdf();
    }

    function togglePdfViewMode() {
        pdfState.viewMode = pdfState.viewMode === 'continuous' ? 'single' : 'continuous';
        const lbl = document.getElementById('view-mode-label');
        if (lbl) lbl.textContent = pdfState.viewMode === 'continuous' ? 'Mode: Gulir' : 'Mode: 1 Hal';
        rerenderActivePdf();
    }

    function jumpToPdfPage(val) {
        let p = parseInt(val, 10);
        if (isNaN(p) || p < 1) p = 1;
        if (p > pdfState.numPages) p = pdfState.numPages;
        pdfState.page = p;
        document.getElementById('pdf-page-input').value = p;

        if (pdfState.viewMode === 'single') {
            buildPdfStage();
        } else {
            const slot = document.getElementById('pdf-slot-' + p);
            if (slot) slot.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function prevPdfPage() {
        if (pdfState.page > 1) jumpToPdfPage(pdfState.page - 1);
    }

    function nextPdfPage() {
        if (pdfState.page < pdfState.numPages) jumpToPdfPage(pdfState.page + 1);
    }

    let resizeTimer;
    window.addEventListener('resize', () => {
        if (!currentPdfDoc) return;
        if (pdfState.scaleMode === 'fit-width' || pdfState.scaleMode === 'fit-page') {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => rerenderActivePdf(), 250);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const initialLessonId = @json($initialLessonId ?? null);
        if (initialLessonId) {
            const btn = document.querySelector(`.lesson-nav-btn[data-id="${initialLessonId}"]`);
            if (btn) btn.click();
        }
    });
</script>
@endpush
@endsection
