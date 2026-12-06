<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobPostingSkill extends Model
{
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'skill_id',
        'posting_id',
    ];

    public function skill()
    {
        return $this->belongsTo(Skill::class, 'skill_id', 'skill_id');
    }

    public function jobPosting()
    {
        return $this->belongsTo(JobPosting::class, 'posting_id', 'posting_id');
    }
}