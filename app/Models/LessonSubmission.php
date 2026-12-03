<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonSubmission extends Model
{
    protected $fillable = [
        'lesson_id',
        'user_id',
        'answer_text',
        'answer_file_url',
        'score',
        'teacher_feedback',
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
