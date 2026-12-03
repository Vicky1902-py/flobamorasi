<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    protected $fillable = ['name', 'grade_level', 'department'];

    public function users()
    {
        return $this->hasMany(User::class);
    }
}