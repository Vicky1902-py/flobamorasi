@extends('layouts.app')

@section('title', 'Tentang & Tim Pengembang - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
@php
    $canManage = auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin');
@endphp

<div class="max-w-6xl mx-auto space-y-8">

    <!-- Header Tentang Produk LMS -->
    <div class="bg-gradient-to-r from-[#1C3B70] via-[#265494] to-[#43A1D5] rounded-3xl p-8 md:p-10 text-white shadow-xl relative overflow-hidden">
        <div class="absolute -right-8 -bottom-10 opacity-10 pointer-events-none">
            <i class="fas fa-book-reader text-[14rem]"></i>
        </div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="max-w-2xl">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/15 border border-white/25 text-xs font-bold tracking-wider uppercase mb-4">
                    <i class="fas fa-info-circle mr-2"></i> Tentang Produk LMS
                </span>
                <h1 class="text-3xl md:text-4xl font-extrabold mb-3">{{ $settings['app_name'] ?? 'Flobamorasi LMS' }}</h1>
                <p class="text-blue-100 text-sm md:text-base leading-relaxed">
                    {{ $settings['app_description'] ?? 'LMS E-Book Interaktif Sejarah Lokal Kota Kupang' }}.
                    Dirancang untuk menghadirkan pembelajaran sejarah yang kontekstual, interaktif, dan kolaboratif antara guru dan siswa melalui e-book digital, penugasan LKS, serta diskusi real-time.
                </p>
            </div>
            @if(isset($global_theme) && $global_theme->logo_path)
                <div class="bg-white/95 rounded-2xl p-4 shadow-lg shrink-0 self-start md:self-center">
                    <img src="{{ asset($global_theme->logo_path) }}" alt="Logo Flobamorasi" class="h-16 object-contain">
                </div>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-xl shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium text-sm">{{ session('success') }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 mr-3 text-xl"></i>
        <div>
            <p class="text-red-700 font-bold text-sm">Gagal Menyimpan:</p>
            <ul class="text-red-600 text-xs list-disc list-inside mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <!-- Seksi Profil Tim Pengembang -->
    <div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-users text-[#43A1D5] mr-3"></i> Profil Tim Pengembang
                </h2>
                <p class="text-sm text-gray-500 mt-1">Orang-orang yang mengambil bagian dalam perancangan, penyusunan materi, dan pengembangan produk LMS.</p>
            </div>

            @if($canManage)
            <button type="button" onclick="openAddDevModal()" class="inline-flex items-center px-5 py-2.5 bg-[#1C3B70] hover:bg-[#43A1D5] text-white text-sm font-bold rounded-xl shadow-md transition shrink-0">
                <i class="fas fa-user-plus mr-2"></i> Tambah Anggota Tim
            </button>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($developers as $dev)
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden flex flex-col">
                <div class="h-24 bg-gradient-to-r from-[#1C3B70] to-[#43A1D5] relative">
                    @if($canManage && !empty($dev->id))
                    <div class="absolute top-3 right-3 flex space-x-1.5">
                        <button type="button"
                            data-id="{{ $dev->id }}"
                            data-name="{{ $dev->name }}"
                            data-role="{{ $dev->role_title }}"
                            data-institution="{{ $dev->institution }}"
                            data-bio="{{ $dev->bio }}"
                            data-contact="{{ $dev->contact_link }}"
                            data-order="{{ $dev->sort_order ?? 1 }}"
                            onclick="openEditDevModal(this)"
                            class="w-8 h-8 rounded-lg bg-white/20 hover:bg-white text-white hover:text-[#1C3B70] flex items-center justify-center transition text-xs"
                            title="Edit Profil">
                            <i class="fas fa-edit"></i>
                        </button>
                        @if($developers->count() > 1)
                        <form action="{{ route('about.destroy', $dev->id) }}" method="POST" onsubmit="return confirm('Hapus profil anggota tim ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-8 h-8 rounded-lg bg-white/20 hover:bg-red-500 text-white flex items-center justify-center transition text-xs" title="Hapus Profil">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                    @endif
                </div>

                <div class="px-6 pb-6 flex-1 flex flex-col -mt-12 relative z-10">
                    <!-- Foto atau Inisial -->
                    <div class="w-24 h-24 rounded-2xl border-4 border-white shadow-md overflow-hidden bg-white mb-4 flex items-center justify-center">
                        @if(!empty($dev->photo_path))
                            <img src="{{ asset($dev->photo_path) }}" alt="{{ $dev->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-[#E5F3FA] to-blue-100 text-[#1C3B70] flex items-center justify-center text-2xl font-extrabold">
                                {{ strtoupper(substr($dev->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>

                    <span class="inline-block self-start px-3 py-1 rounded-full bg-[#E5F3FA] text-[#1C3B70] text-xs font-bold mb-2">
                        {{ $dev->role_title }}
                    </span>

                    <h3 class="text-xl font-bold text-gray-800 leading-snug">{{ $dev->name }}</h3>

                    @if(!empty($dev->institution))
                        <p class="text-xs font-semibold text-[#43A1D5] mt-1 mb-3">
                            <i class="fas fa-university mr-1"></i> {{ $dev->institution }}
                        </p>
                    @endif

                    @if(!empty($dev->bio))
                        <p class="text-sm text-gray-600 leading-relaxed flex-1 mt-1">{{ $dev->bio }}</p>
                    @endif

                    @if(!empty($dev->contact_link))
                        <div class="pt-4 mt-4 border-t border-gray-100">
                            <a href="{{ $dev->contact_link }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center text-xs font-bold text-[#43A1D5] hover:text-[#1C3B70] transition">
                                <i class="fas fa-link mr-1.5"></i> Hubungi / Tautan Profil
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Ringkasan Fitur Platform -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-8">
        <h3 class="text-lg font-bold text-gray-800 mb-5"><i class="fas fa-layer-group text-[#43A1D5] mr-2"></i> Fitur Utama Ekosistem Flobamorasi LMS</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-10 h-10 rounded-lg bg-[#E5F3FA] text-[#43A1D5] flex items-center justify-center mb-3"><i class="fas fa-book-open"></i></div>
                <h4 class="font-bold text-gray-800 text-sm mb-1">E-Book Interaktif</h4>
                <p class="text-xs text-gray-500">Mendukung modul teks, video edukasi, dan PDF berukuran besar dengan ruang baca penuh.</p>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center mb-3"><i class="fas fa-tasks"></i></div>
                <h4 class="font-bold text-gray-800 text-sm mb-1">Penugasan LKS</h4>
                <p class="text-xs text-gray-500">Pengumpulan tugas mandiri dan umpan balik penilaian langsung oleh guru.</p>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-10 h-10 rounded-lg bg-green-50 text-green-600 flex items-center justify-center mb-3"><i class="fas fa-comments"></i></div>
                <h4 class="font-bold text-gray-800 text-sm mb-1">Live Chat & Diskusi</h4>
                <p class="text-xs text-gray-500">Forum diskusi kelas dan pesan pribadi real-time lengkap dengan notifikasi perangkat.</p>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                <div class="w-10 h-10 rounded-lg bg-orange-50 text-orange-500 flex items-center justify-center mb-3"><i class="fas fa-route"></i></div>
                <h4 class="font-bold text-gray-800 text-sm mb-1">Jejak Belajar</h4>
                <p class="text-xs text-gray-500">Pemantauan progres membaca materi siswa untuk mendukung model Flipped Classroom.</p>
            </div>
        </div>
    </div>

</div>

@if($canManage)
<!-- MODAL TAMBAH / EDIT ANGGOTA TIM PENGEMBANG -->
<div id="dev-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
            <h3 id="dev-modal-title" class="text-lg font-bold text-gray-800">Tambah Anggota Tim Pengembang</h3>
            <button type="button" onclick="closeDevModal()" class="text-gray-400 hover:text-red-500 text-lg">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="dev-modal-form" action="{{ route('about.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
            @csrf
            <input type="hidden" name="_method" id="dev-method-input" value="POST">

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap (beserta gelar jika ada)</label>
                <input type="text" name="name" id="dev-input-name" required placeholder="Contoh: Novri Sulyintho Benu" class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Peran / Kontribusi</label>
                    <input type="text" name="role_title" id="dev-input-role" required placeholder="Contoh: Dosen Pembimbing / Validator / Programmer" class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Urutan Tampil</label>
                    <input type="number" name="sort_order" id="dev-input-order" value="{{ $developers->count() + 1 }}" min="1" class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Institusi / Afiliasi (Opsional)</label>
                <input type="text" name="institution" id="dev-input-institution" placeholder="Contoh: Program Studi Pendidikan Sejarah / Sekolah" class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Kontribusi / Bio Singkat</label>
                <textarea name="bio" id="dev-input-bio" rows="3" placeholder="Jelaskan peran atau kontribusi dalam pengembangan produk LMS..." class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Tautan Kontak / Profil (Opsional)</label>
                <input type="text" name="contact_link" id="dev-input-contact" placeholder="https://wa.me/62... atau mailto:..." class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-sm focus:border-[#43A1D5] outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Foto Profil (Opsional, JPG/PNG/WEBP max 5 MB)</label>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#43A1D5]">
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end space-x-3">
                <button type="button" onclick="closeDevModal()" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-600 text-sm font-bold hover:bg-gray-200 transition">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#1C3B70] hover:bg-[#43A1D5] text-white text-sm font-bold transition shadow-md">Simpan Profil</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
    function openAddDevModal() {
        document.getElementById('dev-modal-title').textContent = 'Tambah Anggota Tim Pengembang';
        document.getElementById('dev-modal-form').action = '{{ route("about.store") }}';
        document.getElementById('dev-method-input').value = 'POST';
        document.getElementById('dev-input-name').value = '';
        document.getElementById('dev-input-role').value = '';
        document.getElementById('dev-input-institution').value = '';
        document.getElementById('dev-input-bio').value = '';
        document.getElementById('dev-input-contact').value = '';
        document.getElementById('dev-input-order').value = '{{ $developers->count() + 1 }}';
        document.getElementById('dev-modal').classList.remove('hidden');
    }

    function openEditDevModal(btn) {
        const id = btn.dataset.id;
        document.getElementById('dev-modal-title').textContent = 'Edit Profil Pengembang';
        document.getElementById('dev-modal-form').action = `/about/developers/${id}`;
        document.getElementById('dev-method-input').value = 'PUT';
        document.getElementById('dev-input-name').value = btn.dataset.name || '';
        document.getElementById('dev-input-role').value = btn.dataset.role || '';
        document.getElementById('dev-input-institution').value = btn.dataset.institution || '';
        document.getElementById('dev-input-bio').value = btn.dataset.bio || '';
        document.getElementById('dev-input-contact').value = btn.dataset.contact || '';
        document.getElementById('dev-input-order').value = btn.dataset.order || '1';
        document.getElementById('dev-modal').classList.remove('hidden');
    }

    function closeDevModal() {
        document.getElementById('dev-modal').classList.add('hidden');
    }
</script>
@endpush
@endsection
