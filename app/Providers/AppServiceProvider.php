<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use App\Models\Theme;
use App\Models\Setting;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Mencegah error jika tabel belum terbentuk
        if (Schema::hasTable('themes') && Schema::hasTable('settings')) {
            
            // Ambil tema yang aktif
            $activeTheme = Theme::where('is_active', 1)->first();
            
            // Ambil semua setting dan jadikan array (key => value)
            $settings = Setting::pluck('value', 'key')->toArray();

            // Bagikan variabel ini ke SELURUH file .blade.php
            View::share('global_theme', $activeTheme);
            View::share('global_settings', $settings);
        }
    }
}