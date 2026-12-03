<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\Theme;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (!app()->bound('flobamorasi.view_globals')) {
                $globals = [
                    'global_theme' => null,
                    'global_settings' => [],
                    'global_vapid_public_key' => env('VAPID_PUBLIC_KEY'),
                ];

                try {
                    if (Schema::hasTable('themes') && Schema::hasTable('settings')) {
                        $settings = Setting::where('key', '!=', 'vapid_private_key')
                            ->pluck('value', 'key')
                            ->toArray();

                        $globals = [
                            'global_theme' => Theme::where('is_active', 1)->first(),
                            'global_settings' => $settings,
                            'global_vapid_public_key' => env('VAPID_PUBLIC_KEY') ?: ($settings['vapid_public_key'] ?? null),
                        ];
                    }
                } catch (\Throwable $e) {
                    // Fallback aman saat database belum siap
                }

                app()->instance('flobamorasi.view_globals', $globals);
            }

            $globals = app('flobamorasi.view_globals');
            $view->with('global_theme', $globals['global_theme']);
            $view->with('global_settings', $globals['global_settings']);
            $view->with('global_vapid_public_key', $globals['global_vapid_public_key']);
        });
    }
}
