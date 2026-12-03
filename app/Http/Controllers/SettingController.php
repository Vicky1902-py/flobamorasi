<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function index()
    {
        $theme = Theme::first();
        $settings = Setting::where('key', '!=', 'vapid_private_key')->pluck('value', 'key')->toArray();
        return view('admin.settings', compact('theme', 'settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'app_name' => 'nullable|string|max:120',
            'app_description' => 'nullable|string|max:500',
            'contact_email' => 'nullable|email|max:150',
            'contact_phone' => 'nullable|string|max:50',
            'primary_color' => 'nullable|string|max:20',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:10240',
            'favicon' => 'nullable|file|mimes:ico,png,svg,webp|max:2048',
            'login_illustration' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'hero_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $generalKeys = ['app_name', 'app_description', 'contact_email', 'contact_phone'];
        foreach ($generalKeys as $key) {
            if ($request->has($key)) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['group' => 'general', 'value' => $request->$key]
                );
            }
        }

        $theme = Theme::firstOrCreate(
            ['is_active' => 1],
            [
                'name' => 'Flobamorasi Default',
                'primary_color' => '#0ea9f1',
                'secondary_color' => '#ffffff',
                'font_family' => 'Poppins',
                'is_active' => 1,
            ]
        );

        if ($request->has('primary_color')) {
            $theme->primary_color = $request->primary_color;
            $theme->save();
        }

        $destinationPath = public_path('images');
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        if ($request->hasFile('logo')) {
            $this->deleteOldImage($theme->logo_path);
            $logo = $request->file('logo');
            $logoName = 'logo_' . time() . '_' . Str::random(4) . '.' . $logo->getClientOriginalExtension();
            $logo->move($destinationPath, $logoName);
            $theme->logo_path = 'images/' . $logoName;
            $theme->save();
        }

        if ($request->hasFile('favicon')) {
            $this->deleteOldImage($theme->favicon_path);
            $fav = $request->file('favicon');
            $favName = 'favicon_' . time() . '_' . Str::random(4) . '.' . $fav->getClientOriginalExtension();
            $fav->move($destinationPath, $favName);
            $theme->favicon_path = 'images/' . $favName;
            $theme->save();
        }

        if ($request->hasFile('login_illustration')) {
            $oldIll = Setting::where('key', 'login_illustration')->value('value');
            $this->deleteOldImage($oldIll);
            $illustration = $request->file('login_illustration');
            $illustrationName = 'illustration_' . time() . '_' . Str::random(4) . '.' . $illustration->getClientOriginalExtension();
            $illustration->move($destinationPath, $illustrationName);
            Setting::updateOrCreate(
                ['key' => 'login_illustration'],
                ['group' => 'general', 'value' => 'images/' . $illustrationName]
            );
        }

        $landingTextKeys = [
            'hero_badge', 'hero_title', 'hero_subtitle',
            'about_title', 'about_video_url', 'about_description', 'developer_name', 'developer_wa',
        ];

        foreach ($landingTextKeys as $key) {
            if ($request->has($key)) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['group' => 'landing', 'value' => $request->$key]
                );
            }
        }

        if ($request->hasFile('hero_image')) {
            $oldHero = Setting::where('key', 'hero_image')->value('value');
            $this->deleteOldImage($oldHero);
            $heroImage = $request->file('hero_image');
            $heroImageName = 'hero_' . time() . '_' . Str::random(4) . '.' . $heroImage->getClientOriginalExtension();
            $heroImage->move($destinationPath, $heroImageName);

            Setting::updateOrCreate(
                ['key' => 'hero_image'],
                ['group' => 'landing', 'value' => 'images/' . $heroImageName]
            );
        }

        return redirect()->back()->with('success', 'Pengaturan sistem & tampilan berhasil diperbarui!');
    }

    private function deleteOldImage(?string $relativePath): void
    {
        if ($relativePath && File::exists(public_path($relativePath))) {
            File::delete(public_path($relativePath));
        }
    }
}
