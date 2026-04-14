<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartyList extends Model
{
    protected $table = 'partylist';

    protected $fillable = [
        'partylist_name',
        'election_id',
        'school_year_id',
    ];

    public function election()
    {
        return $this->belongsTo(ElectionModel::class, 'election_id');
    }

    public function schoolYear()
    {
        return $this->belongsTo(SchoolYearModel::class, 'school_year_id');
    }
}
