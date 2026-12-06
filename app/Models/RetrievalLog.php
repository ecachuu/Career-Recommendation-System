<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetrievalLog extends Model
{
    protected $primaryKey = 'retrieval_log_id';
    public $timestamps = false;

    protected $fillable = [
        'started_at',
        'completed_at',
        'status',
        'postings_retrieved',
        'error_message',
        'schedule_id',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function schedule()
    {
        return $this->belongsTo(RetrievalSchedule::class, 'schedule_id', 'schedule_id');
    }
}