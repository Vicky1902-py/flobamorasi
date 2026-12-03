<?php

namespace App\Http\Controllers;

use App\Models\DeveloperProfile;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AboutController extends Controller
{
    public function index()
    {
        $developers = collect();

        if (Schema::hasTable('developer_profiles')) {
            $developers = DeveloperProfile::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($developers->isEmpty()) {
                $default = DeveloperProfile::create([
                    'name' => 'Novri Sulyintho Benu',
                    'role_title' => 'Pengembang & Penulis Utama LMS',
                    'institution' => 'Flobamorasi LMS — Pembelajaran Sejarah Lokal Kota Kupang',
                    'bio' => 'Bertanggung jawab atas perancangan konsep pembelajaran berbasis e-book interaktif, penyusunan materi sejarah lokal Kota Kupang, serta pengembangan produk Flobamorasi LMS.',
                    'sort_order' => 1,
                    'is_active' => true,
                ]);
                $developers = collect([$default]);
            }
        } else {
            $developers = collect([
                (object) [
                    'id' => 0,
                    'name' => 'Novri Sulyintho Benu',
                    'role_title' => 'Pengembang & Penulis Utama LMS',
                    'institution' => 'Flobamorasi LMS — Pembelajaran Sejarah Lokal Kota Kupang',
                    'bio' => 'Bertanggung jawab atas perancangan konsep pembelajaran berbasis e-book interaktif, penyusunan materi sejarah lokal Kota Kupang, serta pengembangan produk Flobamorasi LMS.',
                    'photo_path' => null,
                    'contact_link' => null,
                    'sort_order' => 1,
                ],
            ]);
        }

        $settings = Schema::hasTable('settings')
            ? Setting::pluck('value', 'key')->toArray()
            : [];

        return view('about', compact('developers', 'settings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'role_title' => 'required|string|max:255',
            'institution' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'contact_link' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:1|max:999',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->storePhoto($request->file('photo'));
        }

        DeveloperProfile::create([
            'name' => $validated['name'],
            'role_title' => $validated['role_title'],
            'institution' => $validated['institution'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'contact_link' => $validated['contact_link'] ?? null,
            'sort_order' => $validated['sort_order'] ?? (DeveloperProfile::max('sort_order') + 1),
            'photo_path' => $photoPath,
            'is_active' => true,
        ]);

        return redirect()->route('about.index')->with('success', 'Profil anggota tim pengembang berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $profile = DeveloperProfile::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'role_title' => 'required|string|max:255',
            'institution' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'contact_link' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:1|max:999',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $photoPath = $profile->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath && File::exists(public_path($photoPath))) {
                File::delete(public_path($photoPath));
            }
            $photoPath = $this->storePhoto($request->file('photo'));
        }

        $profile->update([
            'name' => $validated['name'],
            'role_title' => $validated['role_title'],
            'institution' => $validated['institution'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'contact_link' => $validated['contact_link'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $profile->sort_order,
            'photo_path' => $photoPath,
        ]);

        return redirect()->route('about.index')->with('success', 'Profil anggota tim pengembang berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $profile = DeveloperProfile::findOrFail($id);

        if ($profile->photo_path && File::exists(public_path($profile->photo_path))) {
            File::delete(public_path($profile->photo_path));
        }

        $profile->delete();

        return redirect()->route('about.index')->with('success', 'Profil anggota tim pengembang berhasil dihapus.');
    }

    private function storePhoto($file): string
    {
        $destinationPath = public_path('images/developers');
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        $fileName = 'dev_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
        $file->move($destinationPath, $fileName);

        return 'images/developers/' . $fileName;
    }
}
