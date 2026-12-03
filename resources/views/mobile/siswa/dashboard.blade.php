@extends('layouts.app')

@section('title', 'Beranda Siswa - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
@php
    $unreadCount = \App\Http\Controllers\PushNotificationController::getUnreadCountsForUser(auth()->user())['total_unread'] ?? 0;
@endphp

<div class="pb-4">
    <!-- Header Selamat Datang ala Gojek / Shopee -->
    <div class="bg-gradient-to-br from-[#1C3B70] via-[#265494] to-[#43A1D5] text-white px-5 pt-5 pb-14 rounded-b-[2rem] shadow-md">
        <div class="flex items-center justify-between mb-2">
            <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-white/25 text-[10px] font-bold uppercase tracking-wider">
                Fase Flipped Classroom
            </span>
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-400/20 border border-emerald-200/30 text-[10px] font-bold text-emerald-100">
                <i class="fas fa-chalkboard mr-1"></i> {{ auth()->user()->classroom->name ?? 'Belum Ada Kelas' }}
            </span>
        </div>
        <h1 class="text-xl font-extrabold leading-tight">Halo, {{ auth()->user()->name }}! 👋</h1>
        <p class="text-blue-100 text-xs mt-1 leading-relaxed">Siap membaca e-book dan berdiskusi sebelum kelas dimulai?</p>
    </div>

    <!-- Floating GoPay-Style Progress Card -->
    <div class="px-4 -mt-9 relative z-10">
        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-4 grid grid-cols-3 divide-x divide-gray-100 text-center">
            <div class="px-1">
                <div class="text-lg font-extrabold text-[#43A1D5]">{{ $materiDipelajari }}</div>
                <p class="text-[10px] font-semibold text-gray-500 mt-0.5">Modul Dibaca</p>
            </div>
            <div class="px-1">
                <div class="text-lg font-extrabold text-orange-500">{{ $tugasSelesai }}</div>
                <p class="text-[10px] font-semibold text-gray-500 mt-0.5">Tugas Selesai</p>
            </div>
            <div class="px-1">
                <div class="text-lg font-extrabold {{ $rataRataNilai >= 80 ? 'text-green-600' : ($rataRataNilai >= 60 ? 'text-amber-500' : 'text-red-500') }}">{{ $rataRataNilai }}</div>
                <p class="text-[10px] font-semibold text-gray-500 mt-0.5">Rata-rata Nilai</p>
            </div>
        </div>
    </div>

    <!-- Grid Menu Cepat ala Gojek / Shopee (4 Kolom) -->
    <div class="px-4 mt-5">
        <div class="bg-white rounded-2xl p-4 shadow-xs border border-gray-100 grid grid-cols-4 gap-3 text-center">
            <a href="#katalog-ebook" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-sky-50 text-[#43A1D5] flex items-center justify-center text-xl mb-1.5 shadow-2xs">
                    <i class="fas fa-book-open"></i>
                </div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">E-Book</span>
            </a>

            <a href="{{ route('siswa.assignments.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-1.5 shadow-2xs">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Tugas LKS</span>
            </a>

            @if(auth()->user()->classroom_id)
            <a href="{{ route('chat.index', ['type' => 'group', 'target_id' => auth()->user()->classroom_id]) }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-1.5 shadow-2xs">
                    <i class="fas fa-users"></i>
                </div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Forum Kelas</span>
            </a>
            @else
            <a href="{{ route('chat.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-1.5 shadow-2xs">
                    <i class="fas fa-comments"></i>
                </div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Live Chat</span>
            </a>
            @endif

            <a href="{{ route('about.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-500 flex items-center justify-center text-xl mb-1.5 shadow-2xs">
                    <i class="fas fa-info-circle"></i>
                </div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">About Tim</span>
            </a>
        </div>
    </div>

    <!-- Banner Live Chat & Diskusi -->
    <div class="px-4 mt-4">
        <a href="{{ route('chat.index') }}" class="bg-gradient-to-r from-[#43A1D5] to-blue-600 rounded-2xl p-4 text-white shadow-md flex items-center justify-between active:scale-[0.99] transition">
            <div class="flex items-center space-x-3.5 min-w-0">
                <div class="w-11 h-11 rounded-2xl bg-white/20 flex items-center justify-center text-xl relative shrink-0">
                    <i class="fas fa-comments"></i>
                    <span id="dashboard-chat-badge" class="{{ $unreadCount > 0 ? '' : 'hidden' }} absolute -top-1.5 -right-1.5 bg-red-500 text-white text-[10px] font-extrabold w-5 h-5 rounded-full flex items-center justify-center border-2 border-blue-500 animate-bounce">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </span>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold truncate">Ruang Diskusi &amp; Live Chat</h3>
                    <p class="text-[11px] text-blue-100 truncate">Tanya guru atau diskusi bersama teman sekelas</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-blue-100 ml-2 shrink-0"></i>
        </a>
    </div>

    <!-- Katalog E-Book ala Shopee (Grid 2 Kolom Rapi) -->
    <div id="katalog-ebook" class="px-4 mt-6">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-extrabold text-gray-800"><i class="fas fa-swatchbook text-[#43A1D5] mr-1.5"></i> Pustaka E-Book</h2>
            <span class="text-[11px] font-bold text-[#43A1D5]">{{ $courses->count() }} Buku</span>
        </div>

        <div class="grid grid-cols-2 gap-3">
            @forelse($courses as $course)
                @php
                    $totalLessons = 0;
                    $completedInCourse = 0;
                    foreach($course->chapters as $chapter) {
                        $totalLessons += $chapter->lessons->count();
                        foreach($chapter->lessons as $lesson) {
                            if(in_array($lesson->id, $completedLessonIds)) {
                                $completedInCourse++;
                            }
                        }
                    }
                    $percentage = $totalLessons > 0 ? round(($completedInCourse / $totalLessons) * 100) : 0;
                @endphp

                <a href="{{ route('ebooks.show', $course->id) }}" class="bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden flex flex-col active:scale-[0.98] transition">
                    <div class="h-28 bg-gray-100 relative overflow-hidden">
                        @if($course->cover_image && preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $course->cover_image))
                            <img src="{{ asset($course->cover_image) }}" alt="Cover" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-[#1C3B70] to-[#43A1D5] flex items-center justify-center">
                                <i class="fas fa-book text-white text-3xl opacity-40"></i>
                            </div>
                        @endif
                        <span class="absolute top-2 left-2 bg-white/90 backdrop-blur-xs px-2 py-0.5 rounded-full text-[9px] font-extrabold text-[#1C3B70] max-w-[85%] truncate">
                            {{ $course->subject->name ?? 'Mapel' }}
                        </span>
                    </div>

                    <div class="p-3 flex-1 flex flex-col">
                        <h3 class="text-xs font-extrabold text-gray-800 line-clamp-2 leading-snug mb-2">{{ $course->title }}</h3>

                        <div class="mt-auto">
                            <div class="flex justify-between items-center text-[10px] font-bold mb-1">
                                <span class="text-gray-400">{{ $percentage == 100 ? 'Selesai' : 'Progres' }}</span>
                                <span class="{{ $percentage == 100 ? 'text-green-600' : 'text-[#43A1D5]' }}">{{ $percentage }}%</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                                <div class="{{ $percentage == 100 ? 'bg-green-500' : 'bg-[#43A1D5]' }} h-1.5 rounded-full" style="width: {{ $percentage }}%"></div>
                            </div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-2 bg-white rounded-2xl p-8 text-center border border-dashed border-gray-200">
                    <i class="fas fa-folder-open text-3xl text-gray-300 mb-2"></i>
                    <p class="text-xs font-bold text-gray-600">Pustaka Masih Kosong</p>
                    <p class="text-[11px] text-gray-400 mt-1">Guru belum menerbitkan E-Book untuk kelasmu.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
