<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['subject_id', 'teacher_id', 'title', 'description', 'cover_image', 'status'];

    public function subject() { return $this->belongsTo(Subject::class); }
    public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
    public function chapters() { return $this->hasMany(Chapter::class)->orderBy('sort_order'); }
}