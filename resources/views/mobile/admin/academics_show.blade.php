@extends('layouts.app')

@section('title', 'Detail Kelas ' . $classroom->name)

@section('content')
<div class="p-4 space-y-4">
    <div class="flex items-center space-x-3">
        <a href="{{ route('academics.index') }}" class="w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-600 shrink-0">
            <i class="fas fa-arrow-left text-sm"></i>
        </a>
        <div>
            <h2 class="text-base font-extrabold text-gray-800">Kelas {{ $classroom->name }}</h2>
            <p class="text-[11px] text-gray-500">Tingkat {{ $classroom->grade_level }} • {{ $classroom->users->count() }} Siswa</p>
        </div>
    </div>

    <div class="space-y-2.5">
        @forelse($classroom->users as $student)
        @php
            $stat = $studentStats[$student->id] ?? [
                'assignment_submitted' => 0,
                'assignment_avg' => null,
                'lks_submitted' => 0,
                'lks_avg' => null,
                'lessons_completed' => 0,
            ];
        @endphp
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center space-x-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-[#E5F3FA] text-[#1C3B70] font-extrabold flex items-center justify-center text-sm shrink-0">
                        {{ strtoupper(substr($student->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h4 class="text-sm font-bold text-gray-800 truncate">{{ $student->name }}</h4>
                        <p class="text-[11px] text-gray-400 truncate">{{ $student->username }} • {{ $student->email }}</p>
                    </div>
                </div>
                @if(($student->status ?? 'active') === 'active')
                    <span class="px-2 py-0.5 rounded-full bg-green-50 text-green-600 text-[10px] font-bold shrink-0">Aktif</span>
                @else
                    <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-600 text-[10px] font-bold shrink-0">Nonaktif</span>
                @endif
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-50 text-center">
                <div class="bg-gray-50 rounded-xl py-1.5 px-2">
                    <p class="text-[9px] text-gray-400 font-semibold">Tugas</p>
                    <p class="text-xs font-extrabold text-[#1C3B70]">{{ $stat['assignment_avg'] ?? ($stat['assignment_submitted'] . ' kumpul') }}</p>
                </div>
                <div class="bg-gray-50 rounded-xl py-1.5 px-2">
                    <p class="text-[9px] text-gray-400 font-semibold">LKS</p>
                    <p class="text-xs font-extrabold text-purple-700">{{ $stat['lks_avg'] ?? ($stat['lks_submitted'] . ' kumpul') }}</p>
                </div>
                <div class="bg-gray-50 rounded-xl py-1.5 px-2">
                    <p class="text-[9px] text-gray-400 font-semibold">Materi</p>
                    <p class="text-xs font-extrabold text-green-700">{{ $stat['lessons_completed'] }} selesai</p>
                </div>
            </div>
        </div>
        @empty
        <div class="bg-white rounded-2xl p-8 text-center text-xs text-gray-400 border border-dashed border-gray-200">Kelas masih kosong.</div>
        @endforelse
    </div>
</div>
@endsection
