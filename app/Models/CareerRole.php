<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareerRole extends Model
{
    protected $primaryKey = 'role_id';
    public $timestamps = false;

    protected $fillable = [
        'role_name',
        'it_branch',
        'description',
    ];

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'role_skills', 'role_id', 'skill_id')
                    ->withPivot(['posting_count', 'frequency_weight']); 
    }

    public function jobPostings()
    {
        return $this->belongsToMany(JobPosting::class, 'job_posting_roles', 'role_id', 'posting_id');
    }

    public function recommendations()
    {
        return $this->hasMany(Recommendation::class, 'role_id', 'role_id');
    }

    public function questions() 
    { 
        return $this->hasMany(Question::class, 'role_id', 'role_id'); 
    }
}