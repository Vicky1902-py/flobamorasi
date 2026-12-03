@extends('layouts.app')

@section('title', 'Pengaturan Sistem - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="p-4 space-y-4">
    <div>
        <h2 class="text-xl font-extrabold text-gray-800">Pengaturan Sistem</h2>
        <p class="text-xs text-gray-500">Identitas visual &amp; konten landing page</p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 p-3 rounded-2xl text-xs text-green-700 font-semibold">{{ session('success') }}</div>
    @endif

    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#1C3B70]">Identitas &amp; Warna</h3>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Aplikasi LMS</label>
                <input type="text" name="app_name" value="{{ $settings['app_name'] ?? 'Flobamorasi' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Singkat LMS</label>
                <textarea name="app_description" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">{{ $settings['app_description'] ?? '' }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Email Kontak</label>
                    <input type="email" name="contact_email" value="{{ $settings['contact_email'] ?? '' }}" placeholder="admin@sekolah.sch.id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Telepon / WA</label>
                    <input type="text" name="contact_phone" value="{{ $settings['contact_phone'] ?? '' }}" placeholder="08..." class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Warna Utama</label>
                <div class="flex items-center space-x-2.5">
                    <input type="color" name="primary_color" value="{{ $theme->primary_color ?? '#0ea5e9' }}" oninput="document.getElementById('mobile_primary_color_hex').value = this.value" class="h-10 w-16 rounded border border-gray-200">
                    <input type="text" id="mobile_primary_color_hex" value="{{ $theme->primary_color ?? '#0ea5e9' }}" readonly class="flex-1 px-3 py-2 rounded-xl border border-gray-200 bg-gray-50 text-xs text-gray-500">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#1C3B70]">Aset Visual</h3>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Logo Baru</label>
                <input type="file" name="logo" accept="image/*" class="w-full text-xs text-gray-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Favicon Browser (.ico / .png)</label>
                <input type="file" name="favicon" accept=".ico,image/png,image/svg+xml,image/webp" class="w-full text-xs text-gray-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Ilustrasi Halaman Login</label>
                <input type="file" name="login_illustration" accept="image/*" class="w-full text-xs text-gray-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Hero Image Utama</label>
                <input type="file" name="hero_image" accept="image/*" class="w-full text-xs text-gray-500">
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#1C3B70]">Konten Landing Page</h3>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Badge Hero</label>
                <input type="text" name="hero_badge" value="{{ $settings['hero_badge'] ?? 'Inovasi Pembelajaran Digital' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Judul Utama</label>
                <input type="text" name="hero_title" value="{{ $settings['hero_title'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sub-Judul</label>
                <textarea name="hero_subtitle" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">{{ $settings['hero_subtitle'] ?? '' }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Judul Tentang</label>
                <input type="text" name="about_title" value="{{ $settings['about_title'] ?? 'Kenapa Memilih Flobamorasi?' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">URL Video YouTube</label>
                <input type="url" name="about_video_url" value="{{ $settings['about_video_url'] ?? '' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Teks Penjelasan LMS</label>
                <textarea name="about_description" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">{{ $settings['about_description'] ?? '' }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nama Pengembang (Design &amp; Developed by)</label>
                <input type="text" name="developer_name" value="{{ $settings['developer_name'] ?? 'Novri Sulyintho Benu' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nomor WA Pengembang</label>
                <input type="text" name="developer_wa" value="{{ $settings['developer_wa'] ?? '6282146731290' }}" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs outline-none">
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#1C3B70] to-[#43A1D5] text-white font-extrabold text-sm shadow-md">
            <i class="fas fa-save mr-1.5"></i> Simpan Perubahan
        </button>
    </form>
</div>
@endsection
