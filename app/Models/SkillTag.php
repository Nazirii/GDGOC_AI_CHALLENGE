<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'skill_name',
        'required_level',
        'requirement_type',
        'level_definition',
        'nice_to_have_criteria',
        'ai_reason',
    ];

    protected $casts = [
        'requirement_type' => 'string',
        'level_definition' => 'array',
        'nice_to_have_criteria' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the job that owns this skill tag.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * Scope for approved skill tags only.
     */
 
    /**
     * Scope for pending skill tags.
     */
    public function scopePending($query)
    {
        return $query->where('hr_decision', 'pending');
    }

    /**
     * Scope for rejected skill tags.
     */
    public function scopeRejected($query)
    {
        return $query->where('hr_decision', 'rejected');
    }

    /**
     * Scope for required skills only.
     */


    /**
     * Approve this skill tag.
     */
    public function approve(): bool
    {
        return $this->update(['hr_decision' => 'approved']);
    }

    /**
     * Reject this skill tag.
     */
    public function reject(): bool
    {
        return $this->update(['hr_decision' => 'rejected']);
    }

    /**
     * Check if skill tag is approved.
     */
    public function isApproved(): bool
    {
        return $this->hr_decision === 'approved';
    }

    /**
     * Check if skill tag is pending.
     */
    public function isPending(): bool
    {
        return $this->hr_decision === 'pending';
    }
}
