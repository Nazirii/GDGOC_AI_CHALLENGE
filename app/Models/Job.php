<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the user who created this job.
     */

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    /**
     * Get all skill tags for this job.
     */
    public function skillTags(): HasMany
    {
        return $this->hasMany(SkillTag::class);
    }

    /**
     * Get only approved skill tags.
     */
    public function approvedSkillTags(): HasMany
    {
        return $this->hasMany(SkillTag::class)->where('hr_decision', 'approved');
    }

    /**
     * Get only pending skill tags (waiting for HR approval).
     */
    public function pendingSkillTags(): HasMany
    {
        return $this->hasMany(SkillTag::class)->where('hr_decision', 'pending');
    }

    /**
     * Scope for open jobs only.
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    /**
     * Scope for draft jobs.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Check if job has all required skill tags approved.
     */
    public function hasApprovedSkillTags(): bool
    {
        return $this->skillTags()->where('hr_decision', 'approved')->exists();
    }

    /**
     * Get count of approved skill tags.
     */
    public function getApprovedSkillTagsCountAttribute(): int
    {
        return $this->approvedSkillTags()->count();
    }
}
