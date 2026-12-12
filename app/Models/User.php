<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $primaryKey = 'user_id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'user_role',
        'created_at',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function githubProfile()
    {
        return $this->hasOne(GithubProfile::class, 'user_id', 'user_id');
    }

    public function assessments()
    {
        return $this->hasMany(Assessment::class, 'user_id', 'user_id');
    }

    public function updatedSchedules()
    {
        return $this->hasMany(RetrievalSchedule::class, 'updated_by', 'user_id');
    }
}