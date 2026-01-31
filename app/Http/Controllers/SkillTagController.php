<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\SkillTag;
use App\Services\SkillTagService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\GeminiService;

class SkillTagController extends Controller
{
    public function __construct(
        private SkillTagService $skillTagService,
        private GeminiService $geminiService
    ) {}

    /**
     * Generate skill tags from LLM based on job description.
     */

    public function generateFromLLM(Request $request, int $jobId): JsonResponse
    {
        $job = Job::find($jobId);
        $existingSkills = $job ? $job->skillTags()->pluck('skill_name')->toArray() : [];
        if (!$job) {
            return response()->json([
                'message' => 'Job not found',
            ], 404);
        }

        // Validasi bahwa job memiliki description
        if (!$job->description) {
            return response()->json([
                'message' => 'Job description is required for LLM generation',
            ], 400);
        }

        $llmResponse = $this->geminiService->generateSkillTags($job->title, $job->description, $existingSkills);

        $skillTags = $this->skillTagService->generateFromLLM($job, $llmResponse);

        return response()->json([
            'message' => 'Skill tags generated successfully',
            'data' => $skillTags,
        ], 201);
    }

    /**
     * Create a new skill tag for a job.
     */
    public function store(Request $request, int $jobId): JsonResponse
    {
        $job = Job::find($jobId);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found',
            ], 404);
        }

        $validated = $request->validate([
            'skill_name' => 'required|string',
            'required_level' => 'required|in:Beginner,Intermediate,Advanced',
            'requirement_type' => 'required|in:required,optional',
            'level_definition' => 'array|nullable',
            'nice_to_have_criteria' => 'array|nullable',
            'ai_reason' => 'string|nullable',
        ]);

        $skillTag = $this->skillTagService->create($job, $validated);

        return response()->json([
            'data' => $this->skillTagService->formatSkillTag($skillTag),
        ], 201);
    }

    /**
     * Get all skill tags for a job.
     */
    public function index(int $jobId): JsonResponse
    {
        $job = Job::find($jobId);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found',
            ], 404);
        }

        $skillTags = $this->skillTagService->getAllByJob($job);

        return response()->json([
            'data' => $skillTags,
        ]);
    }

    /**
     * Get a single skill tag.
     */
    public function show(int $jobId, int $id): JsonResponse
    {
        $skillTag = $this->skillTagService->getById($id);

        if (!$skillTag || $skillTag->job_id != $jobId) {
            return response()->json([
                'message' => 'Skill tag not found',
            ], 404);
        }

        return response()->json([
            'data' => $this->skillTagService->formatSkillTag($skillTag),
        ]);
    }

    /**
     * Update a skill tag.
     */
    public function update(Request $request, int $jobId, int $id): JsonResponse
    {
        $skillTag = $this->skillTagService->getById($id);

        if (!$skillTag || $skillTag->job_id != $jobId) {
            return response()->json([
                'message' => 'Skill tag not found',
            ], 404);
        }

        $validated = $request->validate([
            'skill_name' => 'string|nullable',
            'required_level' => 'in:Beginner,Intermediate,Advanced|nullable',
            'requirement_type' => 'in:required,optional|nullable',
            'level_definition' => 'array|nullable',
            'nice_to_have_criteria' => 'array|nullable',
        ]);

        $updated = $this->skillTagService->update($skillTag, $validated);

        return response()->json([
            'data' => $this->skillTagService->formatSkillTag($updated),
        ]);
    }

    public function destroy(int $jobId, int $id): JsonResponse
    {
        $skillTag = $this->skillTagService->getById($id);

        if (!$skillTag || $skillTag->job_id != $jobId) {
            return response()->json([
                'message' => 'Skill tag not found',
            ], 404);
        }

        $this->skillTagService->delete($skillTag);

        return response()->json([
            'message' => 'Skill tag deleted successfully',
        ]);
    }
}
