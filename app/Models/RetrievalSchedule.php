<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetrievalSchedule extends Model
{
    protected $primaryKey = 'schedule_id';
    public $timestamps = false;

    protected $fillable = [
        'frequency_days',
        'start_datetime',
        'is_active',
        'updated_at',
        'updated_by',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'updated_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'user_id');
    }

    public function retrievalLogs()
    {
        return $this->hasMany(RetrievalLog::class, 'schedule_id', 'schedule_id');
    }
}