@extends('layouts.app')

@section('title', 'About & Pengembang - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
@php
    $canManage = auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin');
@endphp

<div class="p-4 space-y-5">
    <!-- Hero Produk LMS -->
    <div class="bg-gradient-to-br from-[#1C3B70] to-[#43A1D5] rounded-3xl p-5 text-white shadow-md">
        <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-white/25 text-[10px] font-bold uppercase tracking-wider">Tentang LMS</span>
        <h1 class="text-xl font-extrabold mt-2">{{ $settings['app_name'] ?? 'Flobamorasi LMS' }}</h1>
        <p class="text-xs text-blue-100 mt-1.5 leading-relaxed">
            {{ $settings['app_description'] ?? 'LMS E-Book Interaktif Sejarah Lokal Kota Kupang' }}. Dirancang untuk pembelajaran interaktif, tugas LKS, dan diskusi real-time.
        </p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">
        <i class="fas fa-check-circle mr-1.5"></i> {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 p-3 rounded-2xl text-xs text-red-700 font-semibold">
        {{ $errors->first() }}
    </div>
    @endif

    <!-- Header Tim Pengembang -->
    <div class="flex items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-extrabold text-gray-800">Tim Pengembang LMS</h2>
            <p class="text-[11px] text-gray-500">Orang-orang di balik pengembangan produk</p>
        </div>
        @if($canManage)
        <button type="button" onclick="openAddDevModal()" class="px-3.5 py-2 rounded-xl bg-[#1C3B70] text-white text-xs font-bold shrink-0">
            <i class="fas fa-plus mr-1"></i> Tambah
        </button>
        @endif
    </div>

    <!-- Daftar Kartu Pengembang -->
    <div class="space-y-3.5">
        @foreach($developers as $dev)
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 flex items-start space-x-3.5 relative">
            <div class="w-16 h-16 rounded-2xl overflow-hidden bg-[#E5F3FA] text-[#1C3B70] flex items-center justify-center text-xl font-extrabold shrink-0">
                @if(!empty($dev->photo_path))
                    <img src="{{ asset($dev->photo_path) }}" alt="{{ $dev->name }}" class="w-full h-full object-cover">
                @else
                    {{ strtoupper(substr($dev->name, 0, 1)) }}
                @endif
            </div>

            <div class="flex-1 min-w-0">
                <span class="inline-block px-2 py-0.5 rounded-full bg-blue-50 text-[#1C3B70] text-[10px] font-bold mb-1">
                    {{ $dev->role_title }}
                </span>
                <h3 class="text-sm font-extrabold text-gray-800">{{ $dev->name }}</h3>
                @if(!empty($dev->institution))
                    <p class="text-[11px] font-semibold text-[#43A1D5] mt-0.5">{{ $dev->institution }}</p>
                @endif
                @if(!empty($dev->bio))
                    <p class="text-xs text-gray-600 mt-1.5 leading-relaxed">{{ $dev->bio }}</p>
                @endif

                <div class="flex items-center justify-between mt-3">
                    @if(!empty($dev->contact_link))
                        <a href="{{ $dev->contact_link }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-[#43A1D5]">
                            <i class="fas fa-link mr-1"></i> Profil / Kontak
                        </a>
                    @else
                        <span></span>
                    @endif

                    @if($canManage && !empty($dev->id))
                    <div class="flex space-x-2">
                        <button type="button"
                            data-id="{{ $dev->id }}"
                            data-name="{{ $dev->name }}"
                            data-role="{{ $dev->role_title }}"
                            data-institution="{{ $dev->institution }}"
                            data-bio="{{ $dev->bio }}"
                            data-contact="{{ $dev->contact_link }}"
                            data-order="{{ $dev->sort_order ?? 1 }}"
                            onclick="openEditDevModal(this)"
                            class="px-2.5 py-1 rounded-lg bg-gray-100 text-gray-700 text-[11px] font-bold">Edit</button>
                        @if($developers->count() > 1)
                        <form action="{{ route('about.destroy', $dev->id) }}" method="POST" onsubmit="return confirm('Hapus profil ini?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 text-red-600 text-[11px] font-bold">Hapus</button>
                        </form>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>

@if($canManage)
<!-- Bottom Sheet Modal Tambah/Edit Pengembang -->
<div id="dev-modal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end justify-center">
    <div class="bg-white w-full max-w-lg rounded-t-3xl shadow-2xl overflow-hidden max-h-[85vh] flex flex-col">
        <div class="w-12 h-1.5 bg-gray-200 rounded-full mx-auto mt-3 mb-1"></div>
        <div class="px-5 py-3 border-b border-gray-100 flex justify-between items-center">
            <h3 id="dev-modal-title" class="text-sm font-extrabold text-gray-800">Tambah Anggota Tim</h3>
            <button type="button" onclick="closeDevModal()" class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center"><i class="fas fa-times"></i></button>
        </div>
        <form id="dev-modal-form" action="{{ route('about.store') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-3 overflow-y-auto">
            @csrf
            <input type="hidden" name="_method" id="dev-method-input" value="POST">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" id="dev-input-name" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div class="col-span-2">
                    <label class="block text-xs font-bold text-gray-700 mb-1">Peran / Kontribusi</label>
                    <input type="text" name="role_title" id="dev-input-role" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Urutan</label>
                    <input type="number" name="sort_order" id="dev-input-order" value="{{ $developers->count() + 1 }}" min="1" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Institusi (Opsional)</label>
                <input type="text" name="institution" id="dev-input-institution" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Bio / Kontribusi</label>
                <textarea name="bio" id="dev-input-bio" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Tautan Kontak (Opsional)</label>
                <input type="text" name="contact_link" id="dev-input-contact" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Foto Profil (Opsional)</label>
                <input type="file" name="photo" accept="image/*" class="w-full text-xs text-gray-500">
            </div>
            <button type="submit" class="w-full py-3 rounded-xl bg-[#1C3B70] text-white font-bold text-xs shadow-md">Simpan Profil</button>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
    function openAddDevModal() {
        document.getElementById('dev-modal-title').textContent = 'Tambah Anggota Tim';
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
        document.getElementById('dev-modal-title').textContent = 'Edit Profil Pengembang';
        document.getElementById('dev-modal-form').action = `/about/developers/${btn.dataset.id}`;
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
