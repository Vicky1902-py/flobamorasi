<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;

// ==========================================
// HALAMAN PUBLIK (LANDING PAGE CMS)
// ==========================================
Route::get('/', function () {
    try {
        $landing_settings = \App\Models\Setting::where('key', '!=', 'vapid_private_key')
            ->pluck('value', 'key')
            ->toArray();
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
    Route::post('/siswa/lessons/{id}/complete', function ($id) {
        if (auth()->check() && auth()->user()->hasRole('Siswa')) {
            \App\Models\LessonCompletion::firstOrCreate([
                'user_id' => auth()->id(),
                'lesson_id' => $id,
            ]);
            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false], 403);
    })->name('siswa.lessons.complete');

    // --- 2. Dashboard Khusus Siswa ---
    Route::get('/siswa/dashboard', function () {
        $user = auth()->user();

        $courses = \App\Models\Course::with(['subject', 'chapters.lessons'])->where('status', 'published')->get();

        $submissions = \App\Models\AssignmentSubmission::where('user_id', $user->id)
            ->whereNotNull('score')
            ->get();
        $tugasSelesai = $submissions->count();
        $rataRataNilai = $tugasSelesai > 0 ? round($submissions->avg('score')) : 0;

        $materiDipelajari = \App\Models\LessonCompletion::where('user_id', $user->id)->count();
        $completedLessonIds = \App\Models\LessonCompletion::where('user_id', $user->id)->pluck('lesson_id')->toArray();

        return view('siswa.dashboard', compact('courses', 'tugasSelesai', 'rataRataNilai', 'materiDipelajari', 'completedLessonIds'));
    })->name('siswa.dashboard');

    // --- 3. Dashboard Superadmin/Guru ---
    Route::get('/dashboard', function () {
        if (auth()->user()->hasRole('Siswa')) {
            return redirect()->route('siswa.dashboard');
        }

        $totalUsers = \App\Models\User::count();
        $totalStudents = \App\Models\User::whereHas('role', function ($q) {
            $q->where('name', 'Siswa');
        })->count();
        $totalClassrooms = \App\Models\Classroom::count();
        $totalEbooks = \App\Models\Course::count();

        $latestEbooks = \App\Models\Course::with('subject')->latest()->take(3)->get();
        $latestLessons = \App\Models\Lesson::with('chapter.course')->latest()->take(3)->get();

        return view('dashboard', compact('totalUsers', 'totalStudents', 'totalClassrooms', 'totalEbooks', 'latestEbooks', 'latestLessons'));
    })->name('dashboard');

    // --- 4. Menu About & Profil Pengembang ---
    Route::get('/about', [AboutController::class, 'index'])->name('about.index');

    // --- 5. Rute Baca E-Book & Streaming PDF (Mendukung Range Request > 25 MB) ---
    Route::get('/ebooks/{id}/read', [EbookController::class, 'show'])->name('ebooks.show');
    Route::get('/lessons/{id}/pdf', [EbookController::class, 'streamLessonPdf'])->name('ebooks.lessons.pdf');

    // --- 6. Rute Tugas untuk Siswa ---
    Route::get('/siswa/assignments', [AssignmentController::class, 'index'])->name('siswa.assignments.index');
    Route::post('/siswa/assignments/{id}/submit', [AssignmentController::class, 'submit'])->name('siswa.assignments.submit');

    // --- 7. Rute Live Chat Multifungsi ---
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/send', [ChatController::class, 'store'])->name('chat.send');
    Route::get('/chat/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
    Route::post('/chat/typing', [ChatController::class, 'typing'])->name('chat.typing');
    Route::delete('/chat/messages/{id}', [ChatController::class, 'destroy'])->name('chat.destroy');
    Route::put('/chat/messages/{id}', [ChatController::class, 'update'])->name('chat.update');

    // --- 8. Rute Notifikasi Device & Web Push ---
    Route::post('/push/subscribe', [PushNotificationController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushNotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/push/test', [PushNotificationController::class, 'test'])->name('push.test');
    Route::get('/chat/unread-summary', [PushNotificationController::class, 'unreadSummary'])->name('chat.unread-summary');

});


// ==========================================
// AREA MANAJEMEN E-BOOK & PENUGASAN (SUPERADMIN, ADMIN & GURU)
// ==========================================
Route::middleware(['auth', 'role:Superadmin,Admin,Guru'])->group(function () {

    // Pustaka E-Book & Builder (Pembuatan Materi + Chunked Upload)
    Route::get('/ebooks', [EbookController::class, 'index'])->name('ebooks.index');
    Route::post('/ebooks', [EbookController::class, 'store'])->name('ebooks.store');
    Route::delete('/ebooks/{id}', [EbookController::class, 'destroy'])->name('ebooks.destroy');

    Route::get('/ebooks/{id}/builder', [EbookController::class, 'builder'])->name('ebooks.builder');
    Route::post('/ebooks/upload-chunk', [EbookController::class, 'uploadChunk'])->name('ebooks.upload-chunk');
    Route::post('/ebooks/{id}/chapters', [EbookController::class, 'storeChapter'])->name('ebooks.chapters.store');
    Route::post('/chapters/{id}/lessons', [EbookController::class, 'storeLesson'])->name('ebooks.lessons.store');
    Route::delete('/lessons/{id}', [EbookController::class, 'destroyLesson'])->name('ebooks.lessons.destroy');

    // Manajemen Penugasan / LKS
    Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
    Route::get('/assignments/{id}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::delete('/assignments/{id}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
    Route::post('/submissions/{id}/grade', [AssignmentController::class, 'grade'])->name('assignments.grade');

});


// ==========================================
// AREA KHUSUS ADMINISTRATOR (SUPERADMIN & ADMIN)
// ==========================================
Route::middleware(['auth', 'role:Superadmin,Admin'])->group(function () {

    // Pengaturan Sistem
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Kelola Profil Tim Pengembang (Menu About)
    Route::post('/about/developers', [AboutController::class, 'store'])->name('about.store');
    Route::put('/about/developers/{id}', [AboutController::class, 'update'])->name('about.update');
    Route::delete('/about/developers/{id}', [AboutController::class, 'destroy'])->name('about.destroy');

    // Manajemen Pengguna
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

    // Data Induk Akademik
    Route::get('/academics', [AcademicController::class, 'index'])->name('academics.index');
    Route::post('/academics/classrooms', [AcademicController::class, 'storeClassroom'])->name('academics.classrooms.store');
    Route::get('/academics/classrooms/{id}', [AcademicController::class, 'showClassroom'])->name('academics.classrooms.show');
    Route::delete('/academics/classrooms/{id}', [AcademicController::class, 'destroyClassroom'])->name('academics.classrooms.destroy');
    Route::post('/academics/subjects', [AcademicController::class, 'storeSubject'])->name('academics.subjects.store');
    Route::delete('/academics/subjects/{id}', [AcademicController::class, 'destroySubject'])->name('academics.subjects.destroy');

});
