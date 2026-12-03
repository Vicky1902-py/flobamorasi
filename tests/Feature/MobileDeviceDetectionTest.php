<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Chapter;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileDeviceDetectionTest extends TestCase
{
    use RefreshDatabase;

    private const ANDROID_UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36';
    private const IPHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1';
    private const DESKTOP_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    private User $admin;
    private User $siswa;
    private Classroom $classroom;
    private Course $course;
    private Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        $superadminRole = Role::create(['name' => 'Superadmin']);
        Role::create(['name' => 'Admin']);
        Role::create(['name' => 'Guru']);
        $siswaRole = Role::create(['name' => 'Siswa']);

        $this->classroom = Classroom::create([
            'name' => 'IPS 1',
            'grade_level' => 'XI',
            'department' => 'SEJARAH',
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
            'name' => 'Admin Mobile Test',
            'username' => 'admin_mob',
            'email' => 'admin_mob@test.local',
            'password' => 'password123',
            'role_id' => $superadminRole->id,
            'status' => 'active',
        ]);

        $this->siswa = User::create([
            'name' => 'Siswa Mobile Test',
            'username' => 'siswa_mob',
            'email' => 'siswa_mob@test.local',
            'password' => 'password123',
            'role_id' => $siswaRole->id,
            'classroom_id' => $this->classroom->id,
            'status' => 'active',
        ]);

        $subject = Subject::create(['code' => 'SJR-MOB', 'name' => 'Sejarah Kupang']);
        $this->course = Course::create([
            'subject_id' => $subject->id,
            'teacher_id' => $this->admin->id,
            'title' => 'E-Book Sejarah Mobile',
            'status' => 'published',
        ]);
        $chapter = Chapter::create(['course_id' => $this->course->id, 'title' => 'Bab 1', 'sort_order' => 1]);
        Lesson::create(['chapter_id' => $chapter->id, 'title' => 'Materi Teks', 'type' => 'text', 'content' => 'Halo', 'sort_order' => 1]);

        $this->assignment = Assignment::create([
            'course_id' => $this->course->id,
            'classroom_id' => $this->classroom->id,
            'title' => 'Tugas Mobile 1',
            'deadline_date' => now()->addDays(2),
        ]);
    }

    public function test_smart_device_detection_switches_between_desktop_and_mobile_views(): void
    {
        // 1. Desktop User-Agent renders desktop views
        $desktopHome = $this->withHeaders(['User-Agent' => self::DESKTOP_UA])->get('/');
        $desktopHome->assertStatus(200);
        $desktopHome->assertDontSee('Lihat Versi Desktop');
        $desktopHome->assertSee('Novri Sulyintho Benu');

        // 2. Mobile Android User-Agent renders mobile views sequentially without stale finder cache
        $mobileHome = $this->withHeaders(['User-Agent' => self::ANDROID_UA])->get('/');
        $mobileHome->assertStatus(200);
        $mobileHome->assertSee('Lihat Versi Desktop');
        $mobileHome->assertSee('Novri Sulyintho Benu');

        // 3. Mobile Login
        $mobileLogin = $this->withHeaders(['User-Agent' => self::IPHONE_UA])->get('/login');
        $mobileLogin->assertStatus(200);
        $mobileLogin->assertSee('Versi Aplikasi Mobile');

        // 4. Desktop again after mobile
        $desktopAgain = $this->withHeaders(['User-Agent' => self::DESKTOP_UA])->get('/login');
        $desktopAgain->assertStatus(200);
        $desktopAgain->assertDontSee('Versi Aplikasi Mobile');
    }

    public function test_all_student_mobile_pages_render_with_mobile_app_shell_and_features(): void
    {
        $this->actingAs($this->siswa);

        $dash = $this->withHeaders(['User-Agent' => self::ANDROID_UA])->get(route('siswa.dashboard'));
        $dash->assertStatus(200);
        $dash->assertSee('mobile-bottom-nav');
        $dash->assertSee('mobile-more-drawer');
        $dash->assertSee('E-Book Sejarah Mobile');

        $tasks = $this->withHeaders(['User-Agent' => self::ANDROID_UA])->get(route('siswa.assignments.index'));
        $tasks->assertStatus(200);
        $tasks->assertSee('Tugas Mobile 1');
        $tasks->assertSee('mobile-bottom-nav');

        $chat = $this->withHeaders(['User-Agent' => self::ANDROID_UA])->get(route('chat.index'));
        $chat->assertStatus(200);
        $chat->assertSee('toggleBubbleActions');
        $chat->assertSee('Forum Kelasku');

        $reader = $this->withHeaders(['User-Agent' => self::ANDROID_UA])->get(route('ebooks.show', $this->course->id));
        $reader->assertStatus(200);
        $reader->assertSee('openMobileTocSheet');
        $reader->assertSee('toggleReaderFullscreen');

        $about = $this->withHeaders(['User-Agent' => self::ANDROID_UA])->get(route('about.index'));
        $about->assertStatus(200);
        $about->assertSee('Novri Sulyintho Benu');
        $about->assertSee('mobile-bottom-nav');
    }

    public function test_all_admin_mobile_pages_render_cleanly_and_manual_view_mode_toggle_works(): void
    {
        $this->actingAs($this->admin);
        $headers = ['User-Agent' => self::IPHONE_UA];

        $this->withHeaders($headers)->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('mobile-bottom-nav')
            ->assertSee('Panel Superadmin');

        $this->withHeaders($headers)->get(route('ebooks.index'))
            ->assertStatus(200)
            ->assertSee('Pustaka E-Book')
            ->assertSee('mobile-create-ebook');

        $this->withHeaders($headers)->get(route('ebooks.builder', $this->course->id))
            ->assertStatus(200)
            ->assertSee('ebooks/upload-chunk', false)
            ->assertSee('mobile-add-chapter');

        $this->withHeaders($headers)->get(route('assignments.index'))
            ->assertStatus(200)
            ->assertSee('mobile-create-task');

        $this->withHeaders($headers)->get(route('assignments.show', $this->assignment->id))
            ->assertStatus(200)
            ->assertSee('Tugas Mobile 1');

        $this->withHeaders($headers)->get(route('academics.index'))
            ->assertStatus(200)
            ->assertSee('switchAcademicTab');

        $this->withHeaders($headers)->get(route('academics.classrooms.show', $this->classroom->id))
            ->assertStatus(200)
            ->assertSee('Kelas IPS 1');

        $this->withHeaders($headers)->get(route('users.index'))
            ->assertStatus(200)
            ->assertSee('filterMobileUsers');

        $this->withHeaders($headers)->get(route('settings.index'))
            ->assertStatus(200)
            ->assertSee('developer_name');

        // User on iPhone switches to Desktop Mode manually
        $forcedDesktop = $this->withHeaders($headers)->get('/dashboard?view_mode=desktop');
        $forcedDesktop->assertStatus(200);
        $forcedDesktop->assertDontSee('mobile-bottom-nav');
        $forcedDesktop->assertSee('Mode Aplikasi HP');

        // Persisted in session for subsequent requests
        $this->withHeaders($headers)->get('/about')
            ->assertStatus(200)
            ->assertDontSee('mobile-bottom-nav');

        // Switch back to mobile mode
        $this->withHeaders($headers)->get('/dashboard?view_mode=mobile')
            ->assertStatus(200)
            ->assertSee('mobile-bottom-nav');
    }
}
