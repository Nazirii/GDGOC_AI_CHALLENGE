<?php

namespace App\Services;

use App\Models\Job;
use App\Models\SkillTag;

class SkillTagService
{
    /**
     * Create a new skill tag for a job.
     */
    public function create(Job $job, array $data): SkillTag
    {
        return $job->skillTags()->create([
            'skill_name' => $data['skill_name'],
            'required_level' => $data['required_level'],
            'requirement_type' => $data['requirement_type'] === 'required' ? 'required' : 'optional',
            'level_definition' => $data['level_definition'] ?? null,
            'nice_to_have_criteria' => $data['nice_to_have_criteria'] ?? null,
            'ai_reason' => $data['ai_reason'] ?? null,

        ]);

    }

    /**
     * Generate skill tags from LLM (multiple).
     */
    public function generateFromLLM(Job $job, array $llmResponse): array
    {
        // Transform data for bulk insert
        $skillsData = array_map(function ($skillData) {
            return [
                'skill_name' => $skillData['skill_name'],
                'required_level' => $skillData['required_level'],
                'requirement_type' => $skillData['requirement_type'] ?? 'required',
                'level_definition' => $skillData['level_definition'] ?? null,
                'nice_to_have_criteria' => $skillData['nice_to_have_criteria'] ?? null,
                'ai_reason' => $skillData['ai_reason'] ?? null,
                'hr_decision' => 'pending',
            ];
        }, $llmResponse);

        // Bulk insert - 1 query only
        $skillTags = $job->skillTags()->createMany($skillsData);

        // Format response
        return collect($skillTags)->map(fn($tag) => $this->formatSkillTag($tag))->toArray();
    }

    /**
     * Get all skill tags for a job.
     */
    public function getAllByJob(Job $job, array $filters = [])
    {
        $query = $job->skillTags();


       
        return $query->latest()->get()->map(function ($tag) {
            return $this->formatSkillTag($tag);
        });
    }

    /**
     * Get a single skill tag.
     */
    public function getById(int $id): ?SkillTag
    {
        return SkillTag::find($id);
    }

    /**
     * Update a skill tag.
     */
    public function update(SkillTag $skillTag, array $data): SkillTag
    {
        $updateData = [];

        if (isset($data['skill_name'])) {
            $updateData['skill_name'] = $data['skill_name'];
        }

        if (isset($data['required_level'])) {
            $updateData['required_level'] = $data['required_level'];
        }

        if (isset($data['requirement_type'])) {
            $updateData['requirement_type'] = $data['requirement_type'] === 'required' ? 'required' : 'optional';
        }

        if (isset($data['level_definition'])) {
            $updateData['level_definition'] = $data['level_definition'];
        }

        if (isset($data['nice_to_have_criteria'])) {
            $updateData['nice_to_have_criteria'] = $data['nice_to_have_criteria'];
        }

        $skillTag->update($updateData);

        return $skillTag;
    }

    /**
     * Approve a skill tag.
     */
  

    /**
     * Reject a skill tag.
     */

    /**
     * Delete a skill tag.
     */
    public function delete(SkillTag $skillTag): bool
    {
        return $skillTag->delete();
    }

    /**
     * Format skill tag for API response.
     */
    public function formatSkillTag(SkillTag $skillTag): array
    {
        return [
            'id' => $skillTag->id,
            'skill_name' => $skillTag->skill_name,
            'required_level' => $skillTag->required_level,
            'requirement_type' => $skillTag->requirement_type,
            'level_definition' => $skillTag->level_definition,
            'nice_to_have_criteria' => $skillTag->nice_to_have_criteria,
            'ai_reason' => $skillTag->ai_reason,
            'updated_at' => $skillTag->updated_at->toIso8601String(),
        ];
    }
}
