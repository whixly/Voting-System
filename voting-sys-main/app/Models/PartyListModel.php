<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ElectionModel;
use App\Models\SchoolYearModel;
use App\Models\CandidatesModel;

class PartyListModel extends Model
{
    protected $table = 'partylist';

    protected $fillable = [
        'election_id',
        'school_year_id',
        'party_name',
    ];

    /**
     * Relationships
     */
    public function election()
    {
        return $this->belongsTo(ElectionModel::class, 'election_id', 'id');
        // If your election model is Election:
        // return $this->belongsTo(Election::class, 'election_id');
    }

    public function schoolYear()
    {
        return $this->belongsTo(SchoolYearModel::class, 'school_year_id', 'id');
        // If your school year model is SchoolYear:
        // return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    /**
     * Candidates that belong to this partylist by name-match:
     * partylist.party_name = candidates.party_list
     */
    public function candidates()
    {
        return $this->hasMany(CandidatesModel::class, 'party_list', 'party_name');
    }
}
