<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrolledStudent extends Model
{
    protected $table = 'enrolled_student';

    protected $fillable = [
        'id_number',
        'name',
        'organization_name',
    ];
}
