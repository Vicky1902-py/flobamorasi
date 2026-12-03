<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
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
            \App\Models\Lesson::findOrFail($id);
            \App\Models\LessonCompletion::firstOrCreate([
                'user_id' => auth()->id(),
                'lesson_id' => $id,
            ]);
            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false], 403);
    })->name('siswa.lessons.complete');

    // --- 2. Pengumpulan Tugas LKS dari dalam E-Book Reader ---
    Route::post('/siswa/lessons/{id}/submit', [EbookController::class, 'submitLessonWork'])->name('ebooks.lessons.submit');

    // --- 3. Dashboard Khusus Siswa ---
    Route::get('/siswa/dashboard', function () {
        $user = auth()->user();

        $courses = \App\Models\Course::with(['subject', 'chapters.lessons'])->where('status', 'published')->get();

        $submissions = \App\Models\AssignmentSubmission::where('user_id', $user->id)
            ->whereNotNull('score')
            ->get();

        $lksSubmissions = Schema::hasTable('lesson_submissions')
            ? \App\Models\LessonSubmission::where('user_id', $user->id)->whereNotNull('score')->get()
            : collect();

        $allScores = $submissions->pluck('score')->merge($lksSubmissions->pluck('score'));
        $tugasSelesai = $allScores->count();
        $rataRataNilai = $tugasSelesai > 0 ? round($allScores->avg()) : 0;

        $materiDipelajari = \App\Models\LessonCompletion::where('user_id', $user->id)->count();
        $completedLessonIds = \App\Models\LessonCompletion::where('user_id', $user->id)->pluck('lesson_id')->toArray();

        return view('siswa.dashboard', compact('courses', 'tugasSelesai', 'rataRataNilai', 'materiDipelajari', 'completedLessonIds'));
    })->name('siswa.dashboard');

    // --- 4. Dashboard Superadmin/Admin/Guru ---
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

        // Aktivitas Nyata Sistem
        $recentActivities = collect();
        foreach (\App\Models\LessonCompletion::with(['user', 'lesson'])->latest()->take(5)->get() as $lc) {
            $recentActivities->push([
                'category' => 'Belajar Materi',
                'title' => ($lc->user->name ?? 'Siswa') . ' membaca "' . ($lc->lesson->title ?? 'Materi') . '"',
                'actor' => $lc->user->name ?? 'Siswa',
                'time' => $lc->created_at,
                'color' => 'border-blue-400',
            ]);
        }
        foreach (\App\Models\AssignmentSubmission::with(['user', 'assignment'])->latest()->take(5)->get() as $sub) {
            $recentActivities->push([
                'category' => 'Pengumpulan Tugas',
                'title' => ($sub->user->name ?? 'Siswa') . ' mengumpulkan "' . ($sub->assignment->title ?? 'Tugas') . '"',
                'actor' => $sub->user->name ?? 'Siswa',
                'time' => $sub->created_at,
                'color' => 'border-purple-500',
            ]);
        }
        foreach (\App\Models\Message::with('sender')->latest()->take(5)->get() as $msg) {
            $recentActivities->push([
                'category' => $msg->classroom_id ? 'Diskusi Kelas' : 'Live Chat',
                'title' => ($msg->sender->name ?? 'Pengguna') . ': ' . \Illuminate\Support\Str::limit($msg->body, 45),
                'actor' => $msg->sender->name ?? 'Pengguna',
                'time' => $msg->created_at,
                'color' => 'border-green-500',
            ]);
        }
        $recentActivities = $recentActivities->sortByDesc('time')->values();

        // Grafik Aktivitas 7 Hari Terakhir Nyata (Kombinasi belajar, tugas & chat)
        $chartLabels = [];
        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $chartLabels[] = $day->translatedFormat('D');
            $dayStr = $day->toDateString();
            $countDay = \App\Models\LessonCompletion::whereDate('created_at', $dayStr)->count()
                + \App\Models\AssignmentSubmission::whereDate('created_at', $dayStr)->count()
                + \App\Models\Message::whereDate('created_at', $dayStr)->count();
            $chartData[] = $countDay;
        }

        return view('dashboard', compact(
            'totalUsers',
            'totalStudents',
            'totalClassrooms',
            'totalEbooks',
            'latestEbooks',
            'latestLessons',
            'recentActivities',
            'chartLabels',
            'chartData'
        ));
    })->name('dashboard');

    // --- 5. Menu About & Profil Pengembang ---
    Route::get('/about', [AboutController::class, 'index'])->name('about.index');

    // --- 6. Rute Baca E-Book & Streaming PDF (Mendukung Range Request > 25 MB) ---
    Route::get('/ebooks/{id}/read', [EbookController::class, 'show'])->name('ebooks.show');
    Route::get('/ebooks/{id}/cover-pdf', [EbookController::class, 'streamCourseCoverPdf'])->name('ebooks.cover.pdf');
    Route::get('/lessons/{id}/pdf', [EbookController::class, 'streamLessonPdf'])->name('ebooks.lessons.pdf');

    // --- 7. Rute Tugas untuk Siswa ---
    Route::get('/siswa/assignments', [AssignmentController::class, 'index'])->name('siswa.assignments.index');
    Route::post('/siswa/assignments/{id}/submit', [AssignmentController::class, 'submit'])->name('siswa.assignments.submit');

    // --- 8. Rute Live Chat Multifungsi ---
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/send', [ChatController::class, 'store'])->name('chat.send');
    Route::get('/chat/messages', [ChatController::class, 'getMessages'])->name('chat.messages');
    Route::post('/chat/typing', [ChatController::class, 'typing'])->name('chat.typing');
    Route::delete('/chat/messages/{id}', [ChatController::class, 'destroy'])->name('chat.destroy');
    Route::put('/chat/messages/{id}', [ChatController::class, 'update'])->name('chat.update');

    // --- 9. Rute Notifikasi Device & Web Push ---
    Route::post('/push/subscribe', [PushNotificationController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushNotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::post('/push/test', [PushNotificationController::class, 'test'])->name('push.test');
    Route::get('/chat/unread-summary', [PushNotificationController::class, 'unreadSummary'])->name('chat.unread-summary');

});


