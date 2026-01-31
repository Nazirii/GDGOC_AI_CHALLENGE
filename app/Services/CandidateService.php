<?php

namespace App\Services;

use App\Models\Job;
use App\Models\Candidate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\PdfToText\Pdf;

class CandidateService
{
    private string $pdfToTextPath = 'C:\\Program Files\\xpdf-tools-win-4.06\\bin64\\pdftotext.exe';

    public function __construct(
        private GeminiService $geminiService
    ) {}

    /**
     * Create candidate: upload CV → parse → evaluate → store
     */
    public function create(Job $job,  UploadedFile $cvFile): Candidate
    {
        // 1. Upload CV
        $cvPath = $this->uploadCV($cvFile, $job->id);

        // 2. Parse PDF to text
        $cvText = $this->parseCV($cvFile);

        // 3. Create candidate with basic info
        $candidate = Candidate::create([
            'job_id' => $job->id,
            'cv_file_path' => $cvPath,
            'cv_parsed_text' => $cvText,
            'status' => 'pending',
        ]);

        // 4. Evaluate with LLM
        $this->evaluateWithLLM($candidate, $job);

        return $candidate->fresh();
    }

    /**
     * Upload CV file to storage.
     */
    private function uploadCV(UploadedFile $file, int $jobId): string
    {
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = "cvs/job_{$jobId}/{$filename}";
        
        Storage::disk('public')->put($path, file_get_contents($file));
        
        return $path;
    }

