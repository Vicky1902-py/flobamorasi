<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\LessonCompletion;
use App\Models\LessonSubmission;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AcademicController extends Controller
{
    public function index()
    {
        $classrooms = Classroom::orderBy('grade_level')->get();
        $subjects = Subject::orderBy('code')->get();
        return view('admin.academics', compact('classrooms', 'subjects'));
    }

    public function showClassroom($id)
    {
        $classroom = Classroom::with(['users' => function ($query) {
            $query->whereHas('role', function ($q) {
                $q->where('name', 'Siswa');
            })->orderBy('name', 'asc');
        }])->findOrFail($id);

        $studentIds = $classroom->users->pluck('id');
        $studentStats = [];

        if ($studentIds->isNotEmpty()) {
            $assignmentSubs = AssignmentSubmission::whereIn('user_id', $studentIds)->get()->groupBy('user_id');
            $lessonCompletions = LessonCompletion::whereIn('user_id', $studentIds)->get()->groupBy('user_id');
            $lessonSubs = Schema::hasTable('lesson_submissions')
                ? LessonSubmission::whereIn('user_id', $studentIds)->get()->groupBy('user_id')
                : collect();

            foreach ($studentIds as $sid) {
                $subs = $assignmentSubs->get($sid, collect());
                $gradedSubs = $subs->whereNotNull('score');
                $lksSubs = $lessonSubs->get($sid, collect());
                $gradedLks = $lksSubs->whereNotNull('score');

                $studentStats[$sid] = [
                    'assignment_submitted' => $subs->count(),
                    'assignment_avg' => $gradedSubs->isNotEmpty() ? round($gradedSubs->avg('score')) : null,
                    'lks_submitted' => $lksSubs->count(),
                    'lks_avg' => $gradedLks->isNotEmpty() ? round($gradedLks->avg('score')) : null,
                    'lessons_completed' => $lessonCompletions->get($sid, collect())->count(),
                ];
            }
        }

        return view('admin.academics_show', compact('classroom', 'studentStats'));
    }

    public function storeClassroom(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'grade_level' => 'required|string|max:20',
            'department' => 'nullable|string|max:100',
        ]);

        Classroom::create($request->only('name', 'grade_level', 'department'));
        return redirect()->back()->with('success', 'Kelas baru berhasil ditambahkan!');
    }

    public function updateClassroom(Request $request, $id)
    {
        $classroom = Classroom::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'grade_level' => 'required|string|max:20',
            'department' => 'nullable|string|max:100',
        ]);

        $classroom->update($request->only('name', 'grade_level', 'department'));
        return redirect()->back()->with('success', 'Data kelas berhasil diperbarui!');
    }

    public function storeSubject(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:subjects',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        Subject::create($request->only('code', 'name', 'description'));
        return redirect()->back()->with('success', 'Mata Pelajaran berhasil ditambahkan!');
    }

    public function updateSubject(Request $request, $id)
    {
        $subject = Subject::findOrFail($id);

        $request->validate([
            'code' => 'required|string|max:50|unique:subjects,code,' . $subject->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $subject->update($request->only('code', 'name', 'description'));
        return redirect()->back()->with('success', 'Mata Pelajaran berhasil diperbarui!');
    }

    public function destroyClassroom($id)
    {
        Classroom::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Kelas berhasil dihapus.');
    }

    public function destroySubject($id)
    {
        Subject::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Mata Pelajaran berhasil dihapus.');
    }
}