// ==========================================
// AREA MANAJEMEN E-BOOK & PENUGASAN (SUPERADMIN, ADMIN & GURU)
// ==========================================
Route::middleware(['auth', 'role:Superadmin,Admin,Guru'])->group(function () {

    // Pustaka E-Book & Builder
    Route::get('/ebooks', [EbookController::class, 'index'])->name('ebooks.index');
    Route::post('/ebooks', [EbookController::class, 'store'])->name('ebooks.store');
    Route::put('/ebooks/{id}', [EbookController::class, 'update'])->name('ebooks.update');
    Route::delete('/ebooks/{id}', [EbookController::class, 'destroy'])->name('ebooks.destroy');

    Route::get('/ebooks/{id}/builder', [EbookController::class, 'builder'])->name('ebooks.builder');
    Route::post('/ebooks/upload-chunk', [EbookController::class, 'uploadChunk'])->name('ebooks.upload-chunk');
    Route::post('/ebooks/{id}/chapters', [EbookController::class, 'storeChapter'])->name('ebooks.chapters.store');
    Route::put('/chapters/{id}', [EbookController::class, 'updateChapter'])->name('ebooks.chapters.update');
    Route::delete('/chapters/{id}', [EbookController::class, 'destroyChapter'])->name('ebooks.chapters.destroy');
    Route::post('/chapters/{id}/lessons', [EbookController::class, 'storeLesson'])->name('ebooks.lessons.store');
    Route::put('/lessons/{id}', [EbookController::class, 'updateLesson'])->name('ebooks.lessons.update');
    Route::delete('/lessons/{id}', [EbookController::class, 'destroyLesson'])->name('ebooks.lessons.destroy');
    Route::post('/lesson-submissions/{id}/grade', [EbookController::class, 'gradeLessonSubmission'])->name('ebooks.lessons.grade');

    // Manajemen Penugasan / LKS
    Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
    Route::get('/assignments/{id}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::put('/assignments/{id}', [AssignmentController::class, 'update'])->name('assignments.update');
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
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

    // Data Induk Akademik
    Route::get('/academics', [AcademicController::class, 'index'])->name('academics.index');
    Route::post('/academics/classrooms', [AcademicController::class, 'storeClassroom'])->name('academics.classrooms.store');
    Route::get('/academics/classrooms/{id}', [AcademicController::class, 'showClassroom'])->name('academics.classrooms.show');
    Route::put('/academics/classrooms/{id}', [AcademicController::class, 'updateClassroom'])->name('academics.classrooms.update');
    Route::delete('/academics/classrooms/{id}', [AcademicController::class, 'destroyClassroom'])->name('academics.classrooms.destroy');
    Route::post('/academics/subjects', [AcademicController::class, 'storeSubject'])->name('academics.subjects.store');
    Route::put('/academics/subjects/{id}', [AcademicController::class, 'updateSubject'])->name('academics.subjects.update');
    Route::delete('/academics/subjects/{id}', [AcademicController::class, 'destroySubject'])->name('academics.subjects.destroy');

});
