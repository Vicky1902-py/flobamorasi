<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    protected $fillable = [
        'course_id',      // Relasi ke E-Book (Mata Pelajaran)
        'classroom_id',   // Ditugaskan untuk kelas mana
        'title',          // Judul Tugas
        'description',    // Instruksi Tugas
        'attachment_url', // File lampiran soal (PDF/Doc)
        'deadline_date'   // Batas waktu pengumpulan
    ];

    protected $casts = [
        'deadline_date' => 'datetime',
    ];

    // Relasi ke E-Book
    public function course() {
        return $this->belongsTo(Course::class);
    }

    // Relasi ke Kelas
    public function classroom() {
        return $this->belongsTo(Classroom::class);
    }

    // Relasi ke Pengumpulan Tugas Siswa
    public function submissions() {
        return $this->hasMany(AssignmentSubmission::class);
    }
}