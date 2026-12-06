<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkillEvidence extends Model
{
    protected $primaryKey = 'evidence_id';
    public $timestamps = false;

    protected $fillable = [
        'changed_file_count',
        'changed_file_percentage',
        'analysed_at',
        'profile_id',
        'assessment_id',
        'skill_id',
    ];

    protected $casts = [
        'analysed_at' => 'datetime',
    ];

    public function githubProfile()
    {
        return $this->belongsTo(GithubProfile::class, 'profile_id', 'profile_id');
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id', 'assessment_id');
    }

    public function skill()
    {
        return $this->belongsTo(Skill::class, 'skill_id', 'skill_id');
    }
}