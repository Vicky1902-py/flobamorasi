<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonCompletion extends Model
{
    protected $fillable = [
        'user_id',
        'lesson_id'
    ];

    // Relasi ke Data Siswa
    public function user() {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Data Materi (Lesson)
    public function lesson() {
        return $this->belongsTo(Lesson::class);
    }
}