<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('developer_profiles')) {
            Schema::create('developer_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('role_title');
                $table->string('institution')->nullable();
                $table->text('bio')->nullable();
                $table->string('photo_path')->nullable();
                $table->string('contact_link')->nullable();
                $table->integer('sort_order')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            DB::table('developer_profiles')->insert([
                'name' => 'Novri Sulyintho Benu',
                'role_title' => 'Pengembang & Penulis Utama LMS',
                'institution' => 'Flobamorasi LMS — Pembelajaran Sejarah Lokal Kota Kupang',
                'bio' => 'Bertanggung jawab atas perancangan konsep pembelajaran berbasis e-book interaktif, penyusunan materi sejarah lokal Kota Kupang, serta pengembangan produk Flobamorasi LMS.',
                'photo_path' => null,
                'contact_link' => null,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_profiles');
    }
};
