# WCC JobMatchAI — Laravel edition

A Laravel 13 / PHP 8.3 port of **JobMatchAI**, the explainable-AI job recommendation platform for
World Citi Colleges – Quezon City graduating students, alumni and participating employers
(thesis: *JobMatchAI: An Explainable Artificial Intelligence-Based Career Intelligence Platform…*, Dec 2026).

The original C#/ASP.NET Core system is the source; this port follows the **thesis design** (Figure 3 ERD,
Figure 5 DFD, Figure 6 UML) wherever the two differ. See `docs/ANALYSIS.md` for the full comparison.

## Modules (thesis scope → Laravel code)

| Thesis module | Laravel implementation |
| --- | --- |
| Resume parsing (PdfPig / OpenXML SDK) | `ResumeTextExtractor` — `smalot/pdfparser` for PDF, `ZipArchive` for DOCX. Text-based files only, no OCR. |
| Early-screening privacy masking (Presidio) | `PiiMasker` — calls Presidio analyzer/anonymizer REST when `PII_DRIVER=presidio`; always also masks the profile's own name/address, emails, PH phone numbers, URLs and header addresses. |
| Skills ontology mapping (Semantic Kernel) | `SkillExtractor` + `skills_ontology` table (canonical names + aliases, admin-managed). Whole-word matching ported from the C# engine. |
| 384-d embeddings + cosine similarity (ONNX all-MiniLM-L6-v2) | `EmbeddingService` — `EMBEDDING_DRIVER=http` calls a sentence-transformers server running all-MiniLM-L6-v2; default `local` uses a 384-d hashed bag-of-words vector (no model download, but not semantic). |
| Predictive ranking + SHAP (ML.NET Random Forest) | `MatchingEngine` — weighted additive model (required skills, semantic similarity, program, certifications, experience) ported from the C# `MatchingEngineService`. Contributions are exact Shapley values for this additive model. **No Random Forest** — the trained model was not in the C# repository either. |
| Role-based portals + JWT | Session auth for the three web portals (`job_seeker`, `employer`, `admin`); Sanctum tokens for the REST API. |
| Application tracking + interview unmasking | `job_applications` with `submitted → shortlisted → interview_requested / withdrawn`; identity is revealed only after the employer requests an interview **and** the candidate approves (both timestamps logged). |

## Panel revisions (final defense, Dec 9 2026)

All ten panel comments are implemented — name validation (no numbers/symbols/double spaces), company-profile setup
right after email verification, industry dropdown, Career Center encoding of companies and vacancies, student
portfolio, curriculum and other unneeded job fields removed, highlighted required fields, mandatory required skill,
and percentages in the breakdown. Details: `docs/ANALYSIS.md` §4.

Email verification needs a mail server in production (`MAIL_MAILER=smtp`, `MAIL_HOST`, …). Locally the default
`MAIL_MAILER=log` writes the verification link to `storage/logs/laravel.log`.

## Database (thesis Figure 3)

`users`, `job_seeker_profiles`, `resumes`, `job_postings`, `skills_ontology`, `resume_skills`, `job_skills`,
`match_scores`, `job_applications`, plus `company_profiles` and `portfolio_items` from the panel revisions (+ Laravel's sessions/cache/jobs/personal_access_tokens).
Embeddings are stored as JSON so the app runs on SQLite, MySQL or PostgreSQL. To use pgvector as in the
thesis, change the two `embedding` columns to `vector(384)` in a PostgreSQL-only migration and move the
cosine computation into SQL (`1 - (a <=> b)`).

## Run locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # seeds the Skills Ontology; APP_ENV=local also seeds demo accounts
php artisan serve
```

Demo accounts (local only, password `Password123`): `seeker@jobmatch.test`, `employer@jobmatch.test`,
`admin@jobmatch.test` (Career Center). Production administrators are created from the console only:

```bash
php artisan jobmatch:create-admin admin@yourdomain.ph "Platform Administrator"
```

`QUEUE_CONNECTION=sync` processes resumes during the upload request. For production set
`QUEUE_CONNECTION=database` and run `php artisan queue:work`.

## Tests

```bash
php artisan test
```

21 tests / 198 assertions. Covers: every panel revision, consent-gated registration + email verification, admin role cannot be self-registered, DOCX extraction + masking +
alias→canonical skill mapping, rejection of unreadable files, ranking and Shapley sum, the full
apply → interview request → candidate approval → unmask flow, role/ownership boundaries,
vacancy approval, deactivation, every portal page rendering, and the API.

## REST API

| Method | Route | Auth |
| --- | --- | --- |
| POST | `/api/auth/token` (`email`, `password`, `device_name`) | — |
| DELETE | `/api/auth/token` | token |
| GET | `/api/jobs`, `/api/jobs/{id}` | — |
| GET | `/api/me` | token |
| GET | `/api/me/recommendations` | token (job seeker) |

## Not ported from the C# snapshot

Gemini "Jay-Jay" assistant, social feed, inbox/messaging, placement records, academic records,
alumni directory, external job listings, profile photos, email verification and password reset.
Several of these (placements, academic records, career office tools) are outside the thesis scope
("Exclusion of School OJT and Institutional Reporting"). See `docs/ANALYSIS.md`.
