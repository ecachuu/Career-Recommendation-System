<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    protected $primaryKey = 'assessment_id';
    public $timestamps = false;

    protected $fillable = [
        'status',
        'started_at',
        'completed_at',
        'user_id',
    ];

    protected $casts = [ // Cast the 'started_at' and 'completed_at' attributes to datetime objects instead of strings
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function answers()
    {
        return $this->hasMany(AssessmentAnswer::class, 'assessment_id', 'assessment_id');
    }

    public function skillEvidences()
    {
        return $this->hasMany(SkillEvidence::class, 'assessment_id', 'assessment_id');
    }

    public function recommendations()
    {
        return $this->hasMany(Recommendation::class, 'assessment_id', 'assessment_id');
    }
}