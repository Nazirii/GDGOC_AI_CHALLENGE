# AI CV Screening API

Backend of an app that helps recruiters screen CVs: it proposes the skills a job needs, scores each uploaded CV against them with quoted evidence, and compares candidates.

**Team (GDGoC UGM):** Muhammad Adib Naziri and Radishta
**My role:** this backend, and features of the [web interface](https://github.com/Nazirii/ai-cv-screening-frontend)

## Features

- Job postings with required and optional skills, each with a level
- Skill suggestions generated from the job description, which the recruiter can edit
- PDF CV upload, text extraction, and evaluation against the job's skills
- Score from 0 to 100 with quoted evidence, confidence, missing skills, and red flags
- Comparison of 2 to 4 candidates with ranking and interview questions
- Candidate status tracking and re-evaluation

## How a CV is evaluated

```mermaid
sequenceDiagram
  autonumber
  actor R as Recruiter
  participant A as Laravel API
  participant G as Gemini
  participant D as Database

  rect rgba(128, 128, 128, 0.12)
    Note over R,D: Set up the job
    R->>A: job title and description
    A->>G: ask for required skills
    G-->>A: skills with level definitions
    R->>A: review and save skills
    A->>D: store
  end
  R->>A: upload CV (PDF)
  A->>A: extract text
  A->>G: CV, skills, and scoring rubric
  G-->>A: JSON with evidence, gaps, and score
  A->>D: store evaluation
  A-->>R: candidate report
```

## Main decisions

| Decision | Reason |
|---|---|
| Recruiter reviews generated skills | the model's suggestions are not used blindly |
| Rubric with level criteria and point rules in the prompt | more consistent and stricter scores |
| Evidence must be quoted from the CV | a recruiter can check each score |
| JSON response mode | results can be stored and displayed directly |
| Low temperature (0.2) for evaluation | less variation between runs |

## Tech stack

Laravel 12, PHP 8.4, Gemini 2.5 Flash, pdftotext.

## Run locally

Requires PHP 8.4, Composer, pdftotext, and a Gemini API key.

```bash
cp .env.example .env          # set GEMINI_API_KEY
composer install
php artisan key:generate
php artisan migrate           # SQLite by default
php artisan serve --port=3001
```

## Limitations

- The `pdftotext` path is set for Windows in `app/Services/CandidateService.php`.
- The API has no login, and uploaded CVs are stored on the public disk.
- Scoring is done by the model; its accuracy and fairness have not been measured.
- No tests beyond the framework examples.
