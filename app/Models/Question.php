<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $primaryKey = 'question_id';
    public $timestamps = false;

    protected $fillable = [
        'question_text',
        'question_type',
        'question_order',
        'skill_id',
    ];

    public function skill()
    {
        return $this->belongsTo(Skill::class, 'skill_id', 'skill_id');
    }

    public function answers()
    {
        return $this->hasMany(AssessmentAnswer::class, 'question_id', 'question_id');
    }

    public function careerRole() 
    { 
        return $this->belongsTo(CareerRole::class, 'role_id', 'role_id'); 
    }
}