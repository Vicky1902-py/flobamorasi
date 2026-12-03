<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Classroom;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class AssignmentController extends Controller
{
    // 1. Menampilkan Daftar Tugas (Untuk Guru dan Siswa)
    public function index()
    {
        $user = Auth::user();

        // Jika yang login adalah Siswa
        if ($user->hasRole('Siswa')) {
            // Ambil tugas yang khusus untuk kelas siswa tersebut
            $assignments = Assignment::with(['course', 'submissions' => function($query) use ($user) {
                $query->where('user_id', $user->id); // Cek apakah siswa ini sudah mengumpulkan
            }])->where('classroom_id', $user->classroom_id)
              ->orderBy('deadline_date', 'asc')
              ->get();
              
            return view('siswa.assignments', compact('assignments'));
        } 
        
        // Jika yang login adalah Admin / Guru
        $assignments = Assignment::with(['course', 'classroom', 'submissions'])->orderBy('created_at', 'desc')->get();
        $courses = Course::orderBy('title')->get();
        $classrooms = Classroom::orderBy('grade_level')->get();
        
        return view('admin.assignments', compact('assignments', 'courses', 'classrooms'));
    }

    // 2. Guru: Menyimpan Tugas Baru
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'course_id' => 'required|exists:courses,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'deadline_date' => 'required|date',
            'description' => 'nullable|string',
            'attachment_file' => 'nullable|file|max:262144', // Maks 256MB
        ]);

        $data = $request->except('attachment_file');

        // Menangani upload lampiran soal PDF/Doc
        if ($request->hasFile('attachment_file')) {
            $file = $request->file('attachment_file');
            $fileName = 'soal_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/assignments');
            
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $data['attachment_url'] = 'files/assignments/' . $fileName;
        }

        Assignment::create($data);
        return redirect()->back()->with('success', 'Tugas baru berhasil diterbitkan ke kelas!');
    }

    // 3. Guru: Menghapus Tugas
    public function destroy($id)
    {
        $assignment = Assignment::findOrFail($id);
        
        // Hapus file soal jika ada
        if($assignment->attachment_url && File::exists(public_path($assignment->attachment_url))) {
            File::delete(public_path($assignment->attachment_url));
        }
        
        $assignment->delete();
        return redirect()->back()->with('success', 'Tugas berhasil dihapus.');
    }

    // 4. Guru: Melihat Detail & Menilai Pekerjaan Siswa
    public function show($id)
    {
        // Ambil data tugas beserta seluruh siswa yang sudah mengumpulkan
        $assignment = Assignment::with(['course', 'classroom', 'submissions.user'])->findOrFail($id);
        return view('admin.assignments_show', compact('assignment'));
    }

    // 5. Guru: Memberikan Nilai & Feedback
    public function grade(Request $request, $submission_id)
    {
        $request->validate([
            'score' => 'required|integer|min:0|max:100',
            'teacher_feedback' => 'nullable|string'
        ]);

        $submission = AssignmentSubmission::findOrFail($submission_id);
        $submission->update([
            'score' => $request->score,
            'teacher_feedback' => $request->teacher_feedback
        ]);

        return redirect()->back()->with('success', 'Nilai berhasil disimpan!');
    }

    // ==========================================
    // FUNGSI KHUSUS UNTUK SISWA
    // ==========================================

    // 6. Siswa: Mengirim Jawaban (Upload / Teks)
    public function submit(Request $request, $assignment_id)
    {
        $request->validate([
            'answer_text' => 'nullable|string',
            'answer_file' => 'nullable|file|max:262144',
        ]);

        // Pastikan minimal salah satu diisi (teks atau file)
        if (!$request->filled('answer_text') && !$request->hasFile('answer_file')) {
            return redirect()->back()->withErrors(['error' => 'Anda harus mengisi teks jawaban atau mengunggah file!']);
        }

        $assignment = Assignment::findOrFail($assignment_id);
        
        // Cek apakah sudah lewat deadline
        if(now() > $assignment->deadline_date) {
            return redirect()->back()->withErrors(['error' => 'Maaf, batas waktu pengumpulan tugas ini sudah lewat.']);
        }

        $data = [
            'assignment_id' => $assignment->id,
            'user_id' => Auth::id(),
            'answer_text' => $request->answer_text,
        ];

        // Menangani upload file jawaban dari siswa
        if ($request->hasFile('answer_file')) {
            $file = $request->file('answer_file');
            $fileName = 'jawaban_' . Auth::id() . '_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/submissions');
            
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $data['answer_file_url'] = 'files/submissions/' . $fileName;
        }

        // Simpan atau update jika siswa mengumpulkan ulang (sebelum dinilai)
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
                                          ->where('user_id', Auth::id())
                                          ->first();

        if ($submission) {
            // Jika sudah dinilai, tidak bisa diubah
            if ($submission->score !== null) {
                return redirect()->back()->withErrors(['error' => 'Tugas sudah dinilai oleh Guru dan tidak dapat diubah.']);
            }
            // Hapus file lama jika ada
            if ($request->hasFile('answer_file') && $submission->answer_file_url && File::exists(public_path($submission->answer_file_url))) {
                File::delete(public_path($submission->answer_file_url));
            }
            $submission->update($data);
        } else {
            AssignmentSubmission::create($data);
        }

        return redirect()->back()->with('success', 'Jawaban berhasil dikumpulkan!');
    }
}