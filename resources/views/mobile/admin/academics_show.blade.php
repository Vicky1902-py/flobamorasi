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
        <div class="bg-white rounded-2xl border border-gray-100 shadow-xs p-3.5 flex items-center justify-between">
            <div class="flex items-center space-x-3 min-w-0">
                <div class="w-10 h-10 rounded-full bg-[#E5F3FA] text-[#1C3B70] font-extrabold flex items-center justify-center text-sm shrink-0">
                    {{ strtoupper(substr($student->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <h4 class="text-sm font-bold text-gray-800 truncate">{{ $student->name }}</h4>
                    <p class="text-[11px] text-gray-400 truncate">{{ $student->username }} • {{ $student->email }}</p>
                </div>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-green-50 text-green-600 text-[10px] font-bold shrink-0">Aktif</span>
        </div>
        @empty
        <div class="bg-white rounded-2xl p-8 text-center text-xs text-gray-400 border border-dashed border-gray-200">Kelas masih kosong.</div>
        @endforelse
    </div>
</div>
@endsection
