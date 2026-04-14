<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectionModel extends Model
{
    protected $table = 'election';

   protected $fillable = [
  'election_uuid',
  'organization_name',
  'school_year_id',
  'start_date',
  'end_date',
  'recovery_phrase',
  'status',
];

protected $casts = [
  'recovery_phrase' => 'array',
  'start_date' => 'date',
  'end_date' => 'date',
];

}
