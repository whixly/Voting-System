<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ElectionModel;
use App\Models\SchoolYearModel;
use App\Models\PartyListModel;

class CandidatesModel extends Model
{
   // Your table name is plural: candidates
    protected $table = 'candidates';

    protected $fillable = [
        'election_id',
        'school_year_id',
        'name',
        'position',
        'photo_path',
        'platform',
        'party_list',
    ];

    /**
     * Relationships
     */
    public function election()
    {
        return $this->belongsTo(ElectionModel::class, 'election_id', 'id');
        // If your election model is named Election (recommended):
        // return $this->belongsTo(Election::class, 'election_id');
    }

    public function schoolYear()
    {
        return $this->belongsTo(SchoolYearModel::class, 'school_year_id', 'id');
        // If your school year model is named SchoolYear (recommended):
        // return $this->belongsTo(SchoolYear::class, 'school_year_id');
    }

    /**
     * Optional helper relationship:
     * Your schema stores partylist as STRING 'party_list' not partylist_id.
     * This relationship matches partylist.party_name to candidates.party_list.
     */
    public function partylist()
    {
        return $this->belongsTo(PartyListModel::class, 'party_list', 'party_name');
    }
}
