<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\Classroom;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // Menampilkan daftar pengguna beserta pilihan kelas
    public function index()
    {
        $users = User::with(['role', 'classroom'])->orderBy('created_at', 'desc')->get();
        $roles = Role::all();
        $classrooms = Classroom::orderBy('grade_level')->get();
        return view('admin.users', compact('users', 'roles', 'classrooms'));
    }

    // Menyimpan pengguna baru dengan opsi kelas
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role_id' => 'required|exists:roles,id',
            'classroom_id' => 'nullable|exists:classrooms,id',
        ]);

        // Cek secara spesifik apakah peran yang dipilih bernama "Siswa"
        $role = Role::find($request->role_id);
        $isSiswa = ($role && $role->name === 'Siswa');

        User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => $request->role_id,
            // Jika Siswa, simpan id kelasnya. Jika Guru/Admin, biarkan kosong (null)
            'classroom_id' => $isSiswa ? $request->classroom_id : null,
            'status' => 'active',
        ]);

        return redirect()->back()->with('success', 'Pengguna baru berhasil ditambahkan!');
    }

    // Menghapus pengguna
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        if (auth()->id() == $user->id) {
            return redirect()->back()->withErrors(['error' => 'Anda tidak bisa menghapus akun Anda sendiri.']);
        }

        $user->delete();
        return redirect()->back()->with('success', 'Pengguna berhasil dihapus.');
    }
}