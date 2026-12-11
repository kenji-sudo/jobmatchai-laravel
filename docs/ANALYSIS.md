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

Recommendation for the manuscript: describe the ranking honestly as a transparent weighted formula with additive
per-criterion contributions, and do not call it a Random Forest or call the contributions SHAP values,
unless a model is actually trained, committed and evaluated. The C# system and the Laravel migration both
implement the weighted formula.

## 3. Laravel migration (this repository)

*Updated 11 December 2026.* An earlier Laravel prototype in this repository followed the thesis ERD (9 tables,
hashed embeddings, an unmasking flow). It was **replaced** by a migration of the C# system itself, so that both
versions behave the same and use one database:

- the same PostgreSQL schema (table and column names identical to the EF Core model; existing C# databases are used as they are);
- the same pages and design (Razor views converted to Blade, with the original CSS, JavaScript and images);
- the same rules (matching weights, publication rules, staff permissions, verification codes, password hashes).

Consequences for the gaps in section 2:
- G1, G2, G3, G5, G7, G8 and G10 describe the C# system, and now describe the Laravel version too.
- G6 (interview unmasking) is not implemented in either version. Portfolio links and resume details are revealed to an employer from the Shortlisted status onward, as in C#.

The full comparison, thesis traceability and discrepancy list are in [`MIGRATION-REPORT.md`](MIGRATION-REPORT.md).

## 4. Panel revisions (final defense, 9 Dec 2026 — 1 week to comply, due 16 Dec 2026)

| # | Panel comment | Laravel (migrated) | How |
|---|---|---|---|
| 1 | Numbers, symbols and spaces in names | ✅ | `PersonName` rule on registration, profile and contact-person fields (letters including ñ and accents, single spaces). `CompanyName` rule for companies. |
| 2 | After verification, immediately set up company profile | ✅ | A verified registration sends employers to `/portal/company`. Vacancies are locked until the company profile exists. |
| 3 | Dropdown in Industry | ✅ | `Industries::ALL` (22 items), enforced on the server |
| 4 | Career center inputs data instead of employer | ✅ | `/staff/encode`: companies and vacancies. A Placement Officer's entries are verified and published at once; an Admin's need review. |
| 5 | Portfolio in students | ✅ | `/portal/portfolio`. Employers see links only from Shortlisted onward. |
| 6 | Curriculum – not applicable | ✅ | Not in the vacancy form. The columns are kept for existing records. |
| 7 | Highlight required fields if can't post | ✅ | Server field errors are highlighted (`partials/form-errors` + `jobmatch-panel-revisions.js`). |
| 8 | Required skills must be required | ✅ | "Select at least one required skill." (vacancy form and encode form) |
| 9 | Breakdown must have percentages | ✅ | `partials/match-breakdown`: columns Met, Weight, Contribution and Total match, all in percent |
| 10 | Other job-posting data not needed | ✅ | Benefits, insurance and salary-period fields removed from the forms. The columns are kept. |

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

Checks at the time of the C# revisions: 225 API/database + 231 web (C#). Current Laravel results: [`TEST-REPORT.md`](TEST-REPORT.md).
