@extends('layouts.app')

@section('title', 'Pengaturan Sistem - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-4xl mx-auto">
    
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-800">Pengaturan Sistem & Tampilan</h2>
        <p class="text-gray-500 text-sm mt-1">Kelola identitas visual dan konfigurasi global LMS Anda di sini.</p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-r-lg shadow-sm">
        <div class="flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
            <p class="text-green-700 font-medium">{{ session('success') }}</p>
        </div>
    </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Ingat: enctype="multipart/form-data" wajib ada untuk upload file -->
        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" class="p-8">
            @csrf
            
            <!-- Bagian 1: Identitas & Warna -->
            <h3 class="text-lg font-bold text-gray-800 border-b border-gray-100 pb-3 mb-5"><i class="fas fa-sliders-h mr-2 text-primary"></i> Identitas & Warna Utama</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Aplikasi LMS</label>
                    <input type="text" name="app_name" value="{{ $settings['app_name'] ?? 'Flobamorasi' }}" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Warna Utama (Hex Code)</label>
                    <div class="flex items-center space-x-3">
                        <input type="color" name="primary_color" value="{{ $theme->primary_color ?? '#0ea5e9' }}" oninput="document.getElementById('primary_color_hex').value = this.value" class="h-11 w-11 rounded border border-gray-200 cursor-pointer">
                        <input type="text" id="primary_color_hex" value="{{ $theme->primary_color ?? '#0ea5e9' }}" class="flex-1 px-4 py-2.5 rounded-lg border border-gray-200 bg-gray-50 text-gray-500" readonly>
                    </div>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Deskripsi Singkat LMS</label>
                <textarea name="app_description" rows="2" placeholder="Deskripsi singkat aplikasi..." class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">{{ $settings['app_description'] ?? '' }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Email Kontak</label>
                    <input type="email" name="contact_email" value="{{ $settings['contact_email'] ?? '' }}" placeholder="admin@flobamorasi.my.id" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Telepon / WhatsApp Kontak</label>
                    <input type="text" name="contact_phone" value="{{ $settings['contact_phone'] ?? '' }}" placeholder="08..." class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
            </div>

            <!-- Bagian 2: Upload Aset Visual -->
            <h3 class="text-lg font-bold text-gray-800 border-b border-gray-100 pb-3 mb-5 mt-8"><i class="fas fa-images mr-2 text-primary"></i> Aset Visual</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <!-- Upload Logo -->
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-6 text-center hover:bg-gray-50 transition">
                    @if($theme && $theme->logo_path)
                        <img src="{{ asset($theme->logo_path) }}" alt="Logo Aktif" class="h-16 mx-auto mb-4 object-contain">
                    @else
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-image text-gray-400 text-xl"></i>
                        </div>
                    @endif
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Upload Logo Baru</label>
                    <input type="file" name="logo" accept="image/png, image/jpeg, image/webp, image/svg+xml" class="w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 mx-auto block">
                    <p class="text-xs text-gray-400 mt-2">Format: PNG transparan (Rekomendasi).</p>
                </div>

                <!-- Upload Favicon -->
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-6 text-center hover:bg-gray-50 transition">
                    @if($theme && $theme->favicon_path)
                        <img src="{{ asset($theme->favicon_path) }}" alt="Favicon Aktif" class="h-16 mx-auto mb-4 object-contain">
                    @else
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-star text-gray-400 text-xl"></i>
                        </div>
                    @endif
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Upload Favicon Browser</label>
                    <input type="file" name="favicon" accept=".ico, image/png, image/svg+xml, image/webp" class="w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 mx-auto block">
                    <p class="text-xs text-gray-400 mt-2">Ikon tab browser (.ico / .png).</p>
                </div>

                <!-- Upload Ilustrasi Login -->
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-6 text-center hover:bg-gray-50 transition">
                    @if(isset($settings['login_illustration']))
                        <img src="{{ asset($settings['login_illustration']) }}" alt="Ilustrasi Aktif" class="h-16 mx-auto mb-4 object-contain">
                    @else
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-chalkboard-teacher text-gray-400 text-xl"></i>
                        </div>
                    @endif
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Upload Ilustrasi Halaman Login</label>
                    <input type="file" name="login_illustration" accept="image/png, image/jpeg, image/webp" class="w-full text-sm text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 mx-auto block">
                    <p class="text-xs text-gray-400 mt-2">Gambar akan muncul di kolom kiri halaman Login.</p>
                </div>
            </div>

            <!-- Bagian 3: Konten Halaman Utama (CMS Publik) -->
            <h3 class="text-lg font-bold text-gray-800 border-b border-gray-100 pb-3 mb-5 mt-10"><i class="fas fa-globe mr-2 text-primary"></i> Konten Halaman Utama (Landing Page)</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Badge Kecil (Di atas Judul)</label>
                    <input type="text" name="hero_badge" value="{{ $settings['hero_badge'] ?? 'Inovasi Pembelajaran Digital' }}" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Judul Utama (Hero Title)</label>
                    <input type="text" name="hero_title" value="{{ $settings['hero_title'] ?? 'Platform E-Book <span class=\'text-primary\'>Sejarah Interaktif</span>' }}" placeholder="Gunakan <span> untuk teks biru" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
            </div>
            
            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Sub-Judul (Hero Subtitle)</label>
                <textarea name="hero_subtitle" rows="2" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">{{ $settings['hero_subtitle'] ?? 'Jelajahi sejarah lokal dengan pengalaman belajar yang modern, interaktif, dan terintegrasi langsung antara guru dan siswa.' }}</textarea>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Gambar Ilustrasi Utama (Hero Image)</label>
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-6 text-center hover:bg-gray-50 transition">
                    @if(isset($settings['hero_image']) && $settings['hero_image'])
                        <img src="{{ asset($settings['hero_image']) }}" alt="Hero Image Aktif" class="h-32 mx-auto mb-4 object-cover rounded-lg shadow-sm">
                    @else
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-image text-gray-400 text-xl"></i>
                        </div>
                    @endif
                    <input type="file" name="hero_image" accept="image/png, image/jpeg, image/webp" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 mx-auto block">
                    <p class="text-xs text-gray-400 mt-2">Gambar ini akan muncul di bagian kanan atas halaman utama.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Judul Seksi Tentang</label>
                    <input type="text" name="about_title" value="{{ $settings['about_title'] ?? 'Kenapa Memilih Flobamorasi?' }}" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">URL Video YouTube Profil</label>
                    <input type="url" name="about_video_url" value="{{ $settings['about_video_url'] ?? '' }}" placeholder="https://youtube.com/watch?v=..." class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
            </div>

            <div class="mb-8">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Teks Penjelasan LMS</label>
                <textarea name="about_description" rows="4" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">{{ $settings['about_description'] ?? "Flobamorasi LMS hadir untuk mengubah cara siswa mempelajari sejarah lokal dan materi akademik lainnya.\n\nDengan sistem E-Book Interaktif, guru dapat menyisipkan modul teks, video edukasi, dan dokumen PDF dalam satu alur pembelajaran yang mudah dipahami." }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Pengembang (Footer Design &amp; Developed by)</label>
                    <input type="text" name="developer_name" value="{{ $settings['developer_name'] ?? 'Novri Sulyintho Benu' }}" placeholder="Novri Sulyintho Benu" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Nomor WhatsApp Developer/Admin (Footer)</label>
                    <input type="text" name="developer_wa" value="{{ $settings['developer_wa'] ?? '6282146731290' }}" placeholder="Contoh: 628123456789" class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition">
                    <p class="text-xs text-gray-400 mt-1">Gunakan kode negara (62) tanpa tanda plus (+).</p>
                </div>
            </div>

            <!-- Tombol Simpan -->
            <div class="pt-6 border-t border-gray-100 flex justify-end">
                <button type="submit" class="bg-primary hover:bg-blue-600 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-primary/30 transition transform hover:-translate-y-0.5 flex items-center">
                    <i class="fas fa-save mr-2"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection