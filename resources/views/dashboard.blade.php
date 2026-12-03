@extends('layouts.app')

@section('title', 'Dashboard - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@push('styles')
<style>
    /* Custom Scrollbar untuk area konten kecil */
    .custom-scrollbar::-webkit-scrollbar { width: 4px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    .custom-scrollbar:hover::-webkit-scrollbar-thumb { background: #94a3b8; }
</style>
@endpush

@section('content')
<!-- Memuat Chart.js dari CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="max-w-full mx-auto">
    <!-- Grid Utama: Kiri (2 Kolom) dan Kanan (1 Kolom) -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        
        <!-- ================= BAGIAN KIRI (Materi, Aktivitas, Statistik) ================= -->
        <div class="xl:col-span-2 space-y-8">
            
            <!-- Widget: E-Book Terkini (Dulu "Your Courses") -->
            <div>
                <div class="flex justify-between items-center mb-5">
                    <h2 class="text-xl font-bold text-gray-800">E-Book Terkini</h2>
                    <a href="{{ route('ebooks.index') }}" class="text-sm text-[#43A1D5] font-semibold hover:text-blue-700 transition">Lihat Pustaka</a>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @forelse($latestEbooks as $index => $ebook)
                    <!-- Card Dinamis -->
                    <a href="{{ route('ebooks.show', $ebook->id) }}" class="bg-white p-6 rounded-2xl shadow-[0_4px_20px_rgb(0,0,0,0.03)] border border-gray-100 flex flex-col justify-between h-40 transform transition hover:-translate-y-1 block group">
                        <div class="flex items-start space-x-4">
                            <div class="w-12 h-12 rounded-full flex items-center justify-center text-xl shrink-0 transition
                                {{ $index == 0 ? 'bg-[#E5F3FA] text-[#43A1D5] group-hover:bg-[#43A1D5] group-hover:text-white' : 
                                  ($index == 1 ? 'bg-orange-50 text-orange-400 group-hover:bg-orange-400 group-hover:text-white' : 
                                                 'bg-red-50 text-red-500 group-hover:bg-red-500 group-hover:text-white') }}">
                                <i class="fas fa-book-reader"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800 leading-tight line-clamp-1">{{ $ebook->title }}</h3>
                                <p class="text-xs text-gray-400 mt-1">{{ $ebook->subject->name ?? 'Mata Pelajaran' }}</p>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-xs font-bold text-gray-500 mb-2">
                                <span>Status:</span><span class="{{ $ebook->status == 'published' ? 'text-green-500' : 'text-gray-400' }}">{{ strtoupper($ebook->status) }}</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                <div class="h-1.5 rounded-full {{ $index == 0 ? 'bg-[#1C3B70]' : ($index == 1 ? 'bg-orange-400' : 'bg-red-500') }}" style="width: 100%"></div>
                            </div>
                        </div>
                    </a>
                    @empty
                    <div class="col-span-3 bg-white p-6 rounded-2xl border border-gray-100 border-dashed text-center text-gray-400">
                        Belum ada E-Book yang dibuat.
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Bagian Bawah Kiri (Aktivitas & Statistik) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                <!-- Widget: New Activity (Aktivitas Nyata Sistem) -->
                <div>
                    <h2 class="text-xl font-bold text-gray-800 mb-5">Aktivitas Baru</h2>
                    <div class="bg-white rounded-2xl shadow-[0_4px_20px_rgb(0,0,0,0.03)] border border-gray-100 p-6 h-[400px] flex flex-col">
                        <div class="relative flex-1 overflow-y-auto custom-scrollbar pr-2 space-y-6">
                            <div class="absolute top-2 bottom-2 left-[7px] w-0.5 bg-gray-100 z-0"></div>

                            @forelse($recentActivities ?? [] as $actIndex => $act)
                            <div class="relative z-10 pl-6 {{ $actIndex >= 4 ? 'extra-activity-item hidden' : '' }}">
                                <div class="absolute left-0 top-1.5 w-4 h-4 rounded-full bg-white border-4 {{ $act['color'] ?? 'border-blue-400' }}"></div>
                                <h4 class="text-xs font-semibold text-gray-500 mb-1">{{ $act['category'] }}</h4>
                                <p class="font-bold text-gray-800 text-sm mb-2">{{ $act['title'] }}</p>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <div class="w-6 h-6 rounded-full bg-[#E5F3FA] text-[#1C3B70] overflow-hidden text-center text-xs font-bold leading-6">{{ strtoupper(substr($act['actor'] ?? 'U', 0, 1)) }}</div>
                                        <span class="text-xs font-medium text-gray-600">{{ $act['actor'] }}</span>
                                    </div>
                                    <span class="text-xs text-gray-400">{{ $act['time'] ? \Carbon\Carbon::parse($act['time'])->diffForHumans() : 'Baru saja' }}</span>
                                </div>
                            </div>
                            @empty
                            <div class="relative z-10 pl-6">
                                <div class="absolute left-0 top-1.5 w-4 h-4 rounded-full bg-white border-4 border-orange-400"></div>
                                <h4 class="text-xs font-semibold text-gray-500 mb-1">Sistem LMS</h4>
                                <p class="font-bold text-gray-800 text-sm mb-3">Selamat Datang di Flobamorasi! Belum ada aktivitas baru tercatat.</p>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-2">
                                        <div class="w-6 h-6 rounded-full bg-gray-200 overflow-hidden text-center text-xs font-bold leading-6">A</div>
                                        <span class="text-xs font-medium text-gray-600">Sistem</span>
                                    </div>
                                    <span class="text-xs text-gray-400">Hari Ini</span>
                                </div>
                            </div>
                            @endforelse
                        </div>
                        @if(($recentActivities ?? collect())->count() > 4)
                        <button type="button" id="toggleActivitiesBtn" onclick="toggleMoreActivities()" class="w-full mt-4 bg-[#E5F3FA] hover:bg-[#d0ecf9] text-[#43A1D5] font-bold py-2.5 rounded-xl transition text-sm">
                            Lihat Semua ({{ $recentActivities->count() }})
                        </button>
                        @endif
                    </div>
                </div>

                <!-- Widget: Statistics & Cards -->
                <div class="flex flex-col space-y-6">
                    <!-- Area Grafik -->
                    <div class="bg-white rounded-2xl shadow-[0_4px_20px_rgb(0,0,0,0.03)] border border-gray-100 p-6 flex-1">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h3 class="text-lg font-bold text-gray-800">Total Pengguna</h3>
                                <div class="mt-2 text-2xl font-bold text-gray-800">{{ $totalUsers }}</div>
                                <p class="text-xs text-gray-400 mt-1">Akun terdaftar di sistem</p>
                            </div>
                            <i class="fas fa-users text-gray-300 text-2xl"></i>
                        </div>
                        <!-- Canvas Chart -->
                        <div class="relative h-40 w-full mt-4">
                            <canvas id="statsChart"></canvas>
                        </div>
                    </div>

                    <!-- Mini Cards (Info Dinamis) -->
                    <div class="grid grid-cols-2 gap-4">
                        @if(auth()->user()->hasRole('Superadmin') || auth()->user()->hasRole('Admin'))
                            <a href="{{ route('users.index') }}" class="bg-[#E5F3FA] rounded-2xl p-5 text-center flex flex-col justify-center transition hover:shadow-md cursor-pointer">
                                <h4 class="text-[#43A1D5] text-sm font-semibold mb-2">Total Siswa</h4>
                                <span class="text-3xl font-bold text-[#1C3B70]">{{ $totalStudents }}</span>
                            </a>
                            <a href="{{ route('academics.index') }}" class="bg-white border border-gray-100 shadow-sm rounded-2xl p-5 text-center flex flex-col justify-center transition hover:border-[#43A1D5] cursor-pointer">
                                <h4 class="text-[#43A1D5] text-sm font-semibold mb-2">Total Kelas</h4>
                                <span class="text-3xl font-bold text-[#1C3B70]">{{ $totalClassrooms }}</span>
                            </a>
                        @else
                            <div class="bg-[#E5F3FA] rounded-2xl p-5 text-center flex flex-col justify-center">
                                <h4 class="text-[#43A1D5] text-sm font-semibold mb-2">Total Siswa</h4>
                                <span class="text-3xl font-bold text-[#1C3B70]">{{ $totalStudents }}</span>
                            </div>
                            <div class="bg-white border border-gray-100 shadow-sm rounded-2xl p-5 text-center flex flex-col justify-center">
                                <h4 class="text-[#43A1D5] text-sm font-semibold mb-2">Total Kelas</h4>
                                <span class="text-3xl font-bold text-[#1C3B70]">{{ $totalClassrooms }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= BAGIAN KANAN (Jadwal & Pelajaran) ================= -->
        <div class="space-y-8">
            
            <!-- Kartu Pintasan Live Chat (Dengan Notifikasi) -->
            @php
                $unreadCount = \App\Http\Controllers\PushNotificationController::getUnreadCountsForUser(auth()->user())['total_unread'] ?? 0;
            @endphp
            <a href="{{ route('chat.index') }}" class="bg-gradient-to-r from-[#43A1D5] to-blue-600 rounded-2xl p-6 text-white shadow-lg shadow-blue-500/30 hover:shadow-xl hover:-translate-y-1 transition transform flex items-center justify-between group block">
                <div>
                    <p class="text-blue-100 text-sm font-semibold mb-1">Interaksi Real-Time</p>
                    <h3 class="text-2xl font-bold">Live Chat & Diskusi</h3>
                </div>
                <div class="w-14 h-14 bg-white/20 rounded-full flex items-center justify-center text-2xl group-hover:scale-110 transition relative">
                    <i class="fas fa-comments"></i>
                    <!-- Titik Notifikasi Angka -->
                    <span id="dashboard-chat-badge" class="{{ $unreadCount > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 bg-red-500 text-white text-[11px] font-bold w-6 h-6 rounded-full flex items-center justify-center border-2 border-blue-500 shadow-md animate-bounce">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </span>
                </div>
            </a>

            <!-- Widget: Status Data Induk -->
            <div>
                <div class="flex justify-between items-center mb-5">
                    <h2 class="text-xl font-bold text-gray-800">Status Sistem</h2>
                </div>
                
                <div class="space-y-4">
                    <div class="bg-white rounded-2xl shadow-[0_4px_20px_rgb(0,0,0,0.03)] border border-gray-100 p-5 relative overflow-hidden border-l-4 border-l-[#43A1D5]">
                        <h3 class="font-bold text-gray-800 mb-1">E-Book Terdaftar</h3>
                        <p class="text-xs font-semibold text-gray-500 mb-4">Materi Interaktif</p>
                        <div class="flex justify-between items-center">
                            <span class="text-3xl font-bold text-gray-800">{{ $totalEbooks }}</span>
                            <i class="fas fa-book text-3xl text-gray-200"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Widget: Lessons (Materi Detail Terakhir) -->
            <div>
                <div class="flex justify-between items-center mb-5 mt-6">
                    <h2 class="text-xl font-bold text-gray-800">Modul / Materi Baru</h2>
                </div>
                
                <div class="space-y-4">
                    @forelse($latestLessons as $lesson)
                    @if($lesson->chapter && $lesson->chapter->course)
                    <a href="{{ route('ebooks.show', ['id' => $lesson->chapter->course->id, 'lesson' => $lesson->id]) }}" class="bg-white rounded-2xl shadow-[0_4px_20px_rgb(0,0,0,0.03)] border border-gray-100 p-4 flex items-center justify-between hover:border-[#43A1D5] hover:shadow-md transition cursor-pointer block group">
                        <div class="flex items-center space-x-4">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg
                                {{ $lesson->type == 'video' ? 'bg-red-50 text-red-500' : 
                                  ($lesson->type == 'document' ? 'bg-blue-50 text-blue-500' : 'bg-gray-100 text-gray-600') }}">
                                <i class="{{ $lesson->type == 'video' ? 'fab fa-youtube' : ($lesson->type == 'document' ? 'fas fa-file-pdf' : 'fas fa-file-alt') }}"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800 text-sm group-hover:text-[#43A1D5] transition">{{ $lesson->title }}</h4>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $lesson->chapter->course->title }}</p>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right text-gray-300 text-sm group-hover:text-[#43A1D5] transition"></i>
                    </a>
                    @endif
                    @empty
                    <div class="text-center text-sm text-gray-400 italic py-4">Belum ada modul materi.</div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleMoreActivities() {
        const items = document.querySelectorAll('.extra-activity-item');
        const btn = document.getElementById('toggleActivitiesBtn');
        if (!items.length || !btn) return;
        const showingMore = !items[0].classList.contains('hidden');
        items.forEach(el => el.classList.toggle('hidden', showingMore));
        btn.textContent = showingMore
            ? 'Lihat Semua (' + (items.length + 4) + ')'
            : 'Tampilkan Lebih Sedikit';
    }

    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('statsChart').getContext('2d');
        
        let gradient = ctx.createLinearGradient(0, 0, 0, 150);
        gradient.addColorStop(0, 'rgba(67, 161, 213, 0.4)'); 
        gradient.addColorStop(1, 'rgba(67, 161, 213, 0.0)'); 
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: {!! json_encode($chartLabels ?? ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']) !!},
                datasets: [{
                    label: 'Aktivitas Harian',
                    data: {!! json_encode($chartData ?? [0, 0, 0, 0, 0, 0, 0]) !!},
                    borderColor: '#43A1D5', 
                    backgroundColor: gradient, 
                    borderWidth: 2,
                    pointBackgroundColor: '#1C3B70', 
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    fill: true,
                    tension: 0.4 
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1C3B70',
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                    }
                },
                scales: {
                    x: {
                        grid: { display: false, drawBorder: false },
                        ticks: { font: { size: 10 }, color: '#9ca3af' }
                    },
                    y: {
                        grid: { color: '#f3f4f6', drawBorder: false },
                        ticks: { font: { size: 10 }, color: '#9ca3af', stepSize: 1, precision: 0 },
                        beginAtZero: true,
                        suggestedMax: 5
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection