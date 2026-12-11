# C# → Laravel migration report

*11 December 2026.*

Sources:
- the C# system: `JobMatchAI.Web` (ASP.NET Core MVC), `Backend/JobMatchAI` (ASP.NET Core Web API) and its EF Core schema;
- the thesis manuscript (`JobMatch_Thesis_9_1.pdf`), as analysed in [`ANALYSIS.md`](ANALYSIS.md);
- this repository, branch `migration/csharp-parity`.

How the results were obtained is recorded in [`TEST-REPORT.md`](TEST-REPORT.md).

## 1. Architecture

| | C# system | Laravel |
|---|---|---|
| Runtime | .NET 10: MVC web app + separate REST API (JWT) | PHP 8.3, Laravel 13, one application |
| How pages get data | The web app calls the API over HTTP | Controllers and services query the database directly (Eloquent) |
| Database | PostgreSQL (Npgsql) or SQLite | Same schema, PostgreSQL or SQLite; existing C# databases are used unchanged |
| Sign-in | Cookie (web) + JWT/refresh tokens (API) | Laravel session cookie. `refresh_tokens` is kept; reset revokes its rows. |
| Password hashes | Argon2id, own format | Same format (`CSharpPasswordHasher`), verified against a hash produced by the C# code |
| Private files | ASP.NET Data Protection | Laravel encryption (`APP_KEY`). C#-encrypted files cannot be read; see `DATA-MIGRATION.md`. |
| Gemini | Semantic Kernel connector | HTTP call from the server (`App\Services\AI\Gemini`), same system prompt |
| Views and assets | Razor, original CSS/JS/images | Blade conversions of the Razor views; the CSS, JavaScript and images are copied unchanged |

## 2. Feature parity

**Route check.** Attribute routes were extracted from the 15 C# web controllers and compared with `php artisan route:list`. Every C# path has a Laravel route except these three:
- `/access-denied` and `/error`: replaced by Laravel's error pages, which reuse the C# error card;
- `POST /staff/sample-data`: creating sample data, deliberately left out (D3).

**Runtime check.** Crawling every navigation link for all five roles gave no 4xx/5xx responses and no console errors.

| Area | Pages / functions | Status |
|---|---|---|
| Public | Home, Jobs (+ Remotive remote listings), Job details, Skills, Getting started, About, Privacy, Employers (signed in) | Ported |
| Accounts | Login, Register with e-mail code, Forgot password with code, Logout, Profile photo | Ported |
| Student | Profile, edit, career program, skills, certifications, resume upload with review step, recommendations with breakdown, applications, inbox, support request, resume download/preview | Ported |
| Alumni | Profile, employment history, resume, recommendations, applications | Ported |
| Portfolio | Students and alumni; visibility rules as in C# | Ported |
| Employer | Company profile, vacancies (add, edit, close, reopen), applicants, candidate profile (own applicants only), inbox | Ported |
| Staff | Overview, verification, publication approval, accounts (Admin), alumni (Admin), reports + CSV, activity, operations (Gemini screening checklist), encoding, skills catalog, registrar roster, sample-data removal | Ported |
| Feed | Posts, likes, comments, reports, follows, moderation | Ported |
| Jay-Jay | Chat with consent, setup-needed state, clear history | Ported, with persistent history (D2) |
| REST API (`Backend/JobMatchAI`, 21 controllers) | JSON endpoints used by the C# web app and Swagger | **Not ported** as a public API (D1) |

## 3. Thesis traceability

The thesis describes features the C# code did not implement as written (`ANALYSIS.md`, section 2). The migration keeps what the C# code does and does not add claims.

| Thesis item | What the Laravel version implements | Where | Evidence |
|---|---|---|---|
| Module 1: resume parsing (PDF/DOCX) | Text extraction from text-based PDF and DOCX; review/correct step; no OCR | `App\Services\Resume\ResumeTextExtractor`, `ResumePipeline` | T-RES-01..04 |
| Module 1: PII masking (Presidio) | Built-in masking: name, e-mail, phone, address, links. Presidio over REST is optional (`PII_DRIVER=presidio`) and **not tested** here. | `App\Services\AI\PiiMasker` | T-RES-02, T-PRV-01 |
| Module 2: skill extraction against an ontology | Catalog matching (hyphen/space tolerant) plus optional Gemini suggestions. No embeddings. | `ResumeSkillDiscovery`, `TermPattern` | T-RES-03 |
| Module 2: all-MiniLM-L6-v2 embeddings, cosine similarity | **Not implemented** (as in the C# code) | — | — |
| Module 3: Random Forest ranking | **Not implemented.** The weighted formula 50/25/15/10, normalised to specified criteria. | `App\Services\Matching\MatchingEngine` | T-MAT-01, T-MAT-02 |
| Module 3: SHAP explanations | **Not implemented.** The breakdown shows additive per-criterion contributions in percent; they are not labelled SHAP. | `partials/match-breakdown` | T-MAT-02 |
| Module 4: role portals | Student, Alumni, Employer, Placement Officer, Admin | `routes/web.php`, `role` middleware | T-SEC-04, T-UI-01 |
| Module 4: JWT REST API | **Not implemented** in Laravel (D1) | — | — |
| Application statuses | C# statuses: Submitted, Under review, Shortlisted, Interview, Offered, Hired, Rejected, Withdrawn | `App\Services\Workflow\Workflow` | T-WF-01 |
| Masked identity until interview + approval (unmasking) | **Not implemented** (as in the C# code). Details and portfolio links are revealed from Shortlisted. | `Portfolio::REVEAL_STATUSES` | T-WF-01 |
| PostgreSQL | Tested on PostgreSQL 16. No pgvector. | migrations | T-DB-01..05 |
| Panel revisions 1–10 | All ten, as in C# | `ANALYSIS.md` §4 | T-PNL-01..10 |

Evaluation results reported in the thesis (ISO 25010 survey, RQ answers) were obtained with the earlier system. They are **not** results of this migrated application, and nothing here re-measures them.

## 4. Discrepancies between the C# system and the Laravel version

| ID | Difference | Why | Effect |
|---|---|---|---|
| D1 | No separate JWT REST API; the web pages read the database directly | Laravel serves the same pages without the internal HTTP hop. The C# API existed to serve the C# web app. | Swagger and the API are not available. Any external client of the C# API would need new endpoints. The thesis wording about a REST API applies to the C# version only. |
| D2 | Jay-Jay history is stored per user in `assistant_messages` and can be cleared; C# kept it in the session | Requested ("keep history") | History survives sign-out. 500 messages per user at most (the user is asked to clear). Only the last 10 turns are sent to Gemini. |
| D3 | Sample data can only be removed, not created | Requirement: no demo accounts | `POST /staff/sample-data` (add) is absent |
| D4 | Skill matching treats a hyphen and a space alike ("Problem-solving" = "Problem Solving") | Found with a real alumni resume. C# matches only the exact spelling. | Laravel scores can be **higher** than C# for the same data where skills differ only by a hyphen. In the real-resume test: 37.81% → 46.22%. |
| D5 | Reopen with an expired deadline: "Edit the vacancy and choose a new deadline." instead of "…updated in the career service…" | The C# text refers to the separate API | Wording only; same rule |
| D6 | The Operations backup section points to `DATA-MIGRATION.md` and `tools/migrate-from-csharp.sh` instead of listing local backup folders | The C# inventory read a Windows launcher's folders, which a Linux host does not have | Admins see instructions, not a folder list |
| D7 | Original resume files and profile photos uploaded in C# are not readable after migration | Encrypted with ASP.NET Data Protection keys | Text, skills and scores remain. Users re-upload to get a downloadable original. |
| D8 | Saved remote-job plans are not migrated | Different JSON field names | Re-created from suggestions |
| D9 | An empty password is refused before hashing | libsodium raises an error on empty input | Same visible result as C# (sign-in fails) |
| D10 | Staff accounts are created with `jobmatch:create-staff` or `ADMIN_*` on first start | No seeding or demo accounts | Same roles and rights as C# |

**Port defects found and fixed during testing** (not intended differences):
- DOCX drawing offsets (e.g. `31750-22860`) appeared in extracted text.
- The CompanyName rule was missing on the employer company form.
- A local Docker build copied development package caches into the image.
- Laravel's default error pages did not use the WCC design.

## 5. Not verified

Each item lists what is missing to verify it.
- **Live Gemini replies:** no API key was available in the development environment. Only recorded/faked HTTP responses were tested. Needs `GEMINI_API_KEY` on a server.
- **Real e-mail delivery:** tests use Laravel's fake mailer. Needs SMTP settings.
- **Presidio masking:** no Presidio service was available.
- **A copy of the real production database:** not available. Rehearsed on the C# schema with test rows only.
- **OpenStreetMap map embed (About page) and Remotive listings:** blocked by the development sandbox's network policy. They load from the public internet on a normal host.
- **Windows/Laragon script:** written and reviewed, not run (no Windows machine available).
- **This branch on Render:** the live site at https://jobmatchai-laravel.onrender.com still runs `main` (the earlier version). This branch has not been deployed there.
