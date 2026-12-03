<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\Theme;
use Illuminate\Support\Facades\File;

class SettingController extends Controller
{
    // Menampilkan Halaman Pengaturan
    public function index()
    {
        $theme = Theme::first();
        $settings = Setting::pluck('value', 'key')->toArray();
        return view('admin.settings', compact('theme', 'settings'));
    }

    // Memproses Pembaruan Data & Upload Gambar
    public function update(Request $request)
    {
        // 1. Update Nama Aplikasi
        if ($request->has('app_name')) {
            Setting::updateOrCreate(
                ['key' => 'app_name'], 
                ['group' => 'general', 'value' => $request->app_name]
            );
        }
        
        // 2. Update Warna Tema
        $theme = Theme::first();
        if ($theme && $request->has('primary_color')) {
            $theme->primary_color = $request->primary_color;
            $theme->save();
        }

        // 3. Persiapkan Folder Upload (public/images)
        $destinationPath = public_path('images');
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        // 4. Proses Upload Logo
        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            $logoName = 'logo_' . time() . '.' . $logo->getClientOriginalExtension();
            $logo->move($destinationPath, $logoName);
            $theme->logo_path = 'images/' . $logoName;
            $theme->save();
        }

        // 5. Proses Upload Ilustrasi Login
        if ($request->hasFile('login_illustration')) {
            $illustration = $request->file('login_illustration');
            $illustrationName = 'illustration_' . time() . '.' . $illustration->getClientOriginalExtension();
            $illustration->move($destinationPath, $illustrationName);
            Setting::updateOrCreate(
                ['key' => 'login_illustration'],
                ['group' => 'general', 'value' => 'images/' . $illustrationName]
            );
        }

        // ==================================================
        // TAMBAHAN BARU: PEMROSESAN DATA LANDING PAGE (CMS)
        // ==================================================

        // 6. Menyimpan Seluruh Data Teks Halaman Utama
        $landingTextKeys = [
            'hero_badge', 'hero_title', 'hero_subtitle', 
            'about_title', 'about_video_url', 'about_description', 'developer_name', 'developer_wa'
        ];

        foreach ($landingTextKeys as $key) {
            if ($request->has($key)) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['group' => 'landing', 'value' => $request->$key]
                );
            }
        }

        // 7. Proses Upload Gambar Hero Utama
        if ($request->hasFile('hero_image')) {
            $heroImage = $request->file('hero_image');
            $heroImageName = 'hero_' . time() . '.' . $heroImage->getClientOriginalExtension();
            $heroImage->move($destinationPath, $heroImageName);
            
            Setting::updateOrCreate(
                ['key' => 'hero_image'],
                ['group' => 'landing', 'value' => 'images/' . $heroImageName]
            );
        }

        return redirect()->back()->with('success', 'Pengaturan sistem & tampilan berhasil diperbarui!');
    }
}