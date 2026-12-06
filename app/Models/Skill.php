<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    protected $primaryKey = 'skill_id';
    public $timestamps = false;

    protected $fillable = [
        'skill_name',
    ];

    public function synonyms()
    {
        return $this->hasMany(SkillSynonym::class, 'skill_id', 'skill_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class, 'skill_id', 'skill_id');
    }

    public function careerRoles()
    {
        return $this->belongsToMany(CareerRole::class, 'role_skills', 'skill_id', 'role_id')
                    ->withPivot(['posting_count', 'frequency_weight']);
    }

    public function jobPostings()
    {
        return $this->belongsToMany(JobPosting::class, 'job_posting_skills', 'skill_id', 'posting_id');
    }

    public function skillEvidences()
    {
        return $this->hasMany(SkillEvidence::class, 'skill_id', 'skill_id');
    }
}