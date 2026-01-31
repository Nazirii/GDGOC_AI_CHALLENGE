<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Models\Candidate;
use App\Models\SkillTag;
use App\Services\JobService;
use App\Services\SkillTagService;
use App\Services\CandidateService;
use App\Services\GeminiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;


class TestCrud extends Command
{
    protected $signature = 'test:crud {action}';
    protected $description = 'Test CRUD operations: job, skill, candidate, generate-skills, compare';
    public function __construct(private CandidateService $candidateService)
    {
        parent::__construct();
    }
    public function handle()
    {
        $action = $this->argument('action');

        match ($action) {
            'job' => $this->testJobCrud(),
            'skill' => $this->testSkillTagCrud(),
            'candidate' => $this->testCandidateCrud(),
            'generate-skills' => $this->testGenerateSkills(),
            'generate-candidates' => $this->testGenerateCandidates(),
            'compare' => $this->testCompare(),
            'all' => $this->runAll(),
            default => $this->error("Unknown action: {$action}. Use: job, skill, candidate, generate-skills, generate-candidates, compare, all"),
        };
    }

    private function testJobCrud()
    {
        $this->info('=== Testing Job CRUD ===');
        $service = app(JobService::class);

        // Create
        $this->info('Creating job...');
        $job = Job::create([
            'title' => 'Senior Backend Developer',
            'description' => '## Tentang Posisi
Kami mencari Senior Backend Developer yang akan bertanggung jawab membangun dan memelihara sistem backend skala enterprise untuk platform fintech dengan jutaan transaksi harian.

## Tanggung Jawab Utama
- Merancang dan mengimplementasikan arsitektur microservices yang scalable
- Memimpin code review dan mentoring junior developer
- Mengoptimasi performa database untuk handle 10,000+ concurrent users
- Mengimplementasikan CI/CD pipeline dan automated testing
- Berkolaborasi dengan tim DevOps untuk deployment ke Kubernetes

## Kualifikasi Wajib
- Minimal 4 tahun pengalaman sebagai Backend Developer
- Expert dalam Laravel/Lumen dengan pengalaman production di sistem high-traffic
- Mahir dalam database design (PostgreSQL/MySQL) termasuk query optimization, indexing strategy, dan replication
- Pengalaman nyata dengan Docker dan container orchestration (Kubernetes)
- Familiar dengan message queue (RabbitMQ/Kafka) untuk event-driven architecture
- Pengalaman implementasi REST API dengan standar OpenAPI/Swagger
- Memahami security best practices (OWASP, encryption, JWT/OAuth2)

## Kualifikasi Nice-to-Have
- Pengalaman dengan cloud services (AWS/GCP/Azure)
- Familiar dengan monitoring tools (Prometheus, Grafana, ELK Stack)
- Kontribusi ke open source project
- Sertifikasi AWS/GCP

## Kriteria Level
- Beginner: Fresh graduate atau < 1 tahun pengalaman, butuh bimbingan intensif
- Intermediate: 1-3 tahun pengalaman, bisa kerja mandiri untuk task standar
- Advanced: 4+ tahun pengalaman, bisa lead project dan membuat keputusan arsitektur',
            'status' => 'open',
        ]);
        $this->info("Created job ID: {$job->id}");

        // Read
        $this->info('Reading job...');
        $found = $service->getById($job->id);
        $this->info("Found: {$found['title']}");

        // Update
        $this->info('Updating job...');
        $service->update($job, ['title' => 'Senior Backend Developer']);
        $job->refresh();
        $this->info("Updated title: {$job->title}");

        // List
        $this->info('Listing jobs...');
        $list = $service->getAll(['limit' => 5]);
        $this->info("Total jobs: {$list['meta']['total']}");

        $this->info("✅ Job CRUD OK. Job ID: {$job->id}");
        return $job;
    }

    private function testSkillTagCrud()
    {
        $this->info('=== Testing SkillTag CRUD ===');
        $service = app(SkillTagService::class);

        // Get or create job
        $job = Job::first();
        if (!$job) {
            $job = $this->testJobCrud();
        }

        // Create
        $this->info('Creating skill tag...');
        $skill = $service->create($job, [
            'skill_name' => 'Laravel',
            'required_level' => 'Intermediate',
            'requirement_type' => 'required',
            'level_definition' => [
                'Beginner' => 'Basic CRUD',
                'Intermediate' => 'API development',
                'Advanced' => 'System architecture',
            ],
            'nice_to_have_criteria' => ['Lead project', 'Microservices'],
            'ai_reason' => 'Manual test',
        ]);
        $this->info("Created skill ID: {$skill->id}");

        // Read
        $this->info('Reading skill...');
        $found = $service->getById($skill->id);
        $this->info("Found: {$found->skill_name}");

        // Update
        $this->info('Updating skill...');
        $service->update($skill, ['required_level' => 'Advanced']);
        $skill->refresh();
        $this->info("Updated level: {$skill->required_level}");

        // List
        $this->info('Listing skills for job...');
        $skills = $service->getAllByJob($job);
        $this->info("Total skills: " . count($skills));

        $this->info("✅ SkillTag CRUD OK. Skill ID: {$skill->id}");
        return $skill;
    }

    private function testGenerateSkills()
    {
        $this->info('=== Testing Generate Skills with LLM ===');

        $job = Job::first();
        $exitstingSkills = $job ? $job->skillTags()->pluck('skill_name')->toArray() : [];
        if (!$job) {
            $job = $this->testJobCrud();
        }

        $this->info("Job: {$job->title}");
        $this->info("Description: " . substr($job->description, 0, 100) . '...');

        try {
            $gemini = app(GeminiService::class);
            $skillTagService = app(SkillTagService::class);
            
            $this->info('Calling Gemini API...');
            $llmResponse = $gemini->generateSkillTags($job->title, $job->description,$exitstingSkills);

            $this->info('LLM returned ' . count($llmResponse) . ' skills');

            // Save to DB
            $this->info('Saving to database...');
            $saved = $skillTagService->generateFromLLM($job, $llmResponse);

            foreach ($saved as $skill) {
                $this->line("  - {$skill['skill_name']} ({$skill['required_level']})");
            }

            $this->info("✅ Generate Skills OK. Created " . count($saved) . " skills");
        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
        }
    }

    private function testCandidateCrud()
    {
        $this->info('=== Testing Candidate CRUD ===');
        $service = app(CandidateService::class);

        $job = Job::first();
        if (!$job) {
            $job = $this->testJobCrud();
        }

        // Create (manual, without file upload)
        $this->info('Creating candidate...');
        $candidate = Candidate::create([
            'job_id' => $job->id,
            'name' => 'Test Candidate',
            'email' => 'test@example.com',
            'phone' => '081234567890',
            'cv_file_path' => 'test/dummy.pdf',
            'cv_parsed_text' => 'Backend developer dengan 3 tahun pengalaman Laravel. Familiar dengan REST API dan MySQL.',
            'status' => 'pending',
        ]);
        $this->info("Created candidate ID: {$candidate->id}");

        // Read
        $this->info('Reading candidate...');
        $found = $service->getById($candidate->id);
        $this->info("Found: {$found->name}");

        // Update status
        $this->info('Updating status...');
        $service->updateStatus($candidate, 'reviewed');
        $candidate->refresh();
        $this->info("Updated status: {$candidate->status}");

        // List
        $this->info('Listing candidates for job...');
        $list = $service->getAllByJob($job, ['limit' => 5]);
        $this->info("Total candidates: {$list['meta']['total']}");

        $this->info("✅ Candidate CRUD OK. Candidate ID: {$candidate->id}");
        return $candidate;
    }
    private function testGenerateCandidates()
    {
        $this->info('=== Testing Generate Candidates with LLM ===');
        // Implement candidate generation test if needed
        $job = Job::first();
        $file = new UploadedFile(
    storage_path('app/tes/tes2.pdf'),
    'tes2.pdf',
    'application/pdf',
    null,
    true // test mode
);


        if (!$job) {
            return response()->json(['message' => 'Job not found'], 404);
        }

       $this->info("Job: {$job->title}");

        
            $this->info('Creating candidate...');   
        $candidate = $this->candidateService->create(
            $job,
            $file
        );

        $this->info(
    'Created candidate :: ' . json_encode(
        $this->candidateService->formatCandidate($candidate)
    )
);
    }

    private function testCompare()
    {
        $this->info('=== Testing Compare Candidates ===');
        
        // Get job with candidates
        $job = Job::whereHas('candidates')->first();
        
        if (!$job) {
            $this->error('No job with candidates found. Please create candidates first.');
            return;
        }

        $candidates = $job->candidates()->take(4)->get();
        
        if ($candidates->count() < 2) {
            $this->error('Need at least 2 candidates to compare. Found: ' . $candidates->count());
            return;
        }

        $candidateIds = $candidates->pluck('id')->toArray();
        
        $this->info("Job: {$job->title}");
        $this->info("Comparing " . count($candidateIds) . " candidates: " . implode(', ', $candidateIds));
        
        try {
            $this->info('Calling comparison API...');
            
            $result = $this->candidateService->compareCandidates(
                $job,
                $candidateIds,
                'Bandingkan berdasarkan pengalaman teknis dan potensi leadership'
            );

            $this->info('✅ Comparison completed!');
            $this->newLine();
            
            // Display executive summary
            $this->info('📊 Executive Summary:');
            $this->line($result['executive_summary'] ?? 'N/A');
            $this->newLine();
            
            // Display ranking
            $this->info('🏆 Ranking:');
            foreach ($result['ranking'] ?? [] as $rank) {
                $this->line("  #{$rank['rank']} - {$rank['name']} (Score: {$rank['score']})");
                $this->line("      ✓ {$rank['key_strength']}");
                $this->line("      ⚠ {$rank['key_concern']}");
                $this->line("      → {$rank['verdict']}");
                $this->newLine();
            }
            
            // Display hiring recommendation
            if (isset($result['hiring_recommendation'])) {
                $this->info('💼 Hiring Recommendation:');
                $rec = $result['hiring_recommendation'];
                if (isset($rec['if_one'])) {
                    $this->line("  If hiring 1: {$rec['if_one']['pick']}");
                    $this->line("  Reason: {$rec['if_one']['reason']}");
                }
                $this->newLine();
            }
            
            // Display full result as JSON
            $this->info('📄 Full comparison result saved to storage/logs/comparison-result.json');
            Storage::disk('local')->put(
                'logs/comparison-result.json',
                json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );
            
        } catch (\Exception $e) {
            $this->error("❌ Comparison failed: " . $e->getMessage());
            $this->error($e->getTraceAsString());
        }
    }

    private function runAll()
    {
        $this->testJobCrud();
        $this->newLine();
        $this->testSkillTagCrud();
        $this->newLine();
        $this->testGenerateSkills();
        $this->newLine();
        $this->testCandidateCrud();
        $this->newLine();
        $this->info('🎉 All tests completed!');
    }
}
