<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Classroom;
use App\Models\Subject;

class AcademicController extends Controller
{
    public function index()
    {
        $classrooms = Classroom::orderBy('grade_level')->get();
        $subjects = Subject::orderBy('code')->get();
        return view('admin.academics', compact('classrooms', 'subjects'));
    }

    // ==========================================
    // TAMBAHAN: Meliat Detail Kelas & Daftar Siswa
    // ==========================================
    public function showClassroom($id)
    {
        // Ambil data kelas beserta relasi siswanya, diurutkan berdasarkan nama abjad
        $classroom = Classroom::with(['users' => function($query) {
            $query->whereHas('role', function($q) {
                $q->where('name', 'Siswa');
            })->orderBy('name', 'asc');
        }])->findOrFail($id);
        
        return view('admin.academics_show', compact('classroom'));
    }

    public function storeClassroom(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'grade_level' => 'required|string|max:20',
            'department' => 'nullable|string|max:100',
        ]);

        Classroom::create($request->all());
        return redirect()->back()->with('success', 'Kelas baru berhasil ditambahkan!');
    }

    public function storeSubject(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:subjects',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        Subject::create($request->all());
        return redirect()->back()->with('success', 'Mata Pelajaran berhasil ditambahkan!');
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