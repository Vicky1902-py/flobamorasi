<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AssignmentController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->hasRole('Siswa')) {
            $assignments = Assignment::with(['course', 'submissions' => function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }])->where('classroom_id', $user->classroom_id)
                ->orderBy('deadline_date', 'asc')
                ->get();

            return view('siswa.assignments', compact('assignments'));
        }

        $assignments = Assignment::with(['course', 'classroom.users.role', 'submissions'])->orderBy('created_at', 'desc')->get();
        $courses = Course::orderBy('title')->get();
        $classrooms = Classroom::orderBy('grade_level')->get();

        return view('admin.assignments', compact('assignments', 'courses', 'classrooms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'course_id' => 'required|exists:courses,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'deadline_date' => 'required|date',
            'description' => 'nullable|string',
            'attachment_file' => 'nullable|file|max:262144',
        ]);

        $data = $request->except('attachment_file');
        $data['deadline_date'] = \Carbon\Carbon::parse($request->deadline_date)->format('Y-m-d H:i:s');

        if ($request->hasFile('attachment_file')) {
            $file = $request->file('attachment_file');
            $fileName = 'soal_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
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

    public function update(Request $request, $id)
    {
        $assignment = Assignment::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'course_id' => 'required|exists:courses,id',
            'classroom_id' => 'required|exists:classrooms,id',
            'deadline_date' => 'required|date',
            'description' => 'nullable|string',
            'attachment_file' => 'nullable|file|max:262144',
        ]);

        $data = $request->except('attachment_file');
        $data['deadline_date'] = \Carbon\Carbon::parse($request->deadline_date)->format('Y-m-d H:i:s');

        if ($request->hasFile('attachment_file')) {
            if ($assignment->attachment_url && File::exists(public_path($assignment->attachment_url))) {
                File::delete(public_path($assignment->attachment_url));
            }
            $file = $request->file('attachment_file');
            $fileName = 'soal_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/assignments');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $data['attachment_url'] = 'files/assignments/' . $fileName;
        }

        $assignment->update($data);
        return redirect()->back()->with('success', 'Tugas berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $assignment = Assignment::with('submissions')->findOrFail($id);

        if ($assignment->attachment_url && File::exists(public_path($assignment->attachment_url))) {
            File::delete(public_path($assignment->attachment_url));
        }

        foreach ($assignment->submissions as $submission) {
            if ($submission->answer_file_url && File::exists(public_path($submission->answer_file_url))) {
                File::delete(public_path($submission->answer_file_url));
            }
        }

        $assignment->delete();
        return redirect()->back()->with('success', 'Tugas berhasil dihapus.');
    }

    public function show($id)
    {
        $assignment = Assignment::with(['course', 'classroom', 'submissions.user'])->findOrFail($id);
        return view('admin.assignments_show', compact('assignment'));
    }

    public function grade(Request $request, $submission_id)
    {
        $request->validate([
            'score' => 'required|integer|min:0|max:100',
            'teacher_feedback' => 'nullable|string',
        ]);

        $submission = AssignmentSubmission::findOrFail($submission_id);
        $submission->update([
            'score' => $request->score,
            'teacher_feedback' => $request->teacher_feedback,
        ]);

        return redirect()->back()->with('success', 'Nilai berhasil disimpan!');
    }

    public function submit(Request $request, $assignment_id)
    {
        $request->validate([
            'answer_text' => 'nullable|string',
            'answer_file' => 'nullable|file|max:262144',
        ]);

        if (!$request->filled('answer_text') && !$request->hasFile('answer_file')) {
            return redirect()->back()->withErrors(['error' => 'Anda harus mengisi teks jawaban atau mengunggah file!']);
        }

        $assignment = Assignment::findOrFail($assignment_id);

        if (now()->gt(\Carbon\Carbon::parse($assignment->deadline_date))) {
            return redirect()->back()->withErrors(['error' => 'Maaf, batas waktu pengumpulan tugas ini sudah lewat.']);
        }

        $data = [
            'assignment_id' => $assignment->id,
            'user_id' => Auth::id(),
            'answer_text' => $request->answer_text,
        ];

        if ($request->hasFile('answer_file')) {
            $file = $request->file('answer_file');
            $fileName = 'jawaban_' . Auth::id() . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('files/submissions');

            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $fileName);
            $data['answer_file_url'] = 'files/submissions/' . $fileName;
        }

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($submission) {
            if ($submission->score !== null) {
                return redirect()->back()->withErrors(['error' => 'Tugas sudah dinilai oleh Guru dan tidak dapat diubah.']);
            }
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
