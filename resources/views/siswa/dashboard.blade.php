@extends('layouts.app')

@section('title', 'Ruang Belajar Siswa - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    
    <!-- Header Ucapan Selamat Datang -->
    <div class="bg-gradient-to-r from-[#1C3B70] to-[#43A1D5] rounded-[2rem] p-8 md:p-12 text-white shadow-xl relative overflow-hidden">
        <!-- Ornamen Latar Belakang -->
        <div class="absolute top-0 right-0 opacity-10 pointer-events-none">
            <i class="fas fa-graduation-cap text-[15rem] -mt-10 -mr-10 transform rotate-12"></i>
        </div>
        
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <span class="inline-block py-1 px-3 rounded-full bg-white/20 backdrop-blur-sm text-white text-xs font-bold tracking-wider uppercase mb-4 border border-white/30">
                    Fase Flipped Classroom
                </span>
                <h1 class="text-3xl md:text-5xl font-extrabold mb-3">Halo, {{ auth()->user()->name }}! 👋</h1>
                <p class="text-blue-100 text-base md:text-lg max-w-2xl font-medium">Selamat datang di {{ $global_settings['app_name'] ?? 'Flobamorasi LMS' }}. Siap untuk belajar hal baru hari ini? Mari tingkatkan progres belajarmu sebelum kelas dimulai!</p>
            </div>
            
            <div class="mt-8 md:mt-0 bg-white/10 backdrop-blur-md rounded-2xl p-5 border border-white/20 text-center min-w-[150px]">
                <p class="text-blue-100 text-sm font-semibold mb-1">Kelas Kamu</p>
                <p class="text-2xl font-bold text-white">{{ auth()->user()->classroom->name ?? 'Belum Ada Kelas' }}</p>
            </div>
        </div>
    </div>

    <!-- Statistik Belajar Dinamis -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-5 hover:shadow-md transition">
            <div class="w-14 h-14 rounded-2xl bg-[#E5F3FA] text-[#43A1D5] flex items-center justify-center text-2xl shrink-0">
                <i class="fas fa-book-reader"></i>
            </div>
            <div>
                <!-- PERUBAHAN 1: MATERI DIPELAJARI -->
                <p class="text-sm font-semibold text-gray-400">Materi Dipelajari</p>
                <h3 class="text-2xl font-bold text-gray-800">{{ $materiDipelajari }} <span class="text-sm font-semibold text-gray-500">Modul</span></h3>
            </div>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-5 hover:shadow-md transition">
            <div class="w-14 h-14 rounded-2xl bg-orange-50 text-orange-400 flex items-center justify-center text-2xl shrink-0">
                <i class="fas fa-tasks"></i>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-400">Tugas Diselesaikan</p>
                <h3 class="text-2xl font-bold text-gray-800">{{ $tugasSelesai }} <span class="text-sm font-semibold text-gray-500">Tugas</span></h3>
            </div>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-5 hover:shadow-md transition">
            <!-- Warna Ikon Medali Berubah Tergantung Rata-rata Nilai -->
            @php 
                $medalColor = $rataRataNilai >= 80 ? 'text-green-500 bg-green-50' : ($rataRataNilai >= 60 ? 'text-yellow-500 bg-yellow-50' : 'text-red-500 bg-red-50'); 
            @endphp
            <div class="w-14 h-14 rounded-2xl {{ $medalColor }} flex items-center justify-center text-2xl shrink-0">
                <i class="fas fa-medal"></i>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-400">Rata-rata Nilai</p>
                <h3 class="text-2xl font-bold text-gray-800">{{ $rataRataNilai }} <span class="text-sm font-semibold text-gray-500">/ 100</span></h3>
            </div>
        </div>
    </div>

    <!-- PINTASAN LIVE CHAT (Dengan Notifikasi) -->
    @php
        $unreadCount = 0;
        try {
            // Hitung jumlah chat japri yang belum dibaca siswa ini
            $unreadCount = \App\Models\Message::where('receiver_id', auth()->id())->where('is_read', false)->count();
        } catch(\Exception $e) {}
    @endphp
    <a href="{{ route('chat.index') }}" class="bg-gradient-to-r from-[#43A1D5] to-blue-600 rounded-3xl p-6 md:p-8 text-white shadow-[0_8px_30px_rgb(67,161,213,0.3)] hover:shadow-[0_8px_40px_rgb(67,161,213,0.5)] transition transform hover:-translate-y-1 flex flex-col md:flex-row items-center justify-between group block border border-blue-400/30">
        <div class="flex items-center text-left mb-4 md:mb-0 space-x-6">
            <div class="w-16 h-16 bg-white/20 backdrop-blur-sm rounded-full flex items-center justify-center text-3xl shrink-0 group-hover:scale-110 group-hover:rotate-12 transition duration-300 relative">
                <i class="fas fa-comments"></i>
                <!-- Titik Notifikasi Angka -->
                @if($unreadCount > 0)
                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold w-7 h-7 rounded-full flex items-center justify-center border-2 border-blue-500 shadow-md animate-bounce">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </span>
                @endif
            </div>
            <div>
                <h3 class="text-2xl font-bold mb-1">Ruang Diskusi & Live Chat</h3>
                <p class="text-blue-100 text-sm font-medium">Ada materi yang kurang dipahami? Tanyakan langsung di forum kelas atau japri Gurumu sekarang!</p>
            </div>
        </div>
        <div class="bg-white text-blue-600 font-bold py-3 px-6 rounded-xl shadow-sm group-hover:bg-blue-50 transition whitespace-nowrap">
            Mulai Obrolan <i class="fas fa-arrow-right ml-2 group-hover:translate-x-1 transition"></i>
        </div>
    </a>

    <!-- Pustaka Mata Pelajaran -->
    <div>
        <div class="flex justify-between items-center mb-6 mt-4">
            <h2 class="text-2xl font-bold text-gray-800"><i class="fas fa-swatchbook text-[#43A1D5] mr-2"></i> Pustaka Mata Pelajaran</h2>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-8">
            @forelse($courses as $course)
            <a href="{{ route('ebooks.show', $course->id) }}" class="bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-lg hover:-translate-y-1.5 transition-all duration-300 overflow-hidden group flex flex-col h-full">
                <!-- Cover Area -->
                <div class="h-48 overflow-hidden relative shrink-0 bg-gray-100">
                    @if($course->cover_image)
                        <img src="{{ asset($course->cover_image) }}" alt="Cover" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-[#1C3B70] to-[#43A1D5] flex items-center justify-center">
                            <i class="fas fa-book text-white text-5xl opacity-30"></i>
                        </div>
                    @endif
                    <!-- Tag Mapel -->
                    <div class="absolute top-4 left-4 bg-white/90 backdrop-blur px-3 py-1.5 rounded-full text-xs font-bold text-[#1C3B70] shadow-sm">
                        {{ $course->subject->name ?? 'Mata Pelajaran' }}
                    </div>
                </div>
                
                <!-- Content Area -->
                <div class="p-6 flex-1 flex flex-col">
                    <h3 class="text-lg font-bold text-gray-800 mb-2 line-clamp-2 leading-snug group-hover:text-[#43A1D5] transition">{{ $course->title }}</h3>
                    <p class="text-sm text-gray-500 line-clamp-2 mb-6 flex-1">{{ $course->description ?? 'Tidak ada deskripsi singkat untuk e-book ini.' }}</p>
                    
                    <!-- PERUBAHAN 2: PROGRESS BAR DINAMIS (LEARNING TRAIL) -->
                    <div class="mt-auto">
                        @php
                            $totalLessons = 0;
                            $completedInCourse = 0;
                            
                            // Hitung total materi di buku ini & berapa yang sudah dibaca siswa
                            foreach($course->chapters as $chapter) {
                                $totalLessons += $chapter->lessons->count();
                                foreach($chapter->lessons as $lesson) {
                                    if(in_array($lesson->id, $completedLessonIds)) {
                                        $completedInCourse++;
                                    }
                                }
                            }
                            
                            // Kalkulasi Persentase
                            $percentage = $totalLessons > 0 ? round(($completedInCourse / $totalLessons) * 100) : 0;
                        @endphp

                        <div class="mb-2 flex justify-between items-center text-xs font-bold text-gray-400">
                            <span class="flex items-center">
                                @if($percentage == 100)
                                    <i class="fas fa-check-circle mr-1 text-green-500"></i> Selesai Dibaca
                                @else
                                    <i class="fas fa-spinner animate-spin-slow mr-1 text-[#43A1D5]"></i> Progres Belajar
                                @endif
                            </span>
                            <span class="{{ $percentage == 100 ? 'text-green-500' : 'text-[#43A1D5]' }}">{{ $percentage }}%</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
                            <div class="{{ $percentage == 100 ? 'bg-green-500' : 'bg-[#43A1D5]' }} h-2 rounded-full relative transition-all duration-1000" style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>
                </div>
            </a>
            @empty
            <div class="col-span-full bg-white p-12 rounded-3xl border border-gray-100 text-center text-gray-400 border-dashed">
                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl text-gray-300">
                    <i class="fas fa-folder-open"></i>
                </div>
                <h3 class="text-lg font-bold text-gray-600 mb-1">Pustaka Masih Kosong</h3>
                <p class="text-sm">Guru belum menerbitkan E-Book atau materi untuk kelasmu.</p>
            </div>
            @endforelse
        </div>
    </div>

</div>
@endsection