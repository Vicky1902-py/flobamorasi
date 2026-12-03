<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Chapter;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\LessonSubmission;
use App\Models\Message;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComprehensiveFixTest extends TestCase
{
    use RefreshDatabase;

    private array $createdPublicFiles = [];
    private Role $superadminRole;
    private Role $adminRole;
    private Role $guruRole;
    private Role $siswaRole;
    private Classroom $classroomA;
    private Classroom $classroomB;
    private Subject $subject;
    private User $admin;
    private User $guru;
    private User $siswaA;
    private User $siswaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadminRole = Role::create(['name' => 'Superadmin']);
        $this->adminRole = Role::create(['name' => 'Admin']);
        $this->guruRole = Role::create(['name' => 'Guru']);
        $this->siswaRole = Role::create(['name' => 'Siswa']);

        $this->classroomA = Classroom::create([
            'name' => 'IPS 1',
            'grade_level' => 'XI',
            'department' => 'SEJARAH',
        ]);
        $this->classroomB = Classroom::create([
            'name' => 'IPA 1',
            'grade_level' => 'XI',
            'department' => 'MIPA',
        ]);

        $this->subject = Subject::create([
            'code' => 'SEJ-11',
            'name' => 'Sejarah Indonesia',
            'description' => 'Sejarah Nasional',
        ]);

        Theme::create([
            'name' => 'Flobamorasi Blue',
            'primary_color' => '#0ea9f1',
            'secondary_color' => '#ffffff',
            'font_family' => 'Poppins',
            'is_active' => true,
        ]);

        Setting::create(['group' => 'general', 'key' => 'app_name', 'value' => 'Flobamorasi LMS']);

        $this->admin = User::create([
            'name' => 'Admin Sekolah',
            'username' => 'admin_sekolah',
            'email' => 'admin@sekolah.local',
            'password' => 'secret123',
            'role_id' => $this->adminRole->id,
            'status' => 'active',
        ]);

        $this->guru = User::create([
            'name' => 'Guru Pengajar',
            'username' => 'guru_sejarah',
            'email' => 'guru@sekolah.local',
            'password' => 'secret123',
            'role_id' => $this->guruRole->id,
            'status' => 'active',
        ]);

        $this->siswaA = User::create([
            'name' => 'Siswa Kelas A',
            'username' => 'siswa_a',
            'email' => 'siswa_a@sekolah.local',
            'password' => 'secret123',
            'role_id' => $this->siswaRole->id,
            'classroom_id' => $this->classroomA->id,
            'status' => 'active',
        ]);

        $this->siswaB = User::create([
            'name' => 'Siswa Kelas B',
            'username' => 'siswa_b',
            'email' => 'siswa_b@sekolah.local',
            'password' => 'secret123',
            'role_id' => $this->siswaRole->id,
            'classroom_id' => $this->classroomB->id,
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdPublicFiles as $path) {
            if (File::exists($path)) {
                File::delete($path);
            }
        }
        parent::tearDown();
    }

    private function createDummyPdfInPublic(string $relativePath, string $content = "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF"): string
    {
        $fullPath = public_path($relativePath);
        File::ensureDirectoryExists(dirname($fullPath));
        File::put($fullPath, $content);
        $this->createdPublicFiles[] = $fullPath;
        return $fullPath;
    }

    public function test_pdf_cover_url_encoded_lesson_and_text_pdf_legacy_lessons_all_open_and_stream(): void
    {
        $coverRel = 'images/ebooks/cover_dokumen_uji.pdf';
        $lessonRel = 'files/lessons/Modul Sejarah Lokal NTT.pdf';
        $this->createDummyPdfInPublic($coverRel, "%PDF-1.4\nCOVER_PDF_BYTES_0123456789\n%%EOF");
        $this->createDummyPdfInPublic($lessonRel, "%PDF-1.4\nLESSON_PDF_BYTES_0123456789\n%%EOF");

        $course = Course::create([
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'title' => 'E-Book PDF Lengkap',
            'description' => 'Deskripsi singkat',
            'cover_image' => $coverRel,
            'status' => 'published',
        ]);

        $chapter = Chapter::create([
            'course_id' => $course->id,
            'title' => 'Bab PDF',
            'sort_order' => 1,
        ]);

        // Legacy lesson saved with type='text' yet media_url points to a PDF with spaces (URL encoded)
        $legacyPdfLesson = Lesson::create([
            'chapter_id' => $chapter->id,
            'title' => 'Materi PDF Salah Tipe',
            'type' => 'text',
            'content' => 'Catatan pengantar.',
            'media_url' => 'https://flobamorasi.my.id/files/lessons/Modul%20Sejarah%20Lokal%20NTT.pdf',
            'sort_order' => 1,
        ]);

        // Uploading a PDF with type='text' via storeLesson must auto-upgrade type to 'document'
        $this->actingAs($this->admin);
        $uploadedPdf = UploadedFile::fake()->create('modul_baru.pdf', 32, 'application/pdf');
        $storeLessonRes = $this->post(route('ebooks.lessons.store', $chapter->id), [
            'title' => 'Materi Auto Upgrade PDF',
            'type' => 'text',
            'document_file' => $uploadedPdf,
            'sort_order' => 2,
        ]);
        $storeLessonRes->assertRedirect();
        $autoUpgradedLesson = Lesson::where('title', 'Materi Auto Upgrade PDF')->firstOrFail();
        $this->assertSame('document', $autoUpgradedLesson->type);
        $this->createdPublicFiles[] = public_path(ltrim((string) parse_url($autoUpgradedLesson->media_url, PHP_URL_PATH), '/'));

        // Admin must see all courses in builder/index
        $this->get(route('ebooks.index'))->assertStatus(200)->assertSee('E-Book PDF Lengkap');

        // Student dashboard must NOT emit <img src="...cover_dokumen_uji.pdf">
        $this->actingAs($this->siswaA);
        $dashRes = $this->get(route('siswa.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertDontSee('cover_dokumen_uji.pdf"');

        // Reader (Desktop + Mobile) must expose PDF cover and open legacy type='text' PDF lesson cleanly
        $desktopRead = $this->get(route('ebooks.show', $course->id));
        $desktopRead->assertStatus(200);
        $desktopRead->assertSee('Dokumen Utama (PDF)');
        $desktopRead->assertSee(route('ebooks.cover.pdf', $course->id));
        $desktopRead->assertSee(route('ebooks.lessons.pdf', $legacyPdfLesson->id));

        $mobileRead = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148'])
            ->get(route('ebooks.show', $course->id));
        $mobileRead->assertStatus(200);
        $mobileRead->assertSee('Dokumen Utama Buku (PDF)');
        $mobileRead->assertSee(route('ebooks.lessons.pdf', $legacyPdfLesson->id));

        // Cover PDF stream (200 & 206 Byte-Range)
        $coverStream = $this->get(route('ebooks.cover.pdf', $course->id));
        $coverStream->assertStatus(200);
        $coverStream->assertHeader('Content-Type', 'application/pdf');
        $coverStream->assertHeader('Accept-Ranges', 'bytes');

        // URL-encoded filename with spaces stream (206 Byte-Range)
        $rangeStream = $this->withHeaders(['Range' => 'bytes=0-15'])->get(route('ebooks.lessons.pdf', $legacyPdfLesson->id));
        $rangeStream->assertStatus(206);
        $this->assertSame('%PDF-1.4' . "\n" . 'LESSON_', $rangeStream->streamedContent());
    }

    public function test_interactive_lks_submission_and_teacher_grading_flow_on_desktop_and_mobile(): void
    {
        $course = Course::create([
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'title' => 'E-Book LKS',
            'status' => 'published',
        ]);
        $chapter = Chapter::create(['course_id' => $course->id, 'title' => 'Bab 1', 'sort_order' => 1]);
        $lksLesson = Lesson::create([
            'chapter_id' => $chapter->id,
            'title' => 'LKS Refleksi Sejarah',
            'type' => 'interactive',
            'content' => 'Jawablah pertanyaan refleksi berikut.',
            'sort_order' => 1,
        ]);

        // Siswa submits LKS via dedicated route
        $this->actingAs($this->siswaA);
        $file = UploadedFile::fake()->create('jawaban_lks.pdf', 20, 'application/pdf');
        $subRes = $this->post(route('ebooks.lessons.submit', $lksLesson->id), [
            'answer_text' => 'Kerajaan di NTT berkembang melalui jalur maritim.',
            'answer_file' => $file,
        ]);
        $subRes->assertRedirect()->assertSessionHas('success');

        $submission = LessonSubmission::where('lesson_id', $lksLesson->id)->where('user_id', $this->siswaA->id)->firstOrFail();
        $this->createdPublicFiles[] = public_path($submission->answer_file_url);

        // Lesson completion validates real lesson ID
        $this->postJson(route('siswa.lessons.complete', $lksLesson->id))->assertStatus(200)->assertJson(['success' => true]);
        $this->postJson(route('siswa.lessons.complete', 99999))->assertStatus(404);

        // Student sees submitted answer in both Desktop & Mobile Reader
        $this->get(route('ebooks.show', $course->id))->assertStatus(200)->assertSee('Kerajaan di NTT berkembang melalui jalur maritim.');
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Mobile Safari/537.36'])
            ->get(route('ebooks.show', $course->id))
            ->assertStatus(200)
            ->assertSee('Kerajaan di NTT berkembang melalui jalur maritim.');

        // Guru views & grades LKS in Builder (Desktop + Mobile)
        $this->actingAs($this->guru);
        $this->get(route('ebooks.builder', $course->id))->assertStatus(200)->assertSee('Jawaban (1)');
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Mobile Safari/537.36'])
            ->get(route('ebooks.builder', $course->id))
            ->assertStatus(200)
            ->assertSee('Simpan Nilai LKS');

        $this->post(route('ebooks.lessons.grade', $submission->id), [
            'score' => 92,
            'teacher_feedback' => 'Analisis sangat baik!',
        ])->assertRedirect()->assertSessionHas('success');

        $submission->refresh();
        $this->assertSame(92, (int) $submission->score);
        $this->assertSame('Analisis sangat baik!', $submission->teacher_feedback);

        // Combined LKS grade reflects on Student Dashboard
        $this->actingAs($this->siswaA);
        $dashRes = $this->get(route('siswa.dashboard'));
        $dashRes->assertStatus(200)->assertViewHas('rataRataNilai', 92);
    }

    public function test_ebook_chapter_lesson_edit_and_file_cleanup_on_delete(): void
    {
        $this->actingAs($this->guru);

        $course = Course::create([
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'title' => 'Draft Awal',
            'status' => 'draft',
        ]);

        // Edit E-Book metadata & publish
        $this->put(route('ebooks.update', $course->id), [
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'title' => 'Modul Terbit Revisi',
            'description' => 'Deskripsi terbaru',
            'status' => 'published',
        ])->assertRedirect();

        $course->refresh();
        $this->assertSame('Modul Terbit Revisi', $course->title);
        $this->assertSame('published', $course->status);

        // Create, edit & delete chapters
        $ch1 = Chapter::create(['course_id' => $course->id, 'title' => 'Bab Lama', 'sort_order' => 1]);
        $ch2 = Chapter::create(['course_id' => $course->id, 'title' => 'Bab Hapus', 'sort_order' => 2]);

        $this->put(route('ebooks.chapters.update', $ch1->id), [
            'title' => 'Bab Pertama Revisi',
            'sort_order' => 1,
        ])->assertRedirect();
        $this->assertSame('Bab Pertama Revisi', $ch1->fresh()->title);

        $lessonRel = 'files/lessons/hapus_saat_kursus_dihapus.pdf';
        $lessonAbs = $this->createDummyPdfInPublic($lessonRel);
        $lesson = Lesson::create([
            'chapter_id' => $ch1->id,
            'title' => 'Materi Awal',
            'type' => 'document',
            'media_url' => $lessonRel,
            'sort_order' => 1,
        ]);

        // Edit lesson
        $this->put(route('ebooks.lessons.update', $lesson->id), [
            'title' => 'Materi Revisi',
            'type' => 'document',
            'content' => 'Ringkasan diperbarui',
            'sort_order' => 3,
        ])->assertRedirect();
        $this->assertSame('Materi Revisi', $lesson->fresh()->title);

        // Deleting chapter removes chapter and lesson
        $lessonInCh2Rel = 'files/lessons/hapus_bab.pdf';
        $lessonInCh2Abs = $this->createDummyPdfInPublic($lessonInCh2Rel);
        Lesson::create([
            'chapter_id' => $ch2->id,
            'title' => 'Materi Ch2',
            'type' => 'document',
            'media_url' => $lessonInCh2Rel,
            'sort_order' => 1,
        ]);
        $this->delete(route('ebooks.chapters.destroy', $ch2->id))->assertRedirect();
        $this->assertDatabaseMissing('chapters', ['id' => $ch2->id]);
        $this->assertFileDoesNotExist($lessonInCh2Abs);

        // Deleting course cleans up remaining lesson files on disk
        $this->delete(route('ebooks.destroy', $course->id))->assertRedirect();
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertFileDoesNotExist($lessonAbs);
    }

    public function test_users_academics_edit_and_real_classroom_student_stats(): void
    {
        $this->actingAs($this->admin);

        // Update user without changing password
        $oldHash = $this->siswaB->password;
        $this->put(route('users.update', $this->siswaB->id), [
            'name' => 'Siswa B Revisi',
            'username' => 'siswa_b',
            'email' => 'siswa_b@sekolah.local',
            'role_id' => $this->siswaRole->id,
            'classroom_id' => $this->classroomA->id,
            'status' => 'inactive',
            'password' => '',
        ])->assertRedirect()->assertSessionHas('success');

        $this->siswaB->refresh();
        $this->assertSame('Siswa B Revisi', $this->siswaB->name);
        $this->assertSame($this->classroomA->id, $this->siswaB->classroom_id);
        $this->assertSame('inactive', $this->siswaB->status);
        $this->assertSame($oldHash, $this->siswaB->password);

        // Update password when provided
        $this->put(route('users.update', $this->siswaB->id), [
            'name' => 'Siswa B Revisi',
            'username' => 'siswa_b',
            'email' => 'siswa_b@sekolah.local',
            'role_id' => $this->siswaRole->id,
            'classroom_id' => $this->classroomA->id,
            'status' => 'active',
            'password' => 'newpass999',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('newpass999', $this->siswaB->fresh()->password));

        // Update Subject & Classroom
        $this->put(route('academics.subjects.update', $this->subject->id), [
            'code' => 'SEJ-11-REV',
            'name' => 'Sejarah Peminatan',
            'description' => 'Mapel revisi',
        ])->assertRedirect();
        $this->assertSame('Sejarah Peminatan', $this->subject->fresh()->name);

        $this->put(route('academics.classrooms.update', $this->classroomA->id), [
            'grade_level' => 'XII',
            'name' => 'IPS Unggulan',
            'department' => 'HUMANIORA',
        ])->assertRedirect();
        $this->assertSame('IPS Unggulan', $this->classroomA->fresh()->name);

        // Seed real assignment score + LKS score + lesson completion for siswaA
        $course = Course::create([
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'title' => 'Kursus Stats',
            'status' => 'published',
        ]);
        $chapter = Chapter::create(['course_id' => $course->id, 'title' => 'Bab', 'sort_order' => 1]);
        $lesson = Lesson::create(['chapter_id' => $chapter->id, 'title' => 'LKS Stats', 'type' => 'interactive', 'sort_order' => 1]);
        LessonCompletion::create(['user_id' => $this->siswaA->id, 'lesson_id' => $lesson->id]);
        LessonSubmission::create(['lesson_id' => $lesson->id, 'user_id' => $this->siswaA->id, 'score' => 88]);

        $assign = Assignment::create([
            'course_id' => $course->id,
            'classroom_id' => $this->classroomA->id,
            'title' => 'Tugas Stats',
            'deadline_date' => now()->addDays(2),
        ]);
        AssignmentSubmission::create(['assignment_id' => $assign->id, 'user_id' => $this->siswaA->id, 'score' => 84]);

        $detailRes = $this->get(route('academics.classrooms.show', $this->classroomA->id));
        $detailRes->assertStatus(200);
        $detailRes->assertDontSee('Belum ada kuis');
        $detailRes->assertSee('84');
        $detailRes->assertSee('88');

        $mobileDetail = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148'])
            ->get(route('academics.classrooms.show', $this->classroomA->id));
        $mobileDetail->assertStatus(200)->assertSee('84')->assertSee('88')->assertSee('1 selesai');
    }

    public function test_assignment_edit_cleanup_and_overdue_submission_ui_guard(): void
    {
        $course = Course::create([
            'subject_id' => $this->subject->id,
            'teacher_id' => $this->guru->id,
            'title' => 'E-Book Tugas',
            'status' => 'published',
        ]);

        $oldAttachRel = 'files/assignments/soal_lama.pdf';
        $oldAttachAbs = $this->createDummyPdfInPublic($oldAttachRel);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'classroom_id' => $this->classroomA->id,
            'title' => 'Tugas Awal',
            'description' => 'Deskripsi awal',
            'deadline_date' => now()->addDays(3),
            'attachment_url' => $oldAttachRel,
        ]);

        // Edit assignment with replacement attachment
        $this->actingAs($this->guru);
        $newPdf = UploadedFile::fake()->create('soal_baru.pdf', 15, 'application/pdf');
        $this->put(route('assignments.update', $assignment->id), [
            'title' => 'Tugas Revisi',
            'course_id' => $course->id,
            'classroom_id' => $this->classroomA->id,
            'deadline_date' => now()->subHour()->format('Y-m-d\TH:i'), // set overdue
            'description' => 'Deskripsi baru',
            'attachment_file' => $newPdf,
        ])->assertRedirect()->assertSessionHas('success');

        $assignment->refresh();
        $this->assertSame('Tugas Revisi', $assignment->title);
        $this->assertFileDoesNotExist($oldAttachAbs);
        $this->createdPublicFiles[] = public_path($assignment->attachment_url);

        // Existing ungraded submission on now-overdue assignment
        $studentAnswerRel = 'files/submissions/jawaban_hapus.pdf';
        $studentAnswerAbs = $this->createDummyPdfInPublic($studentAnswerRel);
        AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'user_id' => $this->siswaA->id,
            'answer_text' => 'Jawaban lama',
            'answer_file_url' => $studentAnswerRel,
            'score' => null,
        ]);

        // Desktop & mobile student assignment views must NOT render "Perbarui Jawaban" past deadline
        $this->actingAs($this->siswaA);
        $this->get(route('siswa.assignments.index'))
            ->assertStatus(200)
            ->assertDontSee('Perbarui Jawaban')
            ->assertSee('Batas waktu pengumpulan sudah terlewat');

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148'])
            ->get(route('siswa.assignments.index'))
            ->assertStatus(200)
            ->assertDontSee('Perbarui Jawaban')
            ->assertSee('Batas waktu pengumpulan sudah lewat');

        // POST submit is also rejected
        $this->post(route('siswa.assignments.submit', $assignment->id), ['answer_text' => 'Telat'])
            ->assertRedirect()
            ->assertSessionHasErrors('error');

        // Teacher deletes assignment -> cleans both teacher attachment & student submission file
        $this->actingAs($this->guru);
        $teacherAttachmentAbs = public_path($assignment->attachment_url);
        $this->delete(route('assignments.destroy', $assignment->id))->assertRedirect();
        $this->assertFileDoesNotExist($teacherAttachmentAbs);
        $this->assertFileDoesNotExist($studentAnswerAbs);
    }

    public function test_settings_empty_theme_safety_landing_fallback_login_dashboard_and_chat_isolation(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));

        // Empty themes table must not crash SettingsController::update
        Theme::query()->delete();
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $logoFile = UploadedFile::fake()->createWithContent('logo.png', $tinyPng);
        $favFile = UploadedFile::fake()->createWithContent('favicon.png', $tinyPng);

        $this->actingAs($this->admin);
        $setRes = $this->post(route('settings.update'), [
            'app_name' => 'Flobamorasi Digital',
            'app_description' => 'Platform pembelajaran sejarah SMA',
            'contact_email' => 'halo@flobamorasi.my.id',
            'contact_phone' => '081234567890',
            'primary_color' => '#1e40af',
            'logo' => $logoFile,
            'favicon' => $favFile,
        ]);
        $setRes->assertRedirect()->assertSessionHas('success');

        $theme = Theme::first();
        $this->assertNotNull($theme);
        $this->assertSame('#1e40af', $theme->primary_color);
        $this->createdPublicFiles[] = public_path($theme->logo_path);
        $this->createdPublicFiles[] = public_path($theme->favicon_path);

        // Landing page reflects saved theme primary color & logo without requiring landing_* settings
        auth()->logout();
        $welcomeRes = $this->get('/');
        $welcomeRes->assertStatus(200);
        $welcomeRes->assertSee('#1e40af');
        $welcomeRes->assertSee($theme->logo_path);

        // Login page has no dead href="#" links
        $loginHtml = $this->get('/login')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('href="#"', $loginHtml);

        // Student Classroom B isolation in Chat
        $this->actingAs($this->siswaB);
        $this->getJson('/chat/messages?type=group&target_id=' . $this->classroomA->id)->assertStatus(403);
        $this->postJson(route('chat.send'), [
            'classroom_id' => $this->classroomA->id,
            'body' => 'Pesan lintas kelas',
        ])->assertStatus(403);

        // Student Classroom A posts 5 messages -> creates real activities & unread for teacher/admin
        $this->actingAs($this->siswaA);
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(route('chat.send'), [
                'classroom_id' => $this->classroomA->id,
                'body' => "Diskusi nyata nomor {$i}",
            ])->assertStatus(200);
        }

        // Teacher unread summary includes groupUnread (> 0)
        $this->actingAs($this->guru);
        $summary = $this->getJson(route('chat.unread-summary'))->assertStatus(200)->json();
        $this->assertGreaterThanOrEqual(5, $summary['group_unread']);

        // Dashboard renders real activities & "Lihat Semua" button
        $dashRes = $this->get(route('dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('Diskusi nyata nomor 5');
        $dashRes->assertSee('Lihat Semua (');
    }
}
