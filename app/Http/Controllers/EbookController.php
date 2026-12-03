<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Subject;
use App\Models\User;
use App\Models\Lesson;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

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
            // Izinkan hingga 256 MB (262144 KB)
            'cover_image' => 'nullable|file|max:262144', 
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

    // Mengunggah file berukuran besar secara bertahap (Chunked Upload) agar lolos limit cPanel
    public function uploadChunk(Request $request)
    {
        $request->validate([
            'upload_id' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1|max:500',
            'original_name' => 'required|string|max:255',
            'target' => 'nullable|in:lesson,assignment',
            'chunk' => 'required|file|max:8192',
        ]);

        $ext = strtolower(pathinfo($request->original_name, PATHINFO_EXTENSION));
        $allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'webp', 'zip'];
        if (!in_array($ext, $allowedExtensions, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Format file tidak diizinkan. Gunakan PDF, Office, gambar, atau ZIP.',
            ], 422);
        }

        $uploadId = $request->upload_id;
        $chunkIndex = (int) $request->chunk_index;
        $totalChunks = (int) $request->total_chunks;
        $target = $request->input('target', 'lesson');

        $chunkDir = storage_path('app/private/chunks/' . Auth::id() . '_' . $uploadId);
        if (!File::exists($chunkDir)) {
            File::makeDirectory($chunkDir, 0755, true);
        }

        $request->file('chunk')->move($chunkDir, 'part_' . $chunkIndex);

        if ($chunkIndex < $totalChunks - 1) {
            return response()->json([
                'success' => true,
                'completed' => false,
                'chunk_index' => $chunkIndex,
            ]);
        }

        for ($i = 0; $i < $totalChunks; $i++) {
            if (!File::exists($chunkDir . '/part_' . $i)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bagian unggahan tidak lengkap (part ' . $i . ' hilang). Silakan ulangi.',
                ], 422);
            }
        }

        $relativeDir = $target === 'assignment' ? 'files/assignments' : 'files/lessons';
        $prefix = $target === 'assignment' ? 'soal_' : 'materi_';
        $destinationPath = public_path($relativeDir);
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }

        $fileName = $prefix . time() . '_' . Str::random(6) . '.' . $ext;
        $finalFile = $destinationPath . DIRECTORY_SEPARATOR . $fileName;

        $outHandle = fopen($finalFile, 'wb');
        if ($outHandle === false) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menulis file tujuan di server.',
            ], 500);
        }

        try {
            for ($i = 0; $i < $totalChunks; $i++) {
                $partPath = $chunkDir . '/part_' . $i;
                $inHandle = fopen($partPath, 'rb');
                if ($inHandle === false) {
                    throw new \RuntimeException('Gagal membaca chunk ' . $i);
                }
                while (!feof($inHandle)) {
                    $buffer = fread($inHandle, 65536);
                    if ($buffer !== false && $buffer !== '') {
                        fwrite($outHandle, $buffer);
                    }
                }
                fclose($inHandle);
            }
        } finally {
            fclose($outHandle);
            File::deleteDirectory($chunkDir);
        }

        $relativePath = $relativeDir . '/' . $fileName;

        return response()->json([
            'success' => true,
            'completed' => true,
            'url' => asset($relativePath),
            'relative_path' => $relativePath,
            'file_name' => $fileName,
            'size' => File::size($finalFile),
        ]);
    }

    // Menyimpan Materi (Lesson) Baru
    public function storeLesson(Request $request, $chapter_id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:text,video,document,interactive',
            'content' => 'nullable|string',
            'media_url' => 'nullable|url',
            'uploaded_document_url' => 'nullable|string|max:500',
            'document_file' => 'nullable|file|max:262144', // Validasi file PDF/Dokumen hingga 256MB
            'sort_order' => 'required|integer',
        ]);

        $chapter = \App\Models\Chapter::findOrFail($chapter_id);
        
        // Ambil inputan URL biasa
        $mediaPath = $request->media_url;

        // Jika Guru mengunggah file Dokumen/PDF langsung
        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $fileName = 'materi_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/lessons');
            
            // Buat folder jika belum ada
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            
            $file->move($destinationPath, $fileName);
            // Timpa variabel mediaPath dengan path file lokal yang baru diupload
            $mediaPath = asset('files/lessons/' . $fileName); 
        } elseif ($request->filled('uploaded_document_url')) {
            $uploadedUrl = trim($request->uploaded_document_url);
            if (str_contains($uploadedUrl, 'files/lessons/')) {
                $mediaPath = $uploadedUrl;
            }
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

    // Streaming file PDF/Dokumen lokal dengan dukungan HTTP Range (206 Partial Content) untuk PDF > 25 MB
    public function streamLessonPdf(Request $request, $id)
    {
        $lesson = Lesson::findOrFail($id);
        $mediaUrl = $lesson->media_url;

        if (!$mediaUrl) {
            abort(404, 'File materi tidak ditemukan.');
        }

        $parsedPath = parse_url($mediaUrl, PHP_URL_PATH) ?? '';
        $relativeSubpath = null;
        if (preg_match('#(files/(?:lessons|assignments)/[^?\#]+)$#', $parsedPath, $matches)) {
            $relativeSubpath = $matches[1];
        }

        if (!$relativeSubpath) {
            return redirect()->away($mediaUrl);
        }

        $filesRoot = realpath(public_path('files'));
        $targetPath = realpath(public_path($relativeSubpath));

        if (!$filesRoot || !$targetPath || !str_starts_with($targetPath, $filesRoot . DIRECTORY_SEPARATOR) || !is_file($targetPath)) {
            abort(404, 'File materi tidak tersedia di server.');
        }

        $fileSize = filesize($targetPath);
        $ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
        $mimeType = $ext === 'pdf' ? 'application/pdf' : (File::mimeType($targetPath) ?: 'application/octet-stream');
        $safeName = basename($targetPath);

        $start = 0;
        $end = $fileSize > 0 ? $fileSize - 1 : 0;
        $status = 200;

        $rangeHeader = $request->header('Range');
        if ($rangeHeader && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $rangeMatch)) {
            if ($fileSize === 0) {
                return response('', 416, ['Content-Range' => 'bytes */0']);
            }

            if ($rangeMatch[1] === '' && $rangeMatch[2] !== '') {
                $suffixLength = (int) $rangeMatch[2];
                $start = max(0, $fileSize - $suffixLength);
                $end = $fileSize - 1;
            } else {
                $start = (int) $rangeMatch[1];
                $end = $rangeMatch[2] !== '' ? min((int) $rangeMatch[2], $fileSize - 1) : ($fileSize - 1);
            }

            if ($start > $end || $start >= $fileSize) {
                return response('', 416, [
                    'Content-Range' => "bytes */{$fileSize}",
                ]);
            }

            $status = 206;
        }

        $length = $fileSize > 0 ? ($end - $start + 1) : 0;

        $headers = [
            'Content-Type' => $mimeType,
            'Accept-Ranges' => 'bytes',
            'Content-Length' => (string) $length,
            'Content-Disposition' => 'inline; filename="' . $safeName . '"',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($status === 206) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$fileSize}";
        }

        return response()->stream(function () use ($targetPath, $start, $length) {
            $handle = fopen($targetPath, 'rb');
            if ($handle === false) {
                return;
            }
            if ($start > 0) {
                fseek($handle, $start);
            }
            $remaining = $length;
            while ($remaining > 0 && !feof($handle)) {
                $readSize = min(65536, $remaining);
                $buffer = fread($handle, $readSize);
                if ($buffer === false || $buffer === '') {
                    break;
                }
                echo $buffer;
                $remaining -= strlen($buffer);
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            }
            fclose($handle);
        }, $status, $headers);
    }
    
    // Menghapus Materi (Lesson)
    public function destroyLesson($id)
    {
        $lesson = Lesson::findOrFail($id);
        
        // Cek dan hapus file dokumen dari server agar hosting tidak penuh
        if ($lesson->media_url && str_contains($lesson->media_url, 'files/lessons/')) {
            // Mengekstrak nama file dari URL
            $path = parse_url($lesson->media_url, PHP_URL_PATH) ?: $lesson->media_url;
            $fileName = basename($path);
            $filePath = public_path('files/lessons/' . $fileName);
            
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
        }
        
        $lesson->delete();
        return redirect()->back()->with('success', 'Materi berhasil dihapus.');
    }
}