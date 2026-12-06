<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentAnswer extends Model
{
    protected $primaryKey = null; // sebab dia ambil primary key dari model lain, so takde primary key sendiri
    public $incrementing = false; // This model does not have an auto-incrementing primary key
    public $timestamps = false;

    protected $fillable = [
        'question_id',
        'assessment_id',
        'answer_value',
    ];

    public function question()
    {
        return $this->belongsTo(Question::class, 'question_id', 'question_id');
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id', 'assessment_id');
    }
}