<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\File;

class EbookController extends Controller
{
    public function index()
    {
        $ebooks = Course::with(['subject', 'teacher'])->orderBy('created_at', 'desc')->get();
        $subjects = Subject::all();
        
        // Ambil user yang berstatus Guru atau Superadmin untuk ditugaskan
        $teachers = User::whereHas('role', function($q){
            $q->whereIn('name', ['Guru', 'Superadmin']);
        })->get();

        return view('admin.ebooks', compact('ebooks', 'subjects', 'teachers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'required|exists:users,id',
            'description' => 'nullable|string',
            // Ubah menjadi tipe 'file' (bebas ekstensi) dan izinkan hingga 150000 KB (150 MB)
            'cover_image' => 'nullable|file|max:150000', 
            'status' => 'required|in:draft,published,archived'
        ]);

        $data = $request->except('cover_image');

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $fileName = 'ebook_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('images/ebooks');
            
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            
            $file->move($destinationPath, $fileName);
            $data['cover_image'] = 'images/ebooks/' . $fileName;
        }

        // Simpan ke database
        $course = Course::create($data);
        
        // Otomatis redirect ke halaman Builder agar langsung bisa buat Bab dan Materi
        return redirect()->route('ebooks.builder', $course->id)->with('success', 'E-Book baru berhasil dibuat! Silakan mulai menyusun Bab dan Materi di sini.');
    }

    public function destroy($id)
    {
        $course = Course::findOrFail($id);
        
        // Hapus file gambar cover dari server jika ada
        if($course->cover_image && File::exists(public_path($course->cover_image))) {
            File::delete(public_path($course->cover_image));
        }
        
        $course->delete();
        return redirect()->back()->with('success', 'E-Book berhasil dihapus.');
    }
    
    // Menampilkan Halaman E-Book Builder
    public function builder($id)
    {
        $course = Course::with(['chapters.lessons'])->findOrFail($id);
        return view('admin.ebooks_builder', compact('course'));
    }

    // Menyimpan Bab Baru
    public function storeChapter(Request $request, $course_id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'required|integer',
        ]);

        $course = Course::findOrFail($course_id);
        
        $course->chapters()->create([
            'title' => $request->title,
            'description' => $request->description,
            'sort_order' => $request->sort_order,
        ]);

        return redirect()->back()->with('success', 'Bab baru berhasil ditambahkan.');
    }

    // Menyimpan Materi (Lesson) Baru
    public function storeLesson(Request $request, $chapter_id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:text,video,document,interactive',
            'content' => 'nullable|string',
            'media_url' => 'nullable|url',
            'document_file' => 'nullable|file|max:150000', // Validasi file PDF/Dokumen hingga 150MB
            'sort_order' => 'required|integer',
        ]);

        $chapter = \App\Models\Chapter::findOrFail($chapter_id);
        
        // Ambil inputan URL biasa
        $mediaPath = $request->media_url;

        // Jika Guru mengunggah file Dokumen/PDF
        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $fileName = 'materi_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/lessons');
            
            // Buat folder jika belum ada
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            
            $file->move($destinationPath, $fileName);
            // Timpa variabel mediaPath dengan path file lokal yang baru diupload
            $mediaPath = asset('files/lessons/' . $fileName); 
        }
        
        $chapter->lessons()->create([
            'title' => $request->title,
            'type' => $request->type,
            'content' => $request->content,
            'media_url' => $mediaPath, // Berisi link YouTube atau Link File Lokal
            'sort_order' => $request->sort_order,
            'is_preview' => $request->has('is_preview') ? true : false,
        ]);

        return redirect()->back()->with('success', 'Materi pembelajaran berhasil ditambahkan.');
    }
    
    // Menampilkan Halaman Baca (Reader) E-Book
    public function show($id)
    {
        // Mengambil data buku beserta seluruh bab dan materi yang sudah diurutkan
        $course = Course::with(['chapters.lessons'])->findOrFail($id);
        return view('admin.ebooks_read', compact('course'));
    }
    
    // Menghapus Materi (Lesson)
    public function destroyLesson($id)
    {
        $lesson = \App\Models\Lesson::findOrFail($id);
        
        // Cek dan hapus file dokumen dari server agar hosting tidak penuh
        if ($lesson->media_url && str_contains($lesson->media_url, 'files/lessons/')) {
            // Mengekstrak nama file dari URL
            $fileName = basename($lesson->media_url);
            $filePath = public_path('files/lessons/' . $fileName);
            
            if (\Illuminate\Support\Facades\File::exists($filePath)) {
                \Illuminate\Support\Facades\File::delete($filePath);
            }
        }
        
        $lesson->delete();
        return redirect()->back()->with('success', 'Materi berhasil dihapus.');
    }
}