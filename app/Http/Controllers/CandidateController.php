<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Services\CandidateService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CandidateController extends Controller
{
    public function __construct(
        private CandidateService $candidateService
    ) {}

    /**
     * Upload CV and create candidate with AI evaluation.
     */
    public function store(Request $request, int $jobId): JsonResponse
    {
        $job = Job::find($jobId);

        if (!$job) {
            return response()->json(['message' => 'Job not found'], 404);
        }

        $validated = $request->validate([
            'cv_file' => 'required|file|mimes:pdf|max:5120', // 5MB max
        ]);

        $candidate = $this->candidateService->create(
            $job,
            $request->file('cv_file')
        );

        return response()->json([
            'message' => 'Candidate created and evaluated successfully',
            'data' => $this->candidateService->formatCandidate($candidate),
        ], 201);
    }

    /**
     * Get all candidates for a job.
     */
    public function index(Request $request, int $jobId): JsonResponse
    {
        $job = Job::find($jobId);

        if (!$job) {
            return response()->json(['message' => 'Job not found'], 404);
        }

        $result = $this->candidateService->getAllByJob($job, [
            'limit' => $request->input('limit', 10),
            'page' => $request->input('page', 1),
            'status' => $request->input('status'),
            'sort_by' => $request->input('sort_by', 'ai_score'),
            'sort_dir' => $request->input('sort_dir', 'desc'),
        ]);

        return response()->json($result);
    }

    /**
     * Get single candidate detail.
     */
    public function show(int $jobId, int $id): JsonResponse
    {
        $candidate = $this->candidateService->getById($id);

        if (!$candidate || $candidate->job_id != $jobId) {
            return response()->json(['message' => 'Candidate not found'], 404);
        }

        return response()->json([
            'data' => $this->candidateService->formatCandidate($candidate),
        ]);
    }

    /**
     * Update candidate status.
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $candidate = $this->candidateService->getById($id);

        if (!$candidate) {
            return response()->json(['message' => 'Candidate not found'], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,reviewed,shortlisted,rejected',
        ]);

        $updated = $this->candidateService->updateStatus($candidate, $validated['status']);

        return response()->json([
            'message' => 'Status updated',
            'data' => $this->candidateService->formatCandidate($updated),
        ]);
    }

    /**
     * Re-evaluate candidate with LLM.
     */
    public function reEvaluate(int $id): JsonResponse
    {
        $candidate = $this->candidateService->getById($id);

        if (!$candidate) {
            return response()->json(['message' => 'Candidate not found'], 404);
        }

        $evaluated = $this->candidateService->evaluateWithLLM($candidate);

        return response()->json([
            'message' => 'Candidate re-evaluated',
            'data' => $this->candidateService->formatCandidate($evaluated),
        ]);
    }

    /**
     * Delete candidate.
     */
    public function destroy(int $id): JsonResponse
    {
        $candidate = $this->candidateService->getById($id);

        if (!$candidate) {
            return response()->json(['message' => 'Candidate not found'], 404);
        }

        $this->candidateService->delete($candidate);

        return response()->json(['message' => 'Candidate deleted']);
    }

    /**
     * Compare multiple candidates (max 4) for a job.
     */
    public function compare(Request $request, int $jobId): JsonResponse
    {
        $job = Job::find($jobId);

        if (!$job) {
            return response()->json(['message' => 'Job not found'], 404);
        }

        $validated = $request->validate([
            'candidate_ids' => 'required|array|min:2|max:4',
            'candidate_ids.*' => 'required|integer|exists:candidates,id',
            'comparison_focus' => 'nullable|string|max:500',
        ]);

        try {
            $result = $this->candidateService->compareCandidates(
                $job,
                $validated['candidate_ids'],
                $validated['comparison_focus'] ?? null
            );

            return response()->json([
                'message' => 'Candidates compared successfully',
                'data' => $result,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Comparison failed: ' . $e->getMessage()], 500);
        }
    }
}
