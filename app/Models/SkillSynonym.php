<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkillSynonym extends Model
{
    protected $table = 'skills_synonyms';
    protected $primaryKey = 'synonym_id';
    public $timestamps = false;

    protected $fillable = [
        'synonym_text',
        'skill_id',
    ];

    public function skill()
    {
        return $this->belongsTo(Skill::class, 'skill_id', 'skill_id');
    }
}