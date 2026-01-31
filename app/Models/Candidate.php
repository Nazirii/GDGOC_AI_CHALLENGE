<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Candidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'name',
        'email',
        'phone',
        'cv_file_path',
        'cv_parsed_text',
        'status',
        'profile_summary',
        'skill_evaluations',
        'missing_skills',
        'job_fit_summary',
        'ai_score',
        'ai_score_note',
    ];

    protected $casts = [
        'profile_summary' => 'array',
        'skill_evaluations' => 'array',
        'missing_skills' => 'array',
        'job_fit_summary' => 'array',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeShortlisted($query)
    {
        return $query->where('status', 'shortlisted');
    }

    public function scopeByScore($query, string $direction = 'desc')
    {
        return $query->orderBy('ai_score', $direction);
    }
}
