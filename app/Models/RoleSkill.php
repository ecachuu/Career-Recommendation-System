<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoleSkill extends Model
{
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'skill_id',
        'posting_count',
        'frequency_weight',
    ];

    public function careerRole()
    {
        return $this->belongsTo(CareerRole::class, 'role_id', 'role_id');
    }

    public function skill()
    {
        return $this->belongsTo(Skill::class, 'skill_id', 'skill_id');
    }
}