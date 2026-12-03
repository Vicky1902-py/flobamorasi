@extends('layouts.app')

@section('title', 'Pustaka E-Book - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="p-4 space-y-4">
    <div class="flex items-center justify-between gap-2">
        <div>
            <h2 class="text-xl font-extrabold text-gray-800">Pustaka E-Book</h2>
            <p class="text-xs text-gray-500">Kelola bahan ajar interaktif</p>
        </div>
        <button type="button" onclick="document.getElementById('mobile-create-ebook').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-[#1C3B70] text-white text-xs font-bold shadow-sm shrink-0">
            <i class="fas fa-plus mr-1"></i> Buat Baru
        </button>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="bg-red-50 border border-red-200 p-3 rounded-2xl text-xs text-red-700 font-semibold">{{ $errors->first() }}</div>
    @endif

    <!-- Form Buat E-Book (Collapsible) -->
    <div id="mobile-create-ebook" class="hidden bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
        <h3 class="text-sm font-extrabold text-gray-800 mb-3 pb-2 border-b border-gray-100">Buat E-Book Baru</h3>
        <form action="{{ route('ebooks.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Judul E-Book</label>
                <input type="text" name="title" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Mapel</label>
                    <select name="subject_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                        <option value="">-- Pilih --</option>
                        @foreach($subjects as $sub)<option value="{{ $sub->id }}">{{ $sub->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Penulis / Guru</label>
                <select name="teacher_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    <option value="">-- Pilih Guru --</option>
                    @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sampul Cover</label>
                <input type="file" name="cover_image" class="w-full text-xs text-gray-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi</label>
                <textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-gray-200 text-xs outline-none"></textarea>
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-[#43A1D5] text-white font-bold text-xs shadow-sm">Simpan &amp; Kelola Materi</button>
        </form>
    </div>

    <!-- Grid Kartu E-Book -->
    <div class="grid grid-cols-1 gap-3.5">
        @forelse($ebooks as $ebook)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden flex">
                <div class="w-24 bg-gray-100 shrink-0 relative">
                    @if($ebook->cover_image && preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $ebook->cover_image))
                        <img src="{{ asset($ebook->cover_image) }}" alt="Cover" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full bg-[#E5F3FA] text-[#43A1D5] flex items-center justify-center text-2xl">
                            <i class="fas fa-book-open"></i>
                        </div>
                    @endif
                </div>
                <div class="p-3.5 flex-1 min-w-0 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-[10px] font-bold text-[#43A1D5] truncate">{{ $ebook->subject->name ?? 'Mapel' }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold {{ $ebook->status === 'published' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ strtoupper($ebook->status) }}</span>
                        </div>
                        <h4 class="text-sm font-extrabold text-gray-800 line-clamp-2">{{ $ebook->title }}</h4>
                        <p class="text-[11px] text-gray-400 mt-0.5">{{ $ebook->teacher->name ?? 'Guru' }}</p>
                    </div>
                    <div class="flex items-center justify-end space-x-1.5 pt-2.5 mt-2 border-t border-gray-50">
                        <a href="{{ route('ebooks.show', $ebook->id) }}" class="px-2.5 py-1.5 rounded-lg bg-green-50 text-green-700 text-[11px] font-bold"><i class="fas fa-eye mr-1"></i>Baca</a>
                        <button type="button"
                            data-id="{{ $ebook->id }}"
                            data-title="{{ $ebook->title }}"
                            data-subject="{{ $ebook->subject_id }}"
                            data-teacher="{{ $ebook->teacher_id }}"
                            data-status="{{ $ebook->status }}"
                            data-description="{{ $ebook->description }}"
                            onclick="openEditEbookModal(this)"
                            class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-700 text-[11px] font-bold"><i class="fas fa-sliders-h mr-1"></i>Info</button>
                        <a href="{{ route('ebooks.builder', $ebook->id) }}" class="px-2.5 py-1.5 rounded-lg bg-[#E5F3FA] text-[#1C3B70] text-[11px] font-bold"><i class="fas fa-edit mr-1"></i>Materi</a>
                        <form action="{{ route('ebooks.destroy', $ebook->id) }}" method="POST" onsubmit="return confirm('Hapus E-Book ini?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-2 py-1.5 rounded-lg bg-red-50 text-red-500 text-[11px]"><i class="fas fa-trash-alt"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-8 text-center text-xs text-gray-400 border border-dashed border-gray-200">Belum ada E-Book.</div>
        @endforelse
    </div>
</div>

<!-- Bottom Sheet Edit Info E-Book -->
<div id="edit-ebook-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end justify-center">
    <div class="bg-white w-full max-w-lg rounded-t-3xl shadow-2xl overflow-hidden max-h-[85vh] flex flex-col">
        <div class="w-12 h-1.5 bg-gray-200 rounded-full mx-auto mt-3 mb-1"></div>
        <div class="px-5 py-3 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-sm font-extrabold text-gray-800">Edit Info &amp; Status E-Book</h3>
            <button type="button" onclick="closeEditEbookModal()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form id="edit-ebook-form" action="" method="POST" enctype="multipart/form-data" class="p-5 space-y-3 overflow-y-auto">
            @csrf @method('PUT')
            <input type="text" name="title" id="edit-ebook-title" required placeholder="Judul E-Book" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            <div class="grid grid-cols-2 gap-2">
                <select name="subject_id" id="edit-ebook-subject" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    @foreach($subjects as $sub)<option value="{{ $sub->id }}">{{ $sub->name }}</option>@endforeach
                </select>
                <select name="status" id="edit-ebook-status" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="archived">Archived</option>
                </select>
            </div>
            <select name="teacher_id" id="edit-ebook-teacher" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white text-xs outline-none">
                @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach
            </select>
            <input type="file" name="cover_image" class="w-full text-xs text-gray-500">
            <textarea name="description" id="edit-ebook-desc" rows="2" placeholder="Deskripsi singkat" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none"></textarea>
            <button type="submit" class="w-full py-3 rounded-xl bg-[#1C3B70] text-white font-bold text-xs shadow-sm">Simpan Perubahan</button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openEditEbookModal(btn) {
        document.getElementById('edit-ebook-form').action = `/ebooks/${btn.dataset.id}`;
        document.getElementById('edit-ebook-title').value = btn.dataset.title || '';
        document.getElementById('edit-ebook-subject').value = btn.dataset.subject || '';
        document.getElementById('edit-ebook-teacher').value = btn.dataset.teacher || '';
        document.getElementById('edit-ebook-status').value = btn.dataset.status || 'draft';
        document.getElementById('edit-ebook-desc').value = btn.dataset.description || '';
        document.getElementById('edit-ebook-modal').classList.remove('hidden');
    }
    function closeEditEbookModal() {
        document.getElementById('edit-ebook-modal').classList.add('hidden');
    }
</script>
@endpush
@endsection
