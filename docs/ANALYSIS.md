# JobMatchAI — System vs. Thesis Analysis and Laravel Conversion

Prepared 10 December 2026. Sources: `JobMatchAI-main.zip` (C#/.NET snapshot) and `JobMatch_Thesis_9_1.pdf` (155 pp.).

## 1. What the thesis says the system is

Four modules (Scope, Ch. 1): (1) resume parsing (PdfPig/OpenXML) + Presidio PII masking;
(2) Semantic Kernel skill extraction against a Skills Ontology + all-MiniLM-L6-v2 384-d embeddings via ONNX Runtime;
(3) ML.NET Random Forest ranking + SHAP explanations; (4) three role portals (job seeker, employer, admin) over a JWT REST API.
Data: PostgreSQL + pgvector, 9 tables (Figure 3). Applications move Submitted → Shortlisted → Interview Requested / Withdrawn,
and applicant identity stays masked until the employer requests an interview and approval is logged.

## 2. What the C# code actually does (gaps to resolve before/at defense)

| # | Thesis claim | C# snapshot | Severity |
|---|---|---|---|
| G1 | ML.NET Random Forest ranks candidates | `MatchingEngineService` is a weighted formula (skills 50 / program 25 / certifications 15 / experience 10). `candidateRankingModel.zip` is not in the repo; README says `/api/Resume` returns 503. | **High** — the paper's core AI claim |
| G2 | SHAP feature attributions | Per-criterion points from the formula (no SHAP library). | High |
| G3 | ONNX all-MiniLM-L6-v2 embeddings + cosine similarity | `EmbeddingService` exists but is **not registered** in `Program.cs`; no `.onnx` model in the repo. | High |
| G4 | Presidio via its service API | Uses the `ManagedCode.Presidio` .NET port in-process; AI resume-extraction route disabled. | Medium |
| G5 | PostgreSQL + pgvector | SQLite by default; Npgsql optional; no pgvector column. | Medium |
| G6 | Interview **unmasking** with `unmask_requested_at` / `unmask_approved_at` | **No unmasking feature exists** (no code references "unmask"). | **High** — it is in the ERD, DFD 5.0 and the employer RQ4 evaluation |
| G7 | 9 tables, roles job_seeker/employer/admin | ~20 entities (Students, Alumni, Placements, AcademicRecords, Feed, Internship…) and a PlacementOfficer role. | Medium |
| G8 | Delimitation: no OJT/placement/institutional reporting | Placement records, academic records and career-office tools exist. | Medium |
| G9 | Statuses Submitted/Shortlisted/Interview Requested/Withdrawn | Pending/Hired/Rejected/OfferAccepted/OfferDeclined/Internship. | Low |
| G10 | Semantic Kernel for skill extraction | Semantic Kernel is wired to **Google Gemini** (Jay-Jay chat assistant); Gemini is barely mentioned in the paper. | Medium |
| G11 | Final defense date | Approval sheet: **Dec 09, 2026**; Gantt (Appendix L): **2026-12-11**. | Low — fix one |

Recommendation for the manuscript: either (a) describe the ranking honestly as a transparent weighted model whose
per-criterion contributions are exact Shapley values (true for additive models), or (b) train and commit the RF model
and wire the ONNX/Presidio services before claiming them. The Laravel port implements (a) plus real cosine similarity.

## 3. Laravel conversion (this repository)

Follows the thesis ERD exactly (9 tables) plus `company_profiles` and `portfolio_items` from the panel revisions.
Implements G6 (unmasking with candidate approval), real 384-d cosine similarity (local hashing by default, or
all-MiniLM-L6-v2 over HTTP), Presidio-over-REST with built-in fallback masking, and an additive XAI model.
21 automated tests / 198 assertions pass. See README.md.

## 4. Panel revisions (final defense, 9 Dec 2026 — 1 week to comply, due 16 Dec 2026)

| # | Panel comment | Done in Laravel | How |
|---|---|---|---|
| 1 | Numbers, symbols and spaces in names | ✅ | `PersonName` rule on registration, profile edit and contact person: letters (incl. ñ/accents) and single spaces only; browser also strips invalid characters while typing. Company names allow only `& . , ' -`. |
| 2 | After verification, immediately set up company profile | ✅ | Email verification added; the verification link sends employers straight to **Company Profile setup**; the employer portal is locked until it is completed. |
| 3 | Dropdown in Industry | ✅ | 22-item industry list (`config/industries.php`). |
| 4 | Career center inputs data instead of employer | ✅ | Admin is now **Career Center (Admin)**: add partner companies, encode vacancies for them (published immediately, `posted_by` recorded), review applicants. |
| 5 | Portfolio in students | ✅ | Portfolio page (title, type, year, description, link). Employers see it masked; links appear only after unmasking. |
| 6 | Curriculum – not applicable | ✅ | Curriculum eligibility/notes (C# fields) are not in the Laravel job form. |
| 7 | Highlight required fields if can't post | ✅ | Red-outlined fields with the message under each, `*` on required labels, error summary, auto-scroll to first error. |
| 8 | Required skills must be required | ✅ | A vacancy cannot be saved without at least one skill set to *Required*. |
| 9 | Breakdown must have percentages | ✅ | Breakdown table: Requirement met %, Weight %, Contribution %, Total. |
| 10 | Other job-posting data not needed | ✅ | Removed experience level, curriculum, insurance/salary-period fields; kept title, description, type, location, deadline, min. experience, optional salary, target programs, skills. |

### Same revisions applied to the C# system (JobMatchAI-csharp.zip)

| # | C# implementation |
|---|---|
| 1 | `[PersonName]` on register/account DTOs and forms (API + web), live input filter |
| 2 | Employers are redirected to `/portal/company` right after verified registration; Vacancies page requires a company profile |
| 3 | `Industries.All` (22 items) dropdown, enforced with `[Industry]` in the API |
| 4 | `/staff/encode` page + `api/workflow/staff/encode/{companies,jobs}`; Placement Officer entries are verified/published at once |
| 5 | `PortfolioItem` entity + migration `AddPortfolioItems`, `/portal/portfolio`, masked for employers until Shortlisted |
| 6 | Curriculum fields removed from the vacancy forms and job details |
| 7 | Rejected fields listed and highlighted (`_FormErrors`, `jobmatch-panel-revisions.js`) |
| 8 | `VacancyFormInput.Apply` and the encode API require ≥ 1 required skill |
| 9 | `_MatchBreakdown`: Met %, Weight %, Contribution %, Total |
| 10 | Benefits, HMO, life insurance, salary period removed from the forms |

Checks: 225 API/database + 231 web (C#), 23 tests / 207 assertions (Laravel).
