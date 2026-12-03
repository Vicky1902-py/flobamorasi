<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonSubmission;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EbookController extends Controller
{
    public function index()
    {
        $ebooks = Course::with(['subject', 'teacher'])->orderBy('created_at', 'desc')->get();
        $subjects = Subject::all();

        $teachers = User::whereHas('role', function ($q) {
            $q->whereIn('name', ['Guru', 'Superadmin', 'Admin']);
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
            'cover_image' => 'nullable|file|max:262144',
            'status' => 'required|in:draft,published,archived',
        ]);

        $data = $request->except('cover_image');

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $fileName = 'ebook_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('images/ebooks');

            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $fileName);
            $data['cover_image'] = 'images/ebooks/' . $fileName;
        }

        $course = Course::create($data);

        return redirect()->route('ebooks.builder', $course->id)
            ->with('success', 'E-Book baru berhasil dibuat! Silakan mulai menyusun Bab dan Materi di sini.');
    }

    public function update(Request $request, $id)
    {
        $course = Course::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:users,id',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|file|max:262144',
            'status' => 'required|in:draft,published,archived',
        ]);

        $data = $request->except('cover_image');
        $data['teacher_id'] = $request->input('teacher_id') ?: $course->teacher_id;

        if ($request->hasFile('cover_image')) {
            if ($course->cover_image && File::exists(public_path($course->cover_image))) {
                File::delete(public_path($course->cover_image));
            }
            $file = $request->file('cover_image');
            $fileName = 'ebook_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('images/ebooks');

            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $fileName);
            $data['cover_image'] = 'images/ebooks/' . $fileName;
        }

        $course->update($data);

        return redirect()->back()->with('success', 'Informasi E-Book berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $course = Course::with('chapters.lessons')->findOrFail($id);

        if ($course->cover_image && File::exists(public_path($course->cover_image))) {
            File::delete(public_path($course->cover_image));
        }

        foreach ($course->chapters as $chapter) {
            foreach ($chapter->lessons as $lesson) {
                $this->deleteLocalLessonFile($lesson->media_url);
            }
        }

        $course->delete();
        return redirect()->back()->with('success', 'E-Book beserta seluruh file materinya berhasil dihapus.');
    }

    public function builder($id)
    {
        $course = Course::with(['chapters.lessons.submissions.user'])->findOrFail($id);
        return view('admin.ebooks_builder', compact('course'));
    }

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

    public function updateChapter(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'required|integer',
        ]);

        $chapter = Chapter::findOrFail($id);
        $chapter->update($request->only('title', 'description', 'sort_order'));

        return redirect()->back()->with('success', 'Bab berhasil diperbarui.');
    }

    public function destroyChapter($id)
    {
        $chapter = Chapter::with('lessons')->findOrFail($id);
        foreach ($chapter->lessons as $lesson) {
            $this->deleteLocalLessonFile($lesson->media_url);
        }
        $chapter->delete();

        return redirect()->back()->with('success', 'Bab dan seluruh materinya berhasil dihapus.');
    }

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

    public function storeLesson(Request $request, $chapter_id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:text,video,document,interactive',
            'content' => 'nullable|string',
            'media_url' => 'nullable|url',
            'uploaded_document_url' => 'nullable|string|max:500',
            'document_file' => 'nullable|file|max:262144',
            'sort_order' => 'required|integer',
        ]);

        $chapter = Chapter::findOrFail($chapter_id);

        $mediaPath = $request->media_url;
        $type = $request->type;

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $fileName = 'materi_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/lessons');

            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $fileName);
            $mediaPath = asset('files/lessons/' . $fileName);
            if ($type === 'text') {
                $type = 'document';
            }
        } elseif ($request->filled('uploaded_document_url')) {
            $uploadedUrl = trim($request->uploaded_document_url);
            if (str_contains($uploadedUrl, 'files/lessons/')) {
                $mediaPath = $uploadedUrl;
                if ($type === 'text') {
                    $type = 'document';
                }
            }
        }

        $chapter->lessons()->create([
            'title' => $request->title,
            'type' => $type,
            'content' => $request->content,
            'media_url' => $mediaPath,
            'sort_order' => $request->sort_order,
            'is_preview' => $request->has('is_preview'),
        ]);

        return redirect()->back()->with('success', 'Materi pembelajaran berhasil ditambahkan.');
    }

    public function updateLesson(Request $request, $id)
    {
        $lesson = Lesson::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:text,video,document,interactive',
            'content' => 'nullable|string',
            'media_url' => 'nullable|url',
            'uploaded_document_url' => 'nullable|string|max:500',
            'document_file' => 'nullable|file|max:262144',
            'sort_order' => 'required|integer',
        ]);

        $mediaPath = $request->filled('media_url') ? $request->media_url : $lesson->media_url;
        $type = $request->type;

        if ($request->hasFile('document_file')) {
            $this->deleteLocalLessonFile($lesson->media_url);
            $file = $request->file('document_file');
            $fileName = 'materi_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/lessons');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $mediaPath = asset('files/lessons/' . $fileName);
            if ($type === 'text') {
                $type = 'document';
            }
        } elseif ($request->filled('uploaded_document_url')) {
            $uploadedUrl = trim($request->uploaded_document_url);
            if (str_contains($uploadedUrl, 'files/lessons/')) {
                if ($lesson->media_url !== $uploadedUrl) {
                    $this->deleteLocalLessonFile($lesson->media_url);
                }
                $mediaPath = $uploadedUrl;
                if ($type === 'text') {
                    $type = 'document';
                }
            }
        }

        $lesson->update([
            'title' => $request->title,
            'type' => $type,
            'content' => $request->content,
            'media_url' => $mediaPath,
            'sort_order' => $request->sort_order,
        ]);

        return redirect()->back()->with('success', 'Materi berhasil diperbarui.');
    }

    public function show(Request $request, $id)
    {
        $course = Course::with(['chapters.lessons'])->findOrFail($id);
        $myLessonSubmissions = [];

        if (Auth::check() && Schema::hasTable('lesson_submissions')) {
            $lessonIds = $course->chapters->flatMap(fn ($c) => $c->lessons->pluck('id'));
            if ($lessonIds->isNotEmpty()) {
                $myLessonSubmissions = LessonSubmission::where('user_id', Auth::id())
                    ->whereIn('lesson_id', $lessonIds)
                    ->get()
                    ->keyBy('lesson_id');
            }
        }

        $initialLessonId = $request->query('lesson');

        return view('admin.ebooks_read', compact('course', 'myLessonSubmissions', 'initialLessonId'));
    }

    public function submitLessonWork(Request $request, $id)
    {
        $request->validate([
            'answer_text' => 'nullable|string',
            'answer_file' => 'nullable|file|max:262144',
        ]);

        if (!$request->filled('answer_text') && !$request->hasFile('answer_file')) {
            return redirect()->back()->withErrors(['error' => 'Anda harus mengisi teks jawaban atau mengunggah file!']);
        }

        $lesson = Lesson::findOrFail($id);

        $data = [
            'lesson_id' => $lesson->id,
            'user_id' => Auth::id(),
            'answer_text' => $request->answer_text,
        ];

        if ($request->hasFile('answer_file')) {
            $file = $request->file('answer_file');
            $fileName = 'lks_' . Auth::id() . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/submissions');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $data['answer_file_url'] = 'files/submissions/' . $fileName;
        }

        $existing = LessonSubmission::where('lesson_id', $lesson->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existing) {
            if ($existing->score !== null) {
                return redirect()->back()->withErrors(['error' => 'Tugas LKS ini sudah dinilai oleh Guru dan tidak dapat diubah.']);
            }
            if ($request->hasFile('answer_file') && $existing->answer_file_url && File::exists(public_path($existing->answer_file_url))) {
                File::delete(public_path($existing->answer_file_url));
            }
            $existing->update($data);
        } else {
            LessonSubmission::create($data);
        }

        \App\Models\LessonCompletion::firstOrCreate([
            'user_id' => Auth::id(),
            'lesson_id' => $lesson->id,
        ]);

        return redirect()->back()->with('success', 'Jawaban tugas LKS berhasil dikumpulkan!');
    }

    public function gradeLessonSubmission(Request $request, $submissionId)
    {
        $request->validate([
            'score' => 'required|integer|min:0|max:100',
            'teacher_feedback' => 'nullable|string',
        ]);

        $submission = LessonSubmission::findOrFail($submissionId);
        $submission->update([
            'score' => $request->score,
            'teacher_feedback' => $request->teacher_feedback,
        ]);

        return redirect()->back()->with('success', 'Nilai tugas LKS berhasil disimpan!');
    }

    public function streamLessonPdf(Request $request, $id)
    {
        $lesson = Lesson::findOrFail($id);
        return $this->streamPdfOrRedirect($request, $lesson->media_url);
    }

    public function streamCourseCoverPdf(Request $request, $id)
    {
        $course = Course::findOrFail($id);
        return $this->streamPdfOrRedirect($request, $course->cover_image);
    }

    public function destroyLesson($id)
    {
        $lesson = Lesson::findOrFail($id);
        $this->deleteLocalLessonFile($lesson->media_url);
        $lesson->delete();
        return redirect()->back()->with('success', 'Materi berhasil dihapus.');
    }

    private function streamPdfOrRedirect(Request $request, ?string $mediaUrl)
    {
        if (!$mediaUrl) {
            abort(404, 'File materi tidak ditemukan.');
        }

        $parsedPath = parse_url($mediaUrl, PHP_URL_PATH) ?? '';
        $parsedPath = rawurldecode($parsedPath);
        $relativeSubpath = null;
        if (preg_match('#((?:files/(?:lessons|assignments|submissions)|images/ebooks)/[^?\#]+)$#', $parsedPath, $matches)) {
            $relativeSubpath = $matches[1];
        }

        if (!$relativeSubpath) {
            return redirect()->away($mediaUrl);
        }

        $publicRoot = realpath(public_path());
        $targetPath = realpath(public_path($relativeSubpath));

        if (!$publicRoot || !$targetPath || !str_starts_with($targetPath, $publicRoot . DIRECTORY_SEPARATOR) || !is_file($targetPath)) {
            abort(404, 'File materi tidak tersedia di server.');
        }

        if (!app()->runningUnitTests()) {
            @ini_set('zlib.output_compression', 'Off');
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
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
                flush();
            }
            fclose($handle);
        }, $status, $headers);
    }

    private function deleteLocalLessonFile(?string $mediaUrl): void
    {
        if ($mediaUrl && str_contains($mediaUrl, 'files/lessons/')) {
            $path = rawurldecode(parse_url($mediaUrl, PHP_URL_PATH) ?: $mediaUrl);
            $fileName = basename($path);
            $filePath = public_path('files/lessons/' . $fileName);
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
        }
    }
}