    /**
     * Parse PDF to text using Spatie PdfToText.
     */
    private function parseCV(UploadedFile $file): string
    {
        try {
            // Get temporary path
            $pdfPath = $file->getPathname();

            // Extract text using Spatie with custom pdftotext path
            $text = Pdf::getText($pdfPath,$this->pdfToTextPath);

            // Clean up text
            $text = preg_replace('/\s+/', ' ', $text);
            $text = trim($text);
            $text = iconv('UTF-8', 'UTF-8//IGNORE', $text);

            return $text;
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Evaluate candidate CV with LLM.
     */
    public function evaluateWithLLM(Candidate $candidate, ?Job $job = null): Candidate
    {
        $job = $job ?? $candidate->job;
        
        // Get approved skill tags
        $skillTags = $job->skillTags()
            ->get()
            ->toArray();

        if (empty($skillTags) || empty($candidate->cv_parsed_text)) {
            return $candidate;
        }

        // Call LLM
        $evaluation = $this->geminiService->evaluateCandidate(
            $candidate->cv_parsed_text,
            $skillTags,
            $job->title
        );

        // Update candidate with evaluation
        $candidate->update([
            'name' => $evaluation['name'] ?? null,
            'email' => $evaluation['email'] ?? null,
            'phone' => $evaluation['phone'] ?? null,
            'profile_summary' => $evaluation['profile_summary'] ?? null,
            'skill_evaluations' => $evaluation['skill_evaluations'] ?? null,
            'missing_skills' => $evaluation['missing_skills'] ?? null,
            'job_fit_summary' => $evaluation['job_fit_summary'] ?? null,
            'ai_score' => $evaluation['ai_score_suggestion']['score'] ?? null,
            'ai_score_note' => $evaluation['ai_score_suggestion']['note'] ?? null,
        ]);

        return $candidate->fresh();
    }

    /**
     * Get all candidates for a job.
     */
    public function getAllByJob(Job $job, array $params = []): array
    {
        $limit = $params['limit'] ?? 10;
        $page = $params['page'] ?? 1;
        $status = $params['status'] ?? null;
        $sortBy = $params['sort_by'] ?? 'created_at';
        $sortDir = $params['sort_dir'] ?? 'desc';

        $query = $job->candidates();

    

        $query->orderBy($sortBy, $sortDir);

        $paginated = $query->paginate($limit, ['*'], 'page', $page);

        return [
            'data' => $paginated->map(fn($c) => $this->formatCandidateList($c)),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ],
        ];
    }

    /**
     * Get single candidate by ID.
     */
    public function getById(int $id): ?Candidate
    {
        return Candidate::find($id);
    }

    /**
     * Update candidate status.
     */
    public function updateStatus(Candidate $candidate, string $status): Candidate
    {
        $candidate->update(['status' => $status]);
        return $candidate;
    }

    /**
     * Delete candidate.
     */
    public function delete(Candidate $candidate): bool
    {
        // Delete CV file
        if ($candidate->cv_file_path) {
            Storage::disk('public')->delete($candidate->cv_file_path);
        }

        return $candidate->delete();
    }

    /**
     * Format candidate for API response.
     */
    public function formatCandidate(Candidate $candidate): array
    {
        return [
            'candidate_id' => $candidate->id,
            'job_id' => $candidate->job_id,
            'basic_info' => [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'phone' => $candidate->phone,
                'cv_url' => $candidate->cv_file_path 
                    ? Storage::disk('public')->url($candidate->cv_file_path) 
                    : null,
                'status' => $candidate->status,
                'applied_at' => $candidate->created_at->toIso8601String(),
                'updated_at' => $candidate->updated_at->toIso8601String(),
            ],
            'profile_summary' => $candidate->profile_summary,
            'skill_evaluations' => $candidate->skill_evaluations,
            'missing_skills' => $candidate->missing_skills,
            'job_fit_summary' => $candidate->job_fit_summary,
            'ai_score_suggestion' => [
                'score' => $candidate->ai_score,
                'note' => $candidate->ai_score_note,
            ],
        ];
    }

    /**
     * Format candidate for list (lighter version).
     */
    public function formatCandidateList(Candidate $candidate): array
    {
        return [
            'id' => $candidate->id,
            'name' => $candidate->name,
            'email' => $candidate->email,
            'phone' => $candidate->phone,
            'status' => $candidate->status,
            'ai_score' => $candidate->ai_score,
            'applied_at' => $candidate->created_at->format('Y-m-d'),
        ];
    }

    /**
     * Compare multiple candidates (max 4) for a job.
     */
    public function compareCandidates(Job $job, array $candidateIds, ?string $comparisonFocus = null): array
    {
        // Validate candidate count
        if (count($candidateIds) < 2) {
            throw new \InvalidArgumentException('Minimal 2 kandidat untuk comparison');
        }

        if (count($candidateIds) > 4) {
            throw new \InvalidArgumentException('Maksimal 4 kandidat untuk comparison');
        }

        // Get candidates with validation
        $candidates = Candidate::whereIn('id', $candidateIds)
            ->where('job_id', $job->id)
            ->get();

        if ($candidates->count() !== count($candidateIds)) {
            throw new \InvalidArgumentException('Beberapa kandidat tidak ditemukan atau bukan milik job ini');
        }

        // Prepare candidate data for LLM
        $candidatesData = $candidates->map(function ($candidate) {
            return [
                'id' => $candidate->id,
                'name' => $candidate->name ?? 'Unknown',
                'email' => $candidate->email ?? '-',
                'ai_score' => $candidate->ai_score ?? 0,
                'status' => $candidate->status,
                'llm_evaluation' => [
                    'profile_summary' => $candidate->profile_summary,
                    'skill_evaluations' => $candidate->skill_evaluations,
                    'missing_skills' => $candidate->missing_skills,
                    'job_fit_summary' => $candidate->job_fit_summary,
                    'ai_score_note' => $candidate->ai_score_note,
                ],
            ];
        })->toArray();

        // Get approved skill tags
        $skillTags = $job->skillTags()
            ->get()
            ->toArray();

        // Call LLM comparison
        $comparison = $this->geminiService->compareCandidates(
            $candidatesData,
            $job->title,
            $skillTags,
            $comparisonFocus
        );

        // Format response to match documentation
        return array_merge([
            'job' => [
                'id' => $job->id,
                'title' => $job->title,
            ],
            'generated_at' => now()->toIso8601String(),
            'candidates_compared' => count($candidates),
        ], $comparison);
    }
}
