@extends('layouts.app')

@section('title', 'Manajemen Penugasan - ' . ($global_settings['app_name'] ?? 'Flobamorasi'))

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Manajemen Penugasan (LKS)</h2>
        <p class="text-gray-500 text-sm mt-1">Buat, kelola, dan pantau pengumpulan tugas siswa berdasarkan Kelas dan Mata Pelajaran.</p>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-check-circle text-green-500 mr-3 text-lg"></i>
        <p class="text-green-700 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm flex items-center">
        <i class="fas fa-exclamation-circle text-red-500 mr-3 text-2xl"></i>
        <div>
            <p class="text-red-700 font-bold text-sm">Gagal Menyimpan:</p>
            <ul class="text-red-600 text-sm list-disc list-inside mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
        
        <!-- KOLOM KIRI: Form Tambah Tugas Baru -->
        <div class="xl:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col sticky top-6">
                <div class="p-6 border-b border-gray-100 bg-purple-50/50">
                    <h3 class="text-lg font-bold text-purple-800"><i class="fas fa-plus-circle mr-2 text-purple-500"></i> Buat Tugas Baru</h3>
                </div>
                
                <div class="p-6">
                    <form action="{{ route('assignments.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Tugas / LKS</label>
                            <input type="text" name="title" placeholder="Contoh: Tugas Mandiri Bab 1" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-purple-500 focus:ring-1 focus:ring-purple-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Mata Pelajaran (E-Book)</label>
                            <select name="course_id" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-purple-500 bg-white">
                                <option value="" disabled selected>-- Pilih Mata Pelajaran --</option>
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}">{{ $course->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Ditugaskan Kepada (Kelas)</label>
                            <select name="classroom_id" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-purple-500 bg-white">
                                <option value="" disabled selected>-- Pilih Kelas Tujuan --</option>
                                @foreach($classrooms as $class)
                                    <option value="{{ $class->id }}">{{ $class->grade_level }} {{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Batas Waktu Pengumpulan (Deadline)</label>
                            <input type="datetime-local" name="deadline_date" required class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-purple-500 text-gray-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Instruksi Pengerjaan</label>
                            <textarea name="description" rows="3" placeholder="Tuliskan petunjuk pengerjaan tugas di sini..." class="w-full px-3 py-2 rounded-lg border border-gray-200 text-sm outline-none focus:border-purple-500"></textarea>
                        </div>

                        <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 dashed">
                            <label class="block text-xs font-semibold text-gray-700 mb-2"><i class="fas fa-paperclip text-gray-400 mr-1"></i> Lampirkan File Soal (Opsional)</label>
                            <input type="file" name="attachment_file" class="w-full text-xs text-gray-500 file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-purple-100 file:text-purple-700 hover:file:bg-purple-200">
                        </div>

                        <button type="submit" class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-2.5 px-4 rounded-xl transition text-sm shadow-md flex justify-center items-center">
                            <i class="fas fa-paper-plane mr-2"></i> Terbitkan Tugas
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: Tabel Daftar Tugas -->
        <div class="xl:col-span-2">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
                <div class="p-6 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-tasks text-purple-600 mr-2"></i> Daftar Tugas Aktif</h3>
                </div>
                
                <div class="p-0 overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="text-gray-500 bg-white border-b border-gray-200">
                                <th class="py-4 px-6 font-semibold">Informasi Tugas</th>
                                <th class="py-4 px-6 font-semibold">Kelas Tujuan</th>
                                <th class="py-4 px-6 font-semibold">Tenggat Waktu</th>
                                <th class="py-4 px-6 font-semibold text-center">Progress</th>
                                <th class="py-4 px-6 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($assignments as $assignment)
                            <tr class="border-b border-gray-50 hover:bg-gray-50/80 transition">
                                <td class="py-4 px-6">
                                    <h4 class="font-bold text-gray-800 mb-1">{{ $assignment->title }}</h4>
                                    <p class="text-xs text-purple-600 font-semibold">{{ $assignment->course->title ?? 'E-Book Terhapus' }}</p>
                                </td>
                                <td class="py-4 px-6 font-bold text-gray-700">
                                    {{ $assignment->classroom->grade_level ?? '' }} {{ $assignment->classroom->name ?? 'Kelas Terhapus' }}
                                </td>
                                <td class="py-4 px-6">
                                    @php
                                        $deadline = \Carbon\Carbon::parse($assignment->deadline_date);
                                        $isOverdue = now() > $deadline;
                                    @endphp
                                    <div class="flex flex-col">
                                        <span class="font-bold {{ $isOverdue ? 'text-red-500' : 'text-gray-700' }}">
                                            {{ $deadline->format('d M Y, H:i') }}
                                        </span>
                                        @if($isOverdue)
                                            <span class="text-[10px] font-bold text-red-500 uppercase">Kedaluwarsa</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    @php
                                        $totalSiswa = $assignment->classroom->users->where('role_id', 4)->count() ?? 0; // Role 4 adalah asumsi ID Siswa
                                        $sudahKumpul = $assignment->submissions->count();
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold {{ $sudahKumpul == 0 ? 'bg-gray-100 text-gray-500' : 'bg-green-100 text-green-700' }}">
                                        {{ $sudahKumpul }} Terkumpul
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right flex justify-end items-center space-x-2">
                                    <a href="{{ route('assignments.show', $assignment->id) }}" class="text-purple-600 hover:text-purple-800 bg-purple-50 hover:bg-purple-100 p-2 rounded-lg transition" title="Lihat & Nilai Tugas">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <form action="{{ route('assignments.destroy', $assignment->id) }}" method="POST" onsubmit="return confirm('Hapus tugas ini? Seluruh data jawaban dan nilai siswa untuk tugas ini juga akan terhapus secara permanen.');" class="m-0">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:text-red-600 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition" title="Hapus Tugas">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center">
                                    <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3 text-2xl text-gray-300">
                                        <i class="fas fa-clipboard-list"></i>
                                    </div>
                                    <h3 class="text-base font-bold text-gray-600 mb-1">Belum Ada Tugas</h3>
                                    <p class="text-sm text-gray-400">Buat tugas pertama Anda menggunakan form di sebelah kiri.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection