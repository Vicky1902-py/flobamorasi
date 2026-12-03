<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = [
        'name', 'primary_color', 'secondary_color', 
        'font_family', 'logo_path', 'favicon_path', 'is_active'
    ];
}