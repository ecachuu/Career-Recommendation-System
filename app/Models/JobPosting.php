<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder; // Import the Builder class for type hinting in the scope method
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable; // Import the Prunable trait for pruning old records (sebab nak delete record lebih 6 bulan)

class JobPosting extends Model
{
    use Prunable; // Use the Prunable trait to enable pruning functionality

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

    public function prunable(): Builder
    {
        $cutoffDate = now()->subMonths(6);

        return static::where(function (Builder $query) use ($cutoffDate) {
            // Case 1: posted_at is available and older than 6 months
            $query->whereNotNull('posted_at')
                  ->where('posted_at', '<', $cutoffDate);
        })->orWhere(function (Builder $query) use ($cutoffDate) {
            // Case 2: posted_at is NULL, so fall back to when CareerCompass retrieved it
            $query->whereNull('posted_at')
                  ->where('retrieved_at', '<', $cutoffDate);
        });
    }

    protected function pruning(): void
    {
        $this->careerRoles()->detach();
        $this->skills()->detach();
    }
}