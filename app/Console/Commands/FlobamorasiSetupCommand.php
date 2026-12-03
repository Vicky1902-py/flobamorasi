<?php

namespace App\Console\Commands;

use App\Models\DeveloperProfile;
use App\Models\Setting;
use App\Services\WebPushService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class FlobamorasiSetupCommand extends Command
{
    protected $signature = 'flobamorasi:setup';
    protected $description = 'Menyiapkan konfigurasi awal Flobamorasi LMS (VAPID Web Push & Profil Pengembang)';

    public function handle(WebPushService $webPush): int
    {
        if (Schema::hasTable('settings')) {
            Setting::firstOrCreate(
                ['key' => 'developer_name'],
                ['group' => 'landing', 'value' => 'Novri Sulyintho Benu']
            );

            $keys = $webPush->getOrGenerateVapidKeys();
            $this->info('VAPID Web Push Public Key siap: ' . substr($keys['public_key'], 0, 16) . '...');
        }

        if (Schema::hasTable('developer_profiles') && DeveloperProfile::count() === 0) {
            DeveloperProfile::create([
                'name' => 'Novri Sulyintho Benu',
                'role_title' => 'Pengembang & Penulis Utama LMS',
                'institution' => 'Flobamorasi LMS — Pembelajaran Sejarah Lokal Kota Kupang',
                'bio' => 'Bertanggung jawab atas perancangan konsep pembelajaran berbasis e-book interaktif, penyusunan materi sejarah lokal Kota Kupang, serta pengembangan produk Flobamorasi LMS.',
                'sort_order' => 1,
                'is_active' => true,
            ]);
            $this->info('Profil default tim pengembang berhasil dibuat.');
        }

        $this->info('Setup Flobamorasi LMS selesai.');
        return self::SUCCESS;
    }
}
