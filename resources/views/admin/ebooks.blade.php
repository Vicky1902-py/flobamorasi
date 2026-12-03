@extends('layouts.app')

@section('title', 'Manajemen E-Book - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-7xl mx-auto">
    
    <div class="mb-8 flex justify-between items-end">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Pustaka E-Book</h2>
            <p class="text-gray-500 text-sm mt-1">Kelola pembuatan E-Book interaktif untuk bahan ajar siswa.</p>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 mr-3 text-2xl"></i>
        <div>
            <p class="text-red-700 font-bold text-sm">Proses Gagal:</p>
            <ul class="text-red-600 text-sm list-disc list-inside mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Form Buat E-Book (Kolom Kiri) -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-5 border-b border-gray-100 pb-3"><i class="fas fa-book-medical mr-2 text-[#43A1D5]"></i> Buat E-Book Baru</h3>
                
                <form action="{{ route('ebooks.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Judul E-Book</label>
                        <input type="text" name="title" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-[#43A1D5] focus:ring-2 focus:ring-[#43A1D5]/20 outline-none transition">
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Mata Pelajaran</label>
                        <select name="subject_id" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-white focus:border-[#43A1D5] outline-none">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Penulis / Guru</label>
                        <select name="teacher_id" required class="w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-white focus:border-[#43A1D5] outline-none">
                            <option value="">-- Pilih Guru --</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Status Terbit</label>
                        <select name="status" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 bg-white focus:border-[#43A1D5] outline-none">
                            <option value="draft">Draft (Sembunyikan)</option>
                            <option value="published">Published (Tampilkan)</option>
                        </select>
                    </div>

                    <!-- AREA UPLOAD COVER YANG DIPERJELAS -->
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Sampul (Cover / Dokumen)</label>
                        <label class="flex flex-col items-center justify-center w-full h-28 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer bg-gray-50 hover:bg-[#E5F3FA] hover:border-[#43A1D5] transition group">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 group-hover:text-[#43A1D5] mb-2 transition"></i>
                                <p class="text-sm text-gray-500 font-medium">Klik untuk pilih file</p>
                            </div>
                            <input type="file" name="cover_image" id="coverUpload" class="hidden" onchange="showFileName()">
                        </label>
                        <p id="fileNameDisplay" class="mt-2 text-xs font-bold text-[#43A1D5] hidden"><i class="fas fa-file-check mr-1"></i> File siap diupload</p>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Singkat</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-[#43A1D5] outline-none transition"></textarea>
                    </div>

                    <button type="submit" class="w-full bg-[#1C3B70] hover:bg-blue-900 text-white font-bold py-3 px-4 rounded-xl shadow-md transition transform hover:-translate-y-0.5">
                        Simpan E-Book
                    </button>
                </form>
            </div>
        </div>

        <!-- Daftar E-Book (Kolom Kanan) -->
        <div class="lg:col-span-2">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse($ebooks as $ebook)
                <!-- Card E-Book -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col hover:shadow-md transition">
                    <div class="h-40 bg-gray-100 relative">
                        @if($ebook->cover_image)
                            @if(preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $ebook->cover_image))
                                <img src="{{ asset($ebook->cover_image) }}" alt="Cover" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full bg-[#E5F3FA] flex items-center justify-center text-[#43A1D5] text-4xl flex-col">
                                    <i class="fas fa-file-alt mb-2"></i>
                                    <span class="text-xs font-bold text-gray-500 uppercase">Dokumen</span>
                                </div>
                            @endif
                        @else
                            <div class="w-full h-full bg-[#E5F3FA] flex items-center justify-center text-[#43A1D5] text-4xl">
                                <i class="fas fa-book-open"></i>
                            </div>
                        @endif
                        
                        <div class="absolute top-3 right-3 px-3 py-1 rounded-full text-xs font-bold 
                            {{ $ebook->status == 'published' ? 'bg-green-500 text-white' : 'bg-gray-500 text-white' }}">
                            {{ strtoupper($ebook->status) }}
                        </div>
                    </div>
                    
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="text-xs font-bold text-[#43A1D5] mb-1">{{ $ebook->subject->name ?? 'Mapel Tidak Diketahui' }}</div>
                        <h4 class="font-bold text-gray-800 text-lg mb-2 leading-tight">{{ $ebook->title }}</h4>
                        <p class="text-xs text-gray-500 mb-4 flex-1 line-clamp-2">{{ $ebook->description ?? 'Tidak ada deskripsi.' }}</p>
                        
                        <div class="flex items-center justify-between pt-4 border-t border-gray-50 mt-auto">
                            <div class="flex items-center space-x-2">
                                <div class="w-6 h-6 rounded-full bg-gray-200 text-xs flex items-center justify-center font-bold text-gray-600">
                                    {{ substr($ebook->teacher->name ?? 'G', 0, 1) }}
                                </div>
                                <span class="text-xs text-gray-500">{{ $ebook->teacher->name ?? 'Guru Hapus' }}</span>
                            </div>
                            
                            <!-- KUMPULAN TOMBOL AKSI -->
                            <div class="flex space-x-2">
                                <!-- TOMBOL BACA -->
                                <a href="{{ route('ebooks.show', $ebook->id) }}" class="w-8 h-8 rounded-lg bg-green-50 text-green-600 hover:bg-green-600 hover:text-white transition flex items-center justify-center shadow-sm" title="Baca / Preview E-Book">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <!-- TOMBOL EDIT INFO / TERBITKAN -->
                                <button type="button"
                                    data-id="{{ $ebook->id }}"
                                    data-title="{{ $ebook->title }}"
                                    data-subject="{{ $ebook->subject_id }}"
                                    data-teacher="{{ $ebook->teacher_id }}"
                                    data-status="{{ $ebook->status }}"
                                    data-description="{{ $ebook->description }}"
                                    onclick="openEditEbookModal(this)"
                                    class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white transition flex items-center justify-center shadow-sm" title="Edit Info / Ubah Status Terbit">
                                    <i class="fas fa-sliders-h"></i>
                                </button>
                                <!-- TOMBOL BUILDER -->
                                <a href="{{ route('ebooks.builder', $ebook->id) }}" class="w-8 h-8 rounded-lg bg-[#E5F3FA] text-[#43A1D5] hover:bg-[#43A1D5] hover:text-white transition flex items-center justify-center shadow-sm" title="Kelola Bab & Materi">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <!-- TOMBOL HAPUS -->
                                <form action="{{ route('ebooks.destroy', $ebook->id) }}" method="POST" onsubmit="return confirm('Hapus E-Book ini beserta seluruh materinya?');">
                                    @csrf @method('DELETE')
                                    <button class="w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition flex items-center justify-center" title="Hapus Buku">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-span-2 bg-white rounded-2xl border border-gray-100 border-dashed p-10 flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center text-gray-400 text-2xl mb-4">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h4 class="font-bold text-gray-700">Belum Ada E-Book</h4>
                    <p class="text-sm text-gray-400 mt-1">Mulai buat E-Book sejarah lokal pertama Anda menggunakan form di sebelah kiri.</p>
                </div>
                @endforelse
            </div>
        </div>
        
    </div>
</div>

<!-- Modal Edit E-Book -->
<div id="edit-ebook-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800">Edit Info &amp; Status E-Book</h3>
            <button type="button" onclick="closeEditEbookModal()" class="text-gray-400 hover:text-red-500"><i class="fas fa-times"></i></button>
        </div>
        <form id="edit-ebook-form" action="" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Judul E-Book</label>
                <input type="text" name="title" id="edit-ebook-title" required class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-[#43A1D5]">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Mata Pelajaran</label>
                    <select name="subject_id" id="edit-ebook-subject" required class="w-full px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-sm outline-none">
                        @foreach($subjects as $sub)<option value="{{ $sub->id }}">{{ $sub->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Penulis / Guru</label>
                    <select name="teacher_id" id="edit-ebook-teacher" required class="w-full px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-sm outline-none">
                        @foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Status Terbit</label>
                <select name="status" id="edit-ebook-status" required class="w-full px-3.5 py-2 rounded-lg border border-gray-200 bg-white text-sm outline-none">
                    <option value="draft">Draft (Sembunyikan)</option>
                    <option value="published">Published (Tampilkan ke Siswa)</option>
                    <option value="archived">Archived (Arsip)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Ganti Sampul / Cover (Opsional)</label>
                <input type="file" name="cover_image" class="w-full text-xs text-gray-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi</label>
                <textarea name="description" id="edit-ebook-desc" rows="3" class="w-full px-3.5 py-2 rounded-lg border border-gray-200 text-sm outline-none"></textarea>
            </div>
            <div class="pt-3 border-t border-gray-100 flex justify-end space-x-2">
                <button type="button" onclick="closeEditEbookModal()" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-600 text-sm font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#1C3B70] text-white text-sm font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function showFileName() {
        const input = document.getElementById('coverUpload');
        const display = document.getElementById('fileNameDisplay');
        if (input.files && input.files[0]) {
            display.innerHTML = '<i class="fas fa-file-check mr-1"></i> File dipilih: ' + input.files[0].name;
            display.classList.remove('hidden');
        }
    }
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