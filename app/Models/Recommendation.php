<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recommendation extends Model
{
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'assessment_id',
        'skill_match_score',
        'interest_score',
        'final_score',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function careerRole()
    {
        return $this->belongsTo(CareerRole::class, 'role_id', 'role_id');
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id', 'assessment_id');
    }
}