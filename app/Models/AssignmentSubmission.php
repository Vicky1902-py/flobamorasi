<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSubmission extends Model
{
    protected $fillable = [
        'assignment_id',   // Relasi ke Tugas
        'user_id',         // Relasi ke Siswa yang mengumpulkan
        'answer_text',     // Jawaban berbentuk teks/esai
        'answer_file_url', // File jawaban (Foto/PDF/Word)
        'score',           // Nilai dari Guru (0-100)
        'teacher_feedback' // Catatan/Umpan balik dari Guru
    ];

    // Relasi ke Data Tugas
    public function assignment() {
        return $this->belongsTo(Assignment::class);
    }

    // Relasi ke Data Siswa
    public function user() {
        return $this->belongsTo(User::class);
    }
}