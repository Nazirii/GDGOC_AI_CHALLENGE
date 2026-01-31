<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Services\JobService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class JobController extends Controller
{
    public function __construct(
        private JobService $jobService
    ) {}

    /**
     * Get all jobs with pagination and search.
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->jobService->getAll([
            'search' => $request->input('search'),
            'limit' => $request->input('limit', 10),
            'page' => $request->input('page', 1),
        ]);

        return response()->json($result);
    }


    /**
     * Store a new job.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        $job = $this->jobService->create($validated);

        return response()->json([
            'data' => [
                'id' => $job->id,
                'title' => $job->title,
                'description' => $job->description,
                'status' => $job->status,
            ],
        ], 201);
    }

    /**
     * Get a single job.
     */
    public function show(int $id): JsonResponse
    {
        $job = $this->jobService->getById($id);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found',
            ], 404);
        }

        return response()->json([
            'data' => $job,
        ]);
    }

    /**
     * Update a job.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $job = Job::find($id);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found',
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'string|max:255',
            'description' => 'string',
    
        ]);

        $updated = $this->jobService->update($job, $validated);

        return response()->json([
            'message' => 'Job updated successfully',
            'data' => $updated,
        ]);
    }

    /**
     * Delete a job.
     */
    public function destroy(int $id): JsonResponse
    {
        $job = Job::find($id);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found',
            ], 404);
        }

        $this->jobService->delete($job);

        return response()->json([
            'message' => 'Job deleted successfully',
        ]);
    }
}
