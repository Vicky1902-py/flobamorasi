<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\DeveloperProfile;
use App\Models\Lesson;
use App\Models\Message;
use App\Models\PushSubscription;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\Theme;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FlobamorasiImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private array $createdPublicFiles = [];
    private Role $superadminRole;
    private Role $guruRole;
    private Role $siswaRole;
    private Classroom $classroom;
    private User $admin;
    private User $guru;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadminRole = Role::create(['name' => 'Superadmin']);
        Role::create(['name' => 'Admin']);
        $this->guruRole = Role::create(['name' => 'Guru']);
        $this->siswaRole = Role::create(['name' => 'Siswa']);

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
            'name' => 'Admin Flobamorasi',
            'username' => 'admin_test',
            'email' => 'admin@test.local',
            'password' => 'password123',
            'role_id' => $this->superadminRole->id,
            'status' => 'active',
        ]);

        $this->guru = User::create([
            'name' => 'Guru Sejarah',
            'username' => 'guru_test',
            'email' => 'guru@test.local',
            'password' => 'password123',
            'role_id' => $this->guruRole->id,
            'status' => 'active',
        ]);

        $this->siswa = User::create([
            'name' => 'Siswa Uji',
            'username' => 'siswa_test',
            'email' => 'siswa@test.local',
            'password' => 'password123',
            'role_id' => $this->siswaRole->id,
            'classroom_id' => $this->classroom->id,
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

    public function test_landing_page_design_and_developed_by_shows_novri_sulyintho_benu(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Design &amp; Developed by', false);
        $response->assertSee('Novri Sulyintho Benu');
        $response->assertDontSee('Vicky Koroh');
    }

    public function test_about_menu_displays_developers_and_only_admin_can_manage_profiles(): void
    {
        $this->actingAs($this->siswa);
        $siswaRes = $this->get(route('about.index'));
        $siswaRes->assertStatus(200);
        $siswaRes->assertSee('Novri Sulyintho Benu');
        $siswaRes->assertSee('About &amp; Pengembang', false);

        // Siswa cannot create developer profile
        $forbidden = $this->post(route('about.store'), [
            'name' => 'Anggota Baru',
            'role_title' => 'Validator',
        ]);
        $forbidden->assertStatus(403);

        // Superadmin can add, update, and delete developer profiles
        $this->actingAs($this->admin);
        $createRes = $this->post(route('about.store'), [
            'name' => 'Tim Validator Materi',
            'role_title' => 'Validator Ahli',
            'institution' => 'Universitas Nusa Cendana',
            'bio' => 'Validasi materi sejarah lokal.',
            'sort_order' => 2,
        ]);
        $createRes->assertRedirect(route('about.index'));

        $created = DeveloperProfile::where('name', 'Tim Validator Materi')->first();
        $this->assertNotNull($created);

        $updateRes = $this->put(route('about.update', $created->id), [
            'name' => 'Tim Validator Materi Revisi',
            'role_title' => 'Pembimbing & Validator',
            'institution' => 'FKIP Sejarah',
            'bio' => 'Membimbing pengembangan LMS.',
            'sort_order' => 2,
        ]);
        $updateRes->assertRedirect(route('about.index'));
        $this->assertDatabaseHas('developer_profiles', ['id' => $created->id, 'name' => 'Tim Validator Materi Revisi']);

        $aboutAfter = $this->get(route('about.index'));
        $aboutAfter->assertSee('Tim Validator Materi Revisi');

        $delRes = $this->delete(route('about.destroy', $created->id));
        $delRes->assertRedirect(route('about.index'));
        $this->assertDatabaseMissing('developer_profiles', ['id' => $created->id]);
    }

    public function test_chunked_pdf_upload_and_byte_range_streaming_reader(): void
    {
        $subject = Subject::create(['code' => 'SJR-TEST', 'name' => 'Sejarah Lokal']);
        $course = Course::create([
            'subject_id' => $subject->id,
            'teacher_id' => $this->guru->id,
            'title' => 'Sejarah Kupang Test',
            'status' => 'published',
        ]);
        $chapter = Chapter::create([
            'course_id' => $course->id,
            'title' => 'Bab 1',
            'sort_order' => 1,
        ]);

        $this->actingAs($this->guru);

        // Reject unsafe extensions
        $badChunk = UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;');
        $badResp = $this->postJson(route('ebooks.upload-chunk'), [
            'upload_id' => 'bad_upload_1',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'original_name' => 'evil.php',
            'target' => 'lesson',
            'chunk' => $badChunk,
        ]);
        $badResp->assertStatus(422);

        // Upload 2 valid chunks that assemble into a PDF
        $part1Content = "%PDF-1.4\n1 0 obj\n<<>>\n";
        $part2Content = "endobj\ntrailer\n%%EOF\n";

        $resp1 = $this->postJson(route('ebooks.upload-chunk'), [
            'upload_id' => 'pdf_upload_test_1',
            'chunk_index' => 0,
            'total_chunks' => 2,
            'original_name' => 'modul_sejarah_besar.pdf',
            'target' => 'lesson',
            'chunk' => UploadedFile::fake()->createWithContent('part0', $part1Content),
        ]);
        $resp1->assertStatus(200)->assertJson(['success' => true, 'completed' => false]);

        $resp2 = $this->postJson(route('ebooks.upload-chunk'), [
            'upload_id' => 'pdf_upload_test_1',
            'chunk_index' => 1,
            'total_chunks' => 2,
            'original_name' => 'modul_sejarah_besar.pdf',
            'target' => 'lesson',
            'chunk' => UploadedFile::fake()->createWithContent('part1', $part2Content),
        ]);
        $resp2->assertStatus(200)->assertJson(['success' => true, 'completed' => true]);

        $relativePath = $resp2->json('relative_path');
        $fullPath = public_path($relativePath);
        $this->createdPublicFiles[] = $fullPath;

        $this->assertTrue(File::exists($fullPath));
        $this->assertSame($part1Content . $part2Content, File::get($fullPath));

        // Create lesson using assembled uploaded_document_url
        $storeRes = $this->post(route('ebooks.lessons.store', $chapter->id), [
            'title' => 'Modul PDF Besar',
            'type' => 'document',
            'uploaded_document_url' => $resp2->json('url'),
            'sort_order' => 1,
        ]);
        $storeRes->assertRedirect();

        $lesson = Lesson::where('title', 'Modul PDF Besar')->first();
        $this->assertNotNull($lesson);

        // Verify Siswa can view reader with PDF.js + Fullscreen + Range URL
        $this->actingAs($this->siswa);
        $readRes = $this->get(route('ebooks.show', $course->id));
        $readRes->assertStatus(200);
        $readRes->assertSee('toggleReaderFullscreen');
        $readRes->assertSee('pdfjsLib');
        $readRes->assertSee(route('ebooks.lessons.pdf', $lesson->id));

        // Full 200 stream
        $streamFull = $this->get(route('ebooks.lessons.pdf', $lesson->id));
        $streamFull->assertStatus(200);
        $streamFull->assertHeader('Accept-Ranges', 'bytes');
        $streamFull->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($part1Content . $part2Content, $streamFull->streamedContent());

        // Partial 206 Range request
        $streamRange = $this->get(route('ebooks.lessons.pdf', $lesson->id), [
            'Range' => 'bytes=0-7',
        ]);
        $streamRange->assertStatus(206);
        $totalLen = strlen($part1Content . $part2Content);
        $streamRange->assertHeader('Content-Range', "bytes 0-7/{$totalLen}");
        $this->assertSame('%PDF-1.4', $streamRange->streamedContent());
    }

    public function test_device_push_subscription_and_unread_chat_summary(): void
    {
        Http::fake();
        $this->artisan('flobamorasi:setup')->assertExitCode(0);

        $vapidKeys = (new WebPushService())->getOrGenerateVapidKeys();
        $fakeClientKeys = (new WebPushService())->generateVapidKeyPair();

        $dispatchedPushes = [];
        $this->partialMock(WebPushService::class, function ($mock) use (&$dispatchedPushes) {
            $mock->shouldReceive('sendToUsers')
                ->andReturnUsing(function (array $userIds, array $payload) use (&$dispatchedPushes) {
                    $dispatchedPushes[] = ['userIds' => $userIds, 'payload' => $payload];
                    return ['sent' => count($userIds), 'failed' => 0, 'expired' => 0, 'total' => count($userIds)];
                });
        });

        $this->actingAs($this->siswa);

        // Ensure dashboard renders PWA manifest, sw.js, and public VAPID key ONLY (never private key!)
        $dashRes = $this->get(route('siswa.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('manifest.json');
        $dashRes->assertSee('/sw.js');
        $dashRes->assertSee($vapidKeys['public_key']);
        $dashRes->assertDontSee($vapidKeys['private_key']);

        // Subscribe student device
        $subRes = $this->postJson(route('push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/example-token-123',
            'keys' => [
                'p256dh' => $fakeClientKeys['public_key'],
                'auth' => WebPushService::base64UrlEncode(random_bytes(16)),
            ],
        ]);
        $subRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $this->siswa->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/example-token-123',
        ]);

        // Guru sends 1 forum message and 1 private message to Siswa
        $this->actingAs($this->guru);
        $this->postJson(route('chat.send'), [
            'classroom_id' => $this->classroom->id,
            'body' => 'Silakan baca modul bab 1 sebelum kelas besok!',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->postJson(route('chat.send'), [
            'receiver_id' => $this->siswa->id,
            'body' => 'Halo, tugasmu sudah bagus.',
        ])->assertStatus(200)->assertJson(['success' => true]);

        // Verify WebPushService was dispatched to student for forum & private chat
        $this->assertGreaterThanOrEqual(2, count($dispatchedPushes));
        $this->assertContains($this->siswa->id, $dispatchedPushes[0]['userIds']);
        $this->assertStringContainsString('Forum Kelas', $dispatchedPushes[0]['payload']['title']);
        $this->assertSame([$this->siswa->id], $dispatchedPushes[1]['userIds']);
        $this->assertStringContainsString('Pesan Baru', $dispatchedPushes[1]['payload']['title']);

        // Siswa checks unread summary: 1 forum + 1 private = 2
        $this->actingAs($this->siswa);
        $summary = $this->getJson(route('chat.unread-summary'));
        $summary->assertStatus(200)->assertJson([
            'private_unread' => 1,
            'group_unread' => 1,
            'total_unread' => 2,
        ]);

        // Siswa opens Forum Kelas -> group_unread resets to 0
        $this->getJson('/chat/messages?type=group&target_id=' . $this->classroom->id)->assertStatus(200);
        $this->getJson(route('chat.unread-summary'))->assertJson([
            'private_unread' => 1,
            'group_unread' => 0,
            'total_unread' => 1,
        ]);

        // Even if Guru replies within the same second, message ID tracking detects it
        $this->actingAs($this->guru);
        $this->postJson(route('chat.send'), [
            'classroom_id' => $this->classroom->id,
            'body' => 'Balasan cepat di forum!',
        ])->assertStatus(200);
        $this->actingAs($this->siswa);
        $this->getJson(route('chat.unread-summary'))->assertJson([
            'private_unread' => 1,
            'group_unread' => 1,
            'total_unread' => 2,
        ]);
        $this->getJson('/chat/messages?type=group&target_id=' . $this->classroom->id)->assertStatus(200);

        // Siswa opens Private Chat -> private_unread resets to 0
        $this->getJson('/chat/messages?type=private&target_id=' . $this->guru->id)->assertStatus(200);
        $this->getJson(route('chat.unread-summary'))->assertJson([
            'private_unread' => 0,
            'group_unread' => 0,
            'total_unread' => 0,
        ]);

        // Unsubscribe works
        $this->postJson(route('push.unsubscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/example-token-123',
        ])->assertStatus(200);
        $this->assertSame(0, PushSubscription::where('user_id', $this->siswa->id)->count());
    }
}
