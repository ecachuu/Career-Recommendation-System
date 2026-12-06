<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobPostingRole extends Model
{
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'posting_id',
    ];

    public function careerRole()
    {
        return $this->belongsTo(CareerRole::class, 'role_id', 'role_id');
    }

    public function jobPosting()
    {
        return $this->belongsTo(JobPosting::class, 'posting_id', 'posting_id');
    }
}