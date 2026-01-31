<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    private string $apiKey;

    // private string $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';
    private $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';
    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');

        if (!$this->apiKey) {
            throw new \Exception('Gemini API key not configured');
        }
    }

    /**
     * Generate skill tags from job description.
     */
    public function generateSkillTags(string $jobTitle , string $jobDescription , array $existingSkills = []): array
    {
        $existingSkills=implode(", ", $existingSkills);
        $prompt = $this->buildSkillGenerationPrompt($jobTitle, $jobDescription, $existingSkills);
        // $prompt = "haloooo aku naziri";


        try {
            $response = Http::timeout(45)
            ->withQueryParameters([
                'key' => $this->apiKey])
                ->post($this->apiUrl, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'response_mime_type' => 'application/json',
                        'temperature' => 0.3,
                    ]
                ]);
            // dd($response);
         
            $data = $response->json();

            // Extract text dari response
            $textContent = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if (!$textContent) {
                throw new \Exception('Invalid Gemini response format');
            }

            // Parse JSON dari response
            $skillTags = json_decode($textContent, true);

            if (!is_array($skillTags)) {
                throw new \Exception('Gemini response is not an array');
            }

            return $skillTags;
        } catch (\Exception $e) {
            Log::error('Gemini service error', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Build prompt untuk skill generation.
     */
    private function buildSkillGenerationPrompt(string $jobTitle, string $jobDescription, string $existingSkills ): string
    {
        return <<<PROMPT
Kamu adalah HR AI Assistant yang ahli dalam menganalisis job description dan mengidentifikasi skill requirements.

Berdasarkan job title dan job description di bawah, ekstrak semua skill yang diperlukan.

**Job Title:** {$jobTitle}

**Job Description:**
{$jobDescription}

**Existing Skills to Exclude,tidak usah buat skill yang sudah ada:**
{$existingSkills}

---

Untuk setiap skill, berikan response dalam format JSON array dengan struktur berikut:

```json
[
  {
    "skill_name": "Nama skill (contoh: Laravel, REST API, Docker)",
    "required_level": "Beginner|Intermediate|Advanced",
    "requirement_type": "required|optional",
    "level_definition": {
      "Beginner": "Deskripsi level beginner",
      "Intermediate": "Deskripsi level intermediate",
      "Advanced": "Deskripsi level advanced"
    },
    "nice_to_have_criteria": [
      "Kriteria spesifik/actionable untuk skill yang nice-to-have",
      "Kriteria spesifik/actionable untuk skill yang nice-to-have"
    ],
    "ai_reason": "Alasan mengapa skill ini diperlukan berdasarkan job description"
  }
]
```

**Petunjuk:**
1. Identifikasi minimal 3-8 skill utama yang relevan
2. requirement_type = "required" jika skill critical, "optional" jika nice-to-have
3. Level definition harus spesifik dan actionable
4. Nice-to-have criteria harus concrete dan terukur
5. Gunakan bahasa Indonesia untuk definisi
6. Return HANYA JSON array, tanpa penjelasan tambahan

PROMPT;
    }

    /**
     * Evaluate candidate CV terhadap job skill requirements.
     */
    public function evaluateCandidate(string $cvText, array $skillTags, string $jobTitle): array
    {
        $prompt = $this->buildEvaluationPrompt($cvText, $skillTags, $jobTitle);

        try {
            $response = Http::timeout(60)
                ->withQueryParameters([
                    'key' => $this->apiKey])
                ->post($this->apiUrl, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'response_mime_type' => 'application/json',
                        'temperature' => 0.2,
                    ]
                ]);

            if ($response->failed()) {
                Log::error('Gemini evaluation failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new \Exception('Gemini evaluation failed');
            }

            $data = $response->json();
            $textContent = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if (!$textContent) {
                throw new \Exception('Invalid evaluation response');
            }

            return json_decode($textContent, true);
        } catch (\Exception $e) {
            Log::error('Gemini evaluation error', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Build prompt untuk CV evaluation.
     */
    private function buildEvaluationPrompt(string $cvText, array $skillTags, string $jobTitle): string
    {
        $skillTagsJson = json_encode($skillTags, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
Kamu adalah HR AI Assistant SENIOR yang sangat KETAT dan KRITIS dalam mengevaluasi CV kandidat. Kamu TIDAK mudah terkesan dan selalu mencari bukti KONKRET.

**Job Title:** {$jobTitle}

**Required and Optional Skills:**
{$skillTagsJson}

**Candidate CV:**
{$cvText}

---

## ATURAN EVALUASI KETAT

### Kriteria Level (HARUS DIPATUHI):

**BEGINNER (0-1 tahun)**
- Fresh graduate atau pengalaman < 1 tahun
- Hanya pernah buat project pribadi/kuliah
- Belum pernah deploy ke production
- Butuh supervisi untuk task sederhana
- Skor maksimal: 40

**INTERMEDIATE (1-3 tahun)**
- Pengalaman kerja 1-3 tahun di perusahaan
- Pernah handle production system dengan traffic rendah-menengah
- Bisa kerja mandiri untuk fitur standar
- Belum pernah lead project atau buat keputusan arsitektur
- Skor range: 41-70

**ADVANCED (4+ tahun)**
- Pengalaman kerja 4+ tahun dengan track record jelas
- WAJIB ada bukti: lead project, handle high-traffic, buat arsitektur
- Pernah mentoring junior developer
- Punya kontribusi signifikan (open source, tech blog, speaker)
- Skor range: 71-100

### Red Flags (Turunkan Level):
- Tidak ada tahun/durasi kerja yang jelas → anggap Beginner
- Hanya menyebut "familiar" tanpa bukti project → Beginner
- Project kuliah/bootcamp saja → Beginner
- Tidak ada metrics (users, traffic, scale) → maksimal Intermediate
- Job hopping < 1 tahun per company → kurangi kredibilitas

### Cara Hitung Skor:
- Setiap skill REQUIRED yang Match = +15 poin
- Setiap skill REQUIRED yang Below = -10 poin  
- Setiap skill OPTIONAL yang Match = +5 poin
- Missing skill REQUIRED = -15 poin
- Missing skill OPTIONAL = -5 poin
- Base score = 50, lalu adjust berdasarkan di atas
- Skor final range 0-100

---

Return response dalam format JSON:

```json
{
  "name": "Nama kandidat (dari CV)",
  "email": "Email kandidat (dari CV)",
  "phone": "Nomor telepon kandidat (dari CV)",
  "profile_summary": {
    "overview": "Ringkasan OBJEKTIF latar belakang kandidat, tanpa melebih-lebihkan",
    "key_background": {
      "education": "Pendidikan formal",
      "total_experience": "Total pengalaman KERJA (bukan termasuk kuliah/magang)",
      "current_role": "Role terakhir dengan nama perusahaan",
      "industry_exposure": ["Industry dengan pengalaman nyata"]
    },
    "notable_points": ["Hanya poin yang ada BUKTI konkret di CV"]
  },
  "skill_evaluations": [
    {
      "skill_name": "Nama skill",
      "job_required_level": "Level yang diminta job",
      "candidate_level_estimation": "Level REALISTIS kandidat berdasarkan bukti",
      "match_status": "Overqualified|Match|Below",
      "evidence": ["KUTIP LANGSUNG dari CV yang membuktikan skill ini"],
      "evidence_quality": "Strong|Moderate|Weak|None",
      "meets_nice_to_have_criteria": ["Kriteria yang TERBUKTI terpenuhi"],
      "ai_confidence": "High|Medium|Low",
      "ai_reasoning": "Jelaskan MENGAPA kandidat di level ini, bukan lebih tinggi"
    }
  ],
  "missing_skills": [
    {
      "skill_name": "Skill yang TIDAK ditemukan buktinya",
      "job_required_level": "Level yang diminta",
      "requirement_type": "required|optional",
      "status": "Not Found",
      "ai_note": "Tidak ada mention sama sekali di CV"
    }
  ],
  "job_fit_summary": {
    "short": "Ringkasan JUJUR kecocokan kandidat",
    "strengths": ["Kelebihan yang TERBUKTI"],
    "gaps": ["Kekurangan yang SIGNIFIKAN untuk posisi ini"],
    "red_flags": ["Hal-hal yang perlu di-klarifikasi saat interview"],
    "overall_assessment": "Rekomendasi: Strongly Recommended / Recommended / Consider / Not Recommended"
  },
  "ai_score_suggestion": {
    "score": 0-100,
    "breakdown": {
      "required_skills_score": "Skor dari skill required",
      "optional_skills_score": "Skor dari skill optional",
      "experience_match": "Apakah pengalaman sesuai job requirement"
    },
    "note": "Penjelasan mengapa skor ini, BUKAN skor lebih tinggi"
  }
}
```

**PENTING:** 
- Jangan mudah memberikan "Advanced" - butuh bukti KUAT
- Fresh graduate dengan project kuliah = BEGINNER, bukan Intermediate
- "Familiar dengan X" tanpa bukti project = BEGINNER
- Skor > 70 HANYA untuk kandidat dengan pengalaman production 3+ tahun
- Lebih baik under-estimate daripada over-estimate

**Petunjuk:**
1. Evaluasi HANYA berdasarkan bukti eksplisit di CV
2. match_status: Overqualified (lebih tinggi), Match (sesuai), Below (kurang)
3. confidence: High jika bukti jelas, Medium jika inference, Low jika unclear
4. Score 0-100: Sesuai kecocokan dengan job requirements
5. Gunakan bahasa Indonesia
6. Return HANYA JSON, tanpa penjelasan
PROMPT;
    }

    /**
     * Compare multiple candidates (max 4) for a job position.
     */
    public function compareCandidates(array $candidates, string $jobTitle, array $skillTags, ?string $comparisonFocus = null): array
    {
        if (count($candidates) < 2) {
            throw new \Exception('Minimal 2 kandidat untuk comparison');
        }

        if (count($candidates) > 4) {
            throw new \Exception('Maksimal 4 kandidat untuk comparison');
        }

        $prompt = $this->buildComparisonPrompt($candidates, $jobTitle, $skillTags, $comparisonFocus);

        try {
            $response = Http::timeout(90)
                ->withQueryParameters([
                    'key' => $this->apiKey
                ])
                ->post($this->apiUrl, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'response_mime_type' => 'application/json',
                        'temperature' => 0.2,
                    ]
                ]);

            if ($response->failed()) {
                Log::error('Gemini comparison failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new \Exception('Gemini comparison failed');
            }

            $data = $response->json();
            $textContent = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if (!$textContent) {
                throw new \Exception('Invalid comparison response');
            }

            return json_decode($textContent, true);
        } catch (\Exception $e) {
            Log::error('Gemini comparison error', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Build prompt untuk candidate comparison.
     */
    private function buildComparisonPrompt(array $candidates, string $jobTitle, array $skillTags, ?string $comparisonFocus): string
    {
        $candidatesData = '';
        foreach ($candidates as $index => $candidate) {
            $num = $index + 1;
            $evaluation = is_string($candidate['llm_evaluation']) 
                ? $candidate['llm_evaluation'] 
                : json_encode($candidate['llm_evaluation'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            $candidatesData .= <<<CANDIDATE

--- KANDIDAT #{$num} ---
ID: {$candidate['id']}
Nama: {$candidate['name']}
Email: {$candidate['email']}
AI Score: {$candidate['ai_score']}
Status: {$candidate['status']}

Hasil Evaluasi AI Sebelumnya:
{$evaluation}

CANDIDATE;
        }

        $skillTagsJson = json_encode($skillTags, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        $focusSection = $comparisonFocus 
            ? "\n**Fokus Perbandingan dari HR:**\n{$comparisonFocus}\n" 
            : '';

        return <<<PROMPT
Kamu adalah HR AI Assistant SENIOR yang ahli dalam membandingkan dan meranking kandidat untuk posisi tertentu.

**Job Title:** {$jobTitle}

**Required Skills untuk Posisi Ini:**
{$skillTagsJson}
{$focusSection}
**Data Kandidat yang Dibandingkan:**
{$candidatesData}

---

## TUGAS:
Bandingkan semua kandidat di atas dan berikan analisis komprehensif untuk membantu HR dalam pengambilan keputusan.

## ATURAN COMPARISON:
1. Ranking berdasarkan KECOCOKAN dengan job requirements, bukan siapa yang paling senior
2. Pertimbangkan trade-off antara skill match vs potential vs culture fit
3. Jangan hanya lihat skor, tapi analisis KUALITAS skill dan pengalaman
4. Berikan insight yang ACTIONABLE untuk HR
5. Jika ada comparison_focus dari HR, jawab dengan spesifik

---

Return response dalam format JSON:

```json
{
  "executive_summary": "Ringkasan eksekutif 2-3 kalimat tentang hasil comparison",
  
  "ranking": [
    {
      "rank": 1,
      "candidate_id": 1,
      "name": "Nama kandidat",
      "score": 85,
      "key_strength": "Kelebihan utama yang relevan dengan job",
      "key_concern": "Concern utama yang perlu dipertimbangkan",
      "verdict": "Strongly Recommended / Recommended / Consider / Not Recommended"
    }
  ],
  
  "skill_matrix": {
    "skills": ["Skill 1", "Skill 2", "Skill 3"],
    "matrix": [
      {
        "candidate_id": 1,
        "name": "Nama",
        "levels": {
          "Skill 1": "Advanced",
          "Skill 2": "Intermediate",
          "Skill 3": "Not Found"
        }
      }
    ]
  },
  
  "head_to_head": [
    {
      "aspect": "Technical Depth / Leadership / DevOps Skills / etc",
      "winner": "Nama kandidat yang unggul di aspek ini",
      "reason": "Alasan singkat mengapa kandidat ini unggul"
    }
  ],
  
  "hiring_recommendation": {
    "if_one": {
      "pick": "Nama kandidat",
      "reason": "Alasan detail mengapa kandidat ini pilihan terbaik"
    },
    "if_two": {
      "picks": ["Nama kandidat 1", "Nama kandidat 2"],
      "reason": "Alasan mengapa kombinasi ini optimal"
    }
  },
  
  "interview_focus": {
    "Nama Kandidat 1": [
      "Hal yang harus ditanyakan atau diverifikasi",
      "Topic untuk eksplorasi lebih dalam"
    ],
    "Nama Kandidat 2": [
      "Interview focus untuk kandidat ini"
    ]
  },
  
  "comparison_focus_response": "Jawaban spesifik untuk fokus perbandingan dari HR (jika ada), null jika tidak ada",
  
  "ai_metadata": {
    "model": "gemini-2.5-flash",
    "confidence": "high / medium / low"
  }
}
```

**PENTING:**
- Ranking harus konsisten dengan analisis
- ranking berisi array dengan rank, candidate_id (integer), name, score (integer), key_strength (string), key_concern (string), verdict
- skill_matrix.matrix berisi array dengan candidate_id, name, levels (object dengan key=skill_name, value=level string)
- head_to_head berisi array dengan aspect, winner (nama), reason
- interview_focus adalah object dengan key=nama kandidat, value=array of strings
- Jangan generic, berikan insight SPESIFIK per kandidat
- Pertimbangkan context Indonesia (culture, salary expectation, dll)
- Gunakan bahasa Indonesia
- Return HANYA JSON, tanpa penjelasan tambahan

PROMPT;
    }
}
