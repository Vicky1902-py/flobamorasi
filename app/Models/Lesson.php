<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    protected $fillable = ['chapter_id', 'title', 'content', 'media_url', 'type', 'sort_order', 'is_preview'];
    public function chapter() { return $this->belongsTo(Chapter::class); }
    public function submissions() { return $this->hasMany(LessonSubmission::class); }
}