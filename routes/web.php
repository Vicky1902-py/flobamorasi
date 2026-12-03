<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AcademicController;
use App\Http\Controllers\EbookController;

// ==========================================
// HALAMAN PUBLIK (LANDING PAGE CMS)
// ==========================================
Route::get('/', function () {
    try {
        $landing_settings = \App\Models\Setting::pluck('value', 'key')->toArray();
    } catch (\Exception $e) {
        $landing_settings = []; 
    }
    
    return view('welcome', compact('landing_settings'));
});

// ==========================================
// SISTEM AUTENTIKASI
// ==========================================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


// ==========================================
// AREA BERSAMA (BISA DIAKSES SEMUA YANG LOGIN)
// ==========================================
Route::middleware(['auth'])->group(function () {

    // --- 1. Sinyal Perekam Jejak (Learning Trail Tracker) ---
    Route::post('/siswa/lessons/{id}/complete', function($id) {
        if(auth()->check() && auth()->user()->hasRole('Siswa')) {
            \App\Models\LessonCompletion::firstOrCreate([
                'user_id' => auth()->id(),
                'lesson_id' => $id
            ]);
            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false], 403);
    })->name('siswa.lessons.complete');


    // --- 2. Dashboard Khusus Siswa (Update Kalkulasi Progres) ---
    Route::get('/siswa/dashboard', function () {
        $user = auth()->user();
        
        // Ambil daftar E-Book beserta relasi ke Bab dan Materi untuk hitung total
        $courses = \App\Models\Course::with(['subject', 'chapters.lessons'])->where('status', 'published')->get();
        
        // Statistik Penugasan
        $submissions = \App\Models\AssignmentSubmission::where('user_id', $user->id)
                                                       ->whereNotNull('score')
                                                       ->get();
        $tugasSelesai = $submissions->count();
        $rataRataNilai = $tugasSelesai > 0 ? round($submissions->avg('score')) : 0;
        
        // STATISTIK PROGRES MATERI (BARU)
        // Hitung total materi (Bab/Artikel) yang sudah dibuka/dibaca
        $materiDipelajari = \App\Models\LessonCompletion::where('user_id', $user->id)->count();

        // Ambil ID materi apa saja yang sudah dibaca (untuk logika Progress Bar)
        $completedLessonIds = \App\Models\LessonCompletion::where('user_id', $user->id)->pluck('lesson_id')->toArray();
        
        return view('siswa.dashboard', compact('courses', 'tugasSelesai', 'rataRataNilai', 'materiDipelajari', 'completedLessonIds'));
    })->name('siswa.dashboard');

    // 2. Dashboard Superadmin/Guru
    Route::get('/dashboard', function () {
        if(auth()->user()->hasRole('Siswa')) {
            return redirect()->route('siswa.dashboard');
        }

        $totalUsers = \App\Models\User::count();
        $totalStudents = \App\Models\User::whereHas('role', function($q){ $q->where('name', 'Siswa'); })->count();
        $totalClassrooms = \App\Models\Classroom::count();
        $totalEbooks = \App\Models\Course::count();
        
        $latestEbooks = \App\Models\Course::with('subject')->latest()->take(3)->get();
        $latestLessons = \App\Models\Lesson::with('chapter.course')->latest()->take(3)->get();

        return view('dashboard', compact('totalUsers', 'totalStudents', 'totalClassrooms', 'totalEbooks', 'latestEbooks', 'latestLessons'));
    })->name('dashboard');

    // 3. RUTE BACA E-BOOK (READER)
    // Sekarang Siswa, Guru, dan Admin bisa mengakses halaman baca ini!
    Route::get('/ebooks/{id}/read', [EbookController::class, 'show'])->name('ebooks.show');
    
    // --- RUTE TUGAS UNTUK SISWA ---
    Route::get('/siswa/assignments', [App\Http\Controllers\AssignmentController::class, 'index'])->name('siswa.assignments.index');
    Route::post('/siswa/assignments/{id}/submit', [App\Http\Controllers\AssignmentController::class, 'submit'])->name('siswa.assignments.submit');
    
    // --- RUTE LIVE CHAT MULTIFUNGSI ---
    Route::get('/chat', [\App\Http\Controllers\ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/send', [\App\Http\Controllers\ChatController::class, 'store'])->name('chat.send');
    Route::get('/chat/messages', [\App\Http\Controllers\ChatController::class, 'getMessages'])->name('chat.messages');
    Route::post('/chat/typing', [\App\Http\Controllers\ChatController::class, 'typing'])->name('chat.typing');
    // TAMBAHAN BARU: Rute Hapus dan Edit Pesan
    Route::delete('/chat/messages/{id}', [\App\Http\Controllers\ChatController::class, 'destroy'])->name('chat.destroy');
    Route::put('/chat/messages/{id}', [\App\Http\Controllers\ChatController::class, 'update'])->name('chat.update');

});


// ==========================================
// AREA KHUSUS MANAJEMEN (SUPERADMIN & GURU)
// ==========================================
Route::middleware(['auth', 'role:Superadmin'])->group(function () {
    
    // 1. Pengaturan Sistem
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    
    // 2. Manajemen Pengguna
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    
    // 3. Data Induk Akademik
    Route::get('/academics', [AcademicController::class, 'index'])->name('academics.index');
    Route::post('/academics/classrooms', [AcademicController::class, 'storeClassroom'])->name('academics.classrooms.store');
    
    // ---> RUTE BARU: DETAIL KELAS DITAMBAHKAN DI SINI <---
    Route::get('/academics/classrooms/{id}', [AcademicController::class, 'showClassroom'])->name('academics.classrooms.show');
    
    Route::delete('/academics/classrooms/{id}', [AcademicController::class, 'destroyClassroom'])->name('academics.classrooms.destroy');
    Route::post('/academics/subjects', [AcademicController::class, 'storeSubject'])->name('academics.subjects.store');
    Route::delete('/academics/subjects/{id}', [AcademicController::class, 'destroySubject'])->name('academics.subjects.destroy');
    
    // 4. Pustaka E-Book & Builder (Pembuatan Materi)
    Route::get('/ebooks', [EbookController::class, 'index'])->name('ebooks.index');
    Route::post('/ebooks', [EbookController::class, 'store'])->name('ebooks.store');
    Route::delete('/ebooks/{id}', [EbookController::class, 'destroy'])->name('ebooks.destroy');
    
    Route::get('/ebooks/{id}/builder', [EbookController::class, 'builder'])->name('ebooks.builder');
    Route::post('/ebooks/{id}/chapters', [EbookController::class, 'storeChapter'])->name('ebooks.chapters.store');
    Route::post('/chapters/{id}/lessons', [EbookController::class, 'storeLesson'])->name('ebooks.lessons.store');
    Route::delete('/lessons/{id}', [EbookController::class, 'destroyLesson'])->name('ebooks.lessons.destroy');
    
    // 5. Manajemen Penugasan / LKS
    Route::get('/assignments', [App\Http\Controllers\AssignmentController::class, 'index'])->name('assignments.index');
    Route::post('/assignments', [App\Http\Controllers\AssignmentController::class, 'store'])->name('assignments.store');
    Route::get('/assignments/{id}', [App\Http\Controllers\AssignmentController::class, 'show'])->name('assignments.show');
    Route::delete('/assignments/{id}', [App\Http\Controllers\AssignmentController::class, 'destroy'])->name('assignments.destroy');
    Route::post('/submissions/{id}/grade', [App\Http\Controllers\AssignmentController::class, 'grade'])->name('assignments.grade');
    
});