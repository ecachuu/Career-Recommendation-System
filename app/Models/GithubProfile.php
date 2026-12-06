<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GithubProfile extends Model
{
    protected $primaryKey = 'profile_id';
    public $timestamps = false;

    protected $fillable = [
        'github_username',
        'github_user_id',
        'status',
        'started_at',
        'completed_at',
        'user_id',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function skillEvidences()
    {
        return $this->hasMany(SkillEvidence::class, 'profile_id', 'profile_id');
    }
}