<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolYearModel extends Model
{
    protected $table = 'schoolyear';

    protected $fillable = [
        'school_year',
        'semester',
        'is_active',
    ];
}
