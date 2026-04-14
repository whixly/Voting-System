<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    protected $table = 'vote';
    protected $fillable = ['election_id', 'user_id', 'encrypted_ballot'];

     public function election()
    {
        return $this->belongsTo(ElectionModel::class, 'election_id');
    }
    public function user() { return $this->belongsTo(User::class); }
}
