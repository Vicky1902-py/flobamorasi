@extends('layouts.app')

@section('title', 'Dashboard Mobile - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
@php
    $unreadCount = \App\Http\Controllers\PushNotificationController::getUnreadCountsForUser(auth()->user())['total_unread'] ?? 0;
@endphp

<div class="pb-6">
    <!-- Header Gradient Admin / Guru -->
    <div class="bg-gradient-to-br from-[#1C3B70] via-[#265494] to-[#43A1D5] text-white px-5 pt-5 pb-14 rounded-b-[2rem] shadow-md">
        <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-white/25 text-[10px] font-bold uppercase tracking-wider">
            Panel {{ auth()->user()->role->name ?? 'Pengelola' }}
        </span>
        <h1 class="text-xl font-extrabold mt-2">Halo, {{ auth()->user()->name }}</h1>
        <p class="text-blue-100 text-xs mt-0.5">Kelola materi e-book, tugas, pengguna, dan diskusi dari HP Anda.</p>
    </div>

    <!-- Floating 4-Stat Summary Card -->
    <div class="px-4 -mt-9 relative z-10">
        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-3.5 grid grid-cols-4 divide-x divide-gray-100 text-center">
            <div>
                <div class="text-base font-extrabold text-[#1C3B70]">{{ $totalUsers }}</div>
                <p class="text-[10px] font-semibold text-gray-500">User</p>
            </div>
            <div>
                <div class="text-base font-extrabold text-[#43A1D5]">{{ $totalStudents }}</div>
                <p class="text-[10px] font-semibold text-gray-500">Siswa</p>
            </div>
            <div>
                <div class="text-base font-extrabold text-emerald-600">{{ $totalClassrooms }}</div>
                <p class="text-[10px] font-semibold text-gray-500">Kelas</p>
            </div>
            <div>
                <div class="text-base font-extrabold text-orange-500">{{ $totalEbooks }}</div>
                <p class="text-[10px] font-semibold text-gray-500">E-Book</p>
            </div>
        </div>
    </div>

    <!-- Gojek-style 4-Col Admin Quick Action Grid -->
    <div class="px-4 mt-5">
        <div class="bg-white rounded-2xl p-4 shadow-xs border border-gray-100 grid grid-cols-4 gap-3 text-center">
            <a href="{{ route('ebooks.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-sky-50 text-[#43A1D5] flex items-center justify-center text-xl mb-1"><i class="fas fa-book"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">E-Book</span>
            </a>

            <a href="{{ route('assignments.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-1"><i class="fas fa-tasks"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Tugas LKS</span>
            </a>

            <a href="{{ route('chat.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-1"><i class="fas fa-comments"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Live Chat</span>
            </a>

            <a href="{{ route('about.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-xl mb-1"><i class="fas fa-info-circle"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">About Tim</span>
            </a>

            @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin'))
            <a href="{{ route('academics.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl mb-1"><i class="fas fa-graduation-cap"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Akademik</span>
            </a>

            <a href="{{ route('users.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl mb-1"><i class="fas fa-users"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Pengguna</span>
            </a>

            <a href="{{ route('settings.index') }}" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-1"><i class="fas fa-cog"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Pengaturan</span>
            </a>

            <button type="button" onclick="handleNotifButtonClick()" class="flex flex-col items-center active:scale-95 transition">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-xl mb-1"><i class="fas fa-bell"></i></div>
                <span class="text-[11px] font-bold text-gray-700 leading-tight">Notif HP</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Banner Live Chat -->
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
                    <h3 class="text-sm font-extrabold truncate">Live Chat &amp; Diskusi Kelas</h3>
                    <p class="text-[11px] text-blue-100 truncate">Pantau forum siswa &amp; balas pesan pribadi</p>
                </div>
            </div>
            <i class="fas fa-chevron-right text-blue-100 ml-2 shrink-0"></i>
        </a>
    </div>

    <!-- E-Book Terkini (Scroll Horizontal ala Shopee) -->
    <div class="mt-6">
        <div class="px-4 flex items-center justify-between mb-3">
            <h2 class="text-base font-extrabold text-gray-800">E-Book Terkini</h2>
            <a href="{{ route('ebooks.index') }}" class="text-xs font-bold text-[#43A1D5]">Semua <i class="fas fa-chevron-right text-[10px]"></i></a>
        </div>

        <div class="flex space-x-3 overflow-x-auto no-scrollbar px-4 pb-1">
            @forelse($latestEbooks as $ebook)
                <a href="{{ route('ebooks.show', $ebook->id) }}" class="w-56 shrink-0 bg-white rounded-2xl border border-gray-100 shadow-xs p-4 flex flex-col justify-between">
                    <div class="flex items-start space-x-3 mb-3">
                        <div class="w-10 h-10 rounded-xl bg-[#E5F3FA] text-[#43A1D5] flex items-center justify-center text-lg shrink-0">
                            <i class="fas fa-book-reader"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs font-extrabold text-gray-800 line-clamp-2 leading-snug">{{ $ebook->title }}</h3>
                            <p class="text-[10px] text-gray-400 mt-0.5 truncate">{{ $ebook->subject->name ?? 'Mapel' }}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-[10px] font-bold pt-2 border-t border-gray-50">
                        <span class="text-gray-400">Status</span>
                        <span class="{{ $ebook->status === 'published' ? 'text-green-600' : 'text-gray-500' }}">{{ strtoupper($ebook->status) }}</span>
                    </div>
                </a>
            @empty
                <div class="w-full bg-white rounded-2xl p-6 text-center text-xs text-gray-400 border border-dashed border-gray-200">
                    Belum ada E-Book yang dibuat.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Modul / Materi Terbaru -->
    <div class="px-4 mt-6">
        <h2 class="text-base font-extrabold text-gray-800 mb-3">Modul / Materi Baru</h2>
        <div class="space-y-2.5">
            @forelse($latestLessons as $lesson)
                @if($lesson->chapter && $lesson->chapter->course)
                <a href="{{ route('ebooks.show', ['id' => $lesson->chapter->course->id, 'lesson' => $lesson->id]) }}" class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between">
                    <div class="flex items-center space-x-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-base shrink-0 {{ $lesson->type === 'video' ? 'bg-red-50 text-red-500' : ($lesson->type === 'document' ? 'bg-blue-50 text-blue-500' : 'bg-gray-100 text-gray-600') }}">
                            <i class="{{ $lesson->type === 'video' ? 'fab fa-youtube' : ($lesson->type === 'document' ? 'fas fa-file-pdf' : 'fas fa-file-alt') }}"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-xs font-bold text-gray-800 truncate">{{ $lesson->title }}</h4>
                            <p class="text-[11px] text-gray-400 truncate">{{ $lesson->chapter->course->title }}</p>
                        </div>
                    </div>
                    <i class="fas fa-chevron-right text-gray-300 text-xs ml-2"></i>
                </a>
                @endif
            @empty
                <div class="bg-white rounded-2xl p-5 text-center text-xs text-gray-400">Belum ada modul materi.</div>
            @endforelse
        </div>
    </div>

    <!-- Aktivitas Terbaru -->
    <div class="px-4 mt-6">
        <h2 class="text-base font-extrabold text-gray-800 mb-3">Aktivitas Terbaru</h2>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-4 space-y-3">
            @forelse(($recentActivities ?? collect())->take(5) as $act)
                <div class="flex items-start space-x-3 pb-2.5 border-b border-gray-50 last:border-0 last:pb-0">
                    <div class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0 border-2 {{ $act['color'] ?? 'border-blue-400' }}"></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold text-[#43A1D5]">{{ $act['category'] }}</span>
                            <span class="text-[10px] text-gray-400 shrink-0">{{ $act['time'] ? \Carbon\Carbon::parse($act['time'])->diffForHumans() : 'Baru saja' }}</span>
                        </div>
                        <p class="text-xs font-bold text-gray-800 leading-snug mt-0.5">{{ $act['title'] }}</p>
                    </div>
                </div>
            @empty
                <p class="text-xs text-gray-400 text-center py-2">Belum ada aktivitas belajar terbaru.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
