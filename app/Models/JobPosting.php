<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobPosting extends Model
{
    protected $primaryKey = 'posting_id';
    public $timestamps = false;

    protected $fillable = [
        'jsearch_job_id',
        'job_title',
        'job_employer',
        'job_city',
        'job_country',
        'job_apply_link',
        'job_description',
        'posted_at',
        'retrieved_at',
    ];

    protected $casts = [
        'posted_at' => 'datetime',
        'retrieved_at' => 'datetime',
    ];

    public function careerRoles()
    {
        return $this->belongsToMany(CareerRole::class, 'job_posting_roles', 'posting_id', 'role_id');
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'job_posting_skills', 'posting_id', 'skill_id');
    }
}