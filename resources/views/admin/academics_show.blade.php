@extends('layouts.app')

@section('title', 'Detail Kelas ' . $classroom->name . ' - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    
    <!-- Tombol Kembali & Header -->
    <div class="flex items-center space-x-4 mb-2">
        <a href="{{ route('academics.index') }}" class="w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-sm text-gray-500 hover:text-primary hover:shadow transition border border-gray-100">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Detail Kelas: {{ $classroom->name }}</h2>
            <p class="text-gray-500 text-sm mt-1">Tingkat {{ $classroom->grade_level }} • Jurusan: {{ $classroom->department ?? 'Umum' }}</p>
        </div>
    </div>

    <!-- Kartu Informasi -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-users mr-2 text-primary"></i> Daftar Siswa & Rekapitulasi</h3>
            <span class="bg-[#E5F3FA] text-[#43A1D5] text-xs font-bold px-3 py-1.5 rounded-full border border-[#43A1D5]/20">
                Total: {{ $classroom->users->count() }} Siswa
            </span>
        </div>
        
        <div class="p-0 overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="text-gray-500 bg-white border-b border-gray-200">
                        <th class="py-4 px-6 font-semibold w-16">No</th>
                        <th class="py-4 px-6 font-semibold">Nama Lengkap</th>
                        <th class="py-4 px-6 font-semibold">Username / Email</th>
                        <th class="py-4 px-6 font-semibold text-center">Rata-rata Tugas</th>
                        <th class="py-4 px-6 font-semibold text-center">LKS &amp; Materi Selesai</th>
                        <th class="py-4 px-6 font-semibold text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($classroom->users as $index => $student)
                    @php
                        $stat = $studentStats[$student->id] ?? [
                            'assignment_submitted' => 0,
                            'assignment_avg' => null,
                            'lks_submitted' => 0,
                            'lks_avg' => null,
                            'lessons_completed' => 0,
                        ];
                    @endphp
                    <tr class="border-b border-gray-50 hover:bg-gray-50/80 transition">
                        <td class="py-4 px-6 font-medium text-gray-400">{{ $index + 1 }}</td>
                        <td class="py-4 px-6 font-bold text-gray-800 flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-primary to-blue-400 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                {{ substr($student->name, 0, 1) }}
                            </div>
                            <span>{{ $student->name }}</span>
                        </td>
                        <td class="py-4 px-6 text-gray-500">
                            <p class="font-medium text-gray-700">{{ $student->username }}</p>
                            <p class="text-xs">{{ $student->email }}</p>
                        </td>
                        <td class="py-4 px-6 text-center">
                            @if($stat['assignment_avg'] !== null)
                                <span class="font-bold text-primary text-sm">{{ $stat['assignment_avg'] }}</span>
                                <span class="block text-[11px] text-gray-400">{{ $stat['assignment_submitted'] }} tugas</span>
                            @elseif($stat['assignment_submitted'] > 0)
                                <span class="text-amber-600 text-xs font-semibold">{{ $stat['assignment_submitted'] }} menunggu nilai</span>
                            @else
                                <span class="text-gray-400 text-xs italic">Belum ada tugas</span>
                            @endif
                        </td>
                        <td class="py-4 px-6 text-center">
                            @if($stat['lks_avg'] !== null)
                                <span class="font-bold text-purple-600 text-sm">{{ $stat['lks_avg'] }}</span>
                                <span class="block text-[11px] text-gray-400">{{ $stat['lks_submitted'] }} LKS • {{ $stat['lessons_completed'] }} materi</span>
                            @elseif($stat['lks_submitted'] > 0 || $stat['lessons_completed'] > 0)
                                <span class="text-xs font-semibold text-gray-700">{{ $stat['lks_submitted'] }} LKS • {{ $stat['lessons_completed'] }} materi</span>
                            @else
                                <span class="text-gray-400 text-xs italic">Belum ada aktivitas</span>
                            @endif
                        </td>
                        <td class="py-4 px-6 text-center">
                            @if(($student->status ?? 'active') === 'active')
                                <span class="inline-flex items-center text-green-600 text-xs font-semibold bg-green-50 px-2.5 py-1 rounded-md">
                                    <i class="fas fa-circle text-[8px] mr-1.5"></i> Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center text-red-600 text-xs font-semibold bg-red-50 px-2.5 py-1 rounded-md">
                                    <i class="fas fa-circle text-[8px] mr-1.5"></i> Nonaktif
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center">
                            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3 text-2xl text-gray-300">
                                <i class="fas fa-user-slash"></i>
                            </div>
                            <h3 class="text-base font-bold text-gray-600 mb-1">Kelas Masih Kosong</h3>
                            <p class="text-sm text-gray-400">Belum ada siswa yang dimasukkan ke dalam kelas ini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection