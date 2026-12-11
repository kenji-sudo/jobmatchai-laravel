# Test report: JobMatchAI Laravel migration

*Branch `migration/csharp-parity`, 11 December 2026.*

**How to read this report.** Every row says how it was checked.

| Kind | What it means |
|---|---|
| **Automated** | A PHPUnit feature test in `tests/Feature`. It sends real HTTP requests through the Laravel application to a real database (SQLite in memory, and separately PostgreSQL 16). E-mail and Gemini are replaced with Laravel fakes. |
| **Runtime** | A command or browser run against a running server or the Docker container, with its output saved in `docs/evidence/`. |
| **Static review** | Code was read and compared, not executed. |
| **Not tested** | Stated with the reason. |

**Environment.**
- The development container: PHP 8.3.6, PHPUnit 12.5.48, PostgreSQL 16.15, Chromium via Playwright, Docker 29.
- Test accounts use `example.test` addresses. No real student, alumni or company data is stored in the repository or used in the evidence files.

**Summary.**
- The automated suite is **50 tests, 480 assertions, all passing on both SQLite and PostgreSQL** (`evidence/phpunit-sqlite.txt`, `evidence/phpunit-pgsql.txt`).
- Every runtime check listed below passed.
- Known gaps are in section F.

## A. Accounts and security

| ID | Feature | Expected | Actual | Result | Evidence | Issue |
|---|---|---|---|---|---|---|
| T-AUTH-01 | Sign-in with a C#-hashed account | A hash made by the C# Argon2 hasher verifies; a wrong password is refused; the hash is not rewritten | As expected; new hashes keep the C# format (49 bytes, version 0x01) | Pass | Automated: `AccountSecurityTest::test_an_account_hashed_by_the_csharp_system_signs_in` | — |
| T-AUTH-02 | Deactivated account | Refused with "Your account has been deactivated." | As expected | Pass | Automated: `test_deactivated_accounts_cannot_sign_in` | — |
| T-AUTH-03 | Registration code; a resend invalidates the old code | The old code is refused after a resend; the newest code registers; a resend within 60 s gets 429 | As expected; privacy acknowledgement recorded | Pass | Automated: `test_registration_needs_the_newest_email_code_and_a_resend_invalidates_the_old_one` | Fixed during testing: the code service used PHP `time()`; it now uses Laravel's clock (same behaviour) |
| T-AUTH-04 | Code attempt limit | After 5 wrong codes, even the right code is refused | As expected | Pass | Automated: `test_a_code_locks_after_five_wrong_attempts` | — |
| T-AUTH-05 | Forgot/reset password | Same answer for unknown, staff and real addresses; only real self-service accounts get mail; new password works, old fails; code single-use; audit entry | As expected | Pass | Automated: `test_password_reset_by_email_code_without_revealing_accounts` | — |
| T-AUTH-06 | Staff roles not self-registrable | `Role=Admin` at registration rejected | As expected | Pass | Automated: in T-AUTH-03 | — |
| T-SEC-01 | Rate limit on sign-in | 31st request in a minute from one address gets 429 | As expected | Pass | Automated: `test_sign_in_is_rate_limited` | — |
| T-SEC-02 | CSRF | POST without token → 419 (guest and signed in) | 419 both | Pass | Runtime: `evidence/ui-crawl.txt`, `evidence/docker-run.txt` | Laravel disables CSRF inside PHPUnit, so it was checked on a running server |
| T-SEC-03 | Name rules (panel 1) | Digits/symbols in names rejected | As expected | Pass | Automated: `CandidateWorkflowTest::test_account_name_rejects_digits`, `StaffToolsTest` contact-name checks | — |
| T-SEC-04 | Role boundaries | Each portal only for its roles; guests to login | As expected (incl. 403 on a running server) | Pass | Automated: `StudentPortalTest::test_other_roles_cannot_open_student_tools`, `test_guests_are_sent_to_login`, `StaffWorkspaceTest::test_staff_pages_render_and_roles_are_enforced`; Runtime: `evidence/ui-crawl.txt` | — |
| T-SEC-05 | Account state rules | No self-deactivation; at least one active admin kept | As expected | Pass | Automated: `StaffWorkspaceTest::test_account_state_rules` | — |
| T-SEC-06 | CSV export | Staff only; cells starting with `= + - @` neutralised | As expected | Pass | Automated: `StaffWorkspaceTest::test_csv_export_is_private_and_guards_formulas` | — |
| T-SEC-07 | Secrets not exposed | `/health` and pages show no keys; `.env` excluded from Git and image | `/health` returns only flags; `.env` git-ignored and in `.dockerignore` | Pass | Runtime: `evidence/ui-crawl.txt`; static review of `.gitignore`/`.dockerignore` | — |

## B. Candidate features, resume and matching

| ID | Feature | Expected | Actual | Result | Evidence | Issue |
|---|---|---|---|---|---|---|
| T-RES-01 | Resume upload types | PDF/DOCX accepted, others rejected | As expected | Pass | Automated: `StudentPortalTest::test_resume_upload_rejects_other_file_types` | Scanned/image-only PDFs are not supported (no OCR); not claimed |
| T-RES-02 | Extract → review → save, with masking | Text extracted; employer-facing text masked; catalog skills linked; unknown skills skipped | As expected | Pass | Automated: `test_resume_upload_masks_text_links_catalog_skills_and_skips_unknown_ones` | — |
| T-RES-03 | DOCX text quality, hyphen matching | Drawing offsets / fallback copies not read as text; "Problem-solving" = "Problem Solving" | As expected | Pass | Automated: `ResumeParsingTest` (2 tests) | Found with a real alumni resume (runtime, not in repo: score 37.81% → 46.22% after the fix). See MIGRATION-REPORT D4. |
| T-RES-04 | Certification step optional | Skipped when no certification is detected | As expected | Pass | Automated: `test_certification_step_is_optional_when_none_detected` | — |
| T-PRV-01 | Masking on the real resume | Name, address, phone, e-mail hidden from employer view | Hidden | Pass | Runtime (10 Dec, scratch DB; the resume is personal data and is not in the repository) | — |
| T-MAT-01 | Weighted score 50/25/15/10 | Skills 2/4 → 25, program → 25, certifications 1/2 active → 7.5 (expired not counted), experience 2/4 years → 5; total 62.5; unspecified criteria left out (skills only: 25/50 = 50%) | Exactly as expected | Pass | Automated: `AccountSecurityTest::test_match_score_uses_50_25_15_10_weights_normalised_to_specified_criteria` | Weighted formula; not a trained model, not SHAP |
| T-MAT-02 | Percentage breakdown (panel 9) | Breakdown with Met, Weight, Contribution, Total in % | Shows 56% for the test case with "Score breakdown" and "Contribution" | Pass | Automated: `StudentPortalTest::test_recommendations_show_percentage_breakdown` | — |
| T-PRF-01 | Profiles without registrar fields | A career program can be set without the C# registrar-only fields; columns kept | As expected | Pass | Automated: `test_career_program_creates_placeholder_profile_without_registrar_fields`, `test_student_pages_render_without_a_profile` | — |
| T-PRF-02 | Skills/certifications owner-scoped | Another user's records cannot be edited | As expected | Pass | Automated: `test_skill_and_certification_crud_is_scoped_to_owner` | — |
| T-PRF-03 | Alumni profile, employment history | Dates validated, owner-scoped | As expected | Pass | Automated: `CandidateWorkflowTest` (2 tests) | — |
| T-WF-01 | Application lifecycle | No skipping steps; employer cannot withdraw; candidate cannot advance; Hired creates placement; inbox + audit per step; candidate profile only for own applicants | As expected | Pass | Automated: `test_application_lifecycle_messages_audits_and_placement` | — |
| T-WF-02 | Unpublished vacancies | Cannot apply to an unapproved vacancy | As expected | Pass | Automated: `test_cannot_apply_to_unapproved_vacancy` | — |
| T-WF-03 | Support requests | Candidate request, staff resolution | As expected | Pass | Automated: `test_support_request_and_staff_resolution` | — |

## C. Employer, staff, feed, assistant

| ID | Feature | Expected | Actual | Result | Evidence | Issue |
|---|---|---|---|---|---|---|
| T-EMP-01 | Company profile first (panel 2) | Vacancies redirect to company setup; industry from list; unique name | As expected | Pass | Automated: `EmployerPortalTest::test_company_profile_is_required_before_vacancies_and_validates_fields` | CompanyName rule was missing; found and fixed |
| T-EMP-02 | Company edit → re-verification | Verified=false + audit | As expected | Pass | Automated: `test_editing_a_verified_company_sends_it_back_for_review` | — |
| T-EMP-03 | Vacancy rules (panels 7, 8) | ≥1 and ≤15 required skills, PH-time deadline, salary order, qualifications; field errors highlighted | As expected | Pass | Automated: `test_vacancy_rules_skills_deadline_and_salary`; Runtime: browser highlight checked 10 Dec | — |
| T-EMP-04 | Ownership, close/reopen, edit → re-approval | Only owner; expired deadline blocks reopen; edit resets approval | As expected | Pass | Automated: `test_only_the_owner_can_edit_close_and_reopen_and_edits_reset_approval` | — |
| T-STF-01 | Verification/approval rights | Only a Placement Officer grants, after review; approval needs a verified employer; Admin can only withdraw | As expected; a vacancy approved via the UI appeared on /jobs (runtime, 10 Dec) | Pass | Automated: `StaffWorkspaceTest::test_only_a_placement_officer_verifies_and_approves_after_review` | — |
| T-STF-02 | Career Center encoding (panel 4) | Officer: company verified + vacancy published; Admin: saved but not verified/published | As expected | Pass | Automated: `StaffToolsTest` (2 tests) | — |
| T-STF-03 | Skills catalog, roster upload | Add/edit/remove/starter; CSV upload and template | As expected | Pass | Automated: `StaffToolsTest` (2 tests) | — |
| T-STF-04 | Sample data | Removal only; nothing created | As expected | Pass | Automated: `test_sample_data_is_only_removed_never_created` | — |
| T-FEED-01 | Feed posting rules | Only verified employers and staff post; hidden/unverified posts not shown | As expected | Pass | Automated: `FeedAndAssistantTest` | — |
| T-FEED-02 | Like, comment, follow, report, moderation | As in C# | As expected | Pass | Automated: `test_like_comment_follow_report_and_moderation` | — |
| T-AI-01 | Jay-Jay setup, consent, history | 503 "setup needed" without key; consent required; history stored and clearable | As expected | Pass | Automated: `test_assistant_needs_setup_consent_and_keeps_history` (Gemini faked) | Live Gemini **not tested** (no key here) |
| T-AI-02 | Context sent to Gemini | Only the last 10 turns + new message; system prompt asks for the user's language | As expected; prompt identical to C# `GeminiService` | Pass | Automated: `test_assistant_sends_only_the_last_ten_turns`; static comparison of prompts | Reply language depends on Gemini; not observed live |

## D. Panel revisions

| ID | Revision | Result | Evidence |
|---|---|---|---|
| T-PNL-01 | Names without numbers/symbols | Pass | T-SEC-03 |
| T-PNL-02 | Company profile right after verified registration | Pass | Automated: `PanelRevisionsTest::test_a_new_employer_goes_straight_to_company_profile_setup` |
| T-PNL-03 | Industry dropdown | Pass | T-EMP-01 (unknown industry rejected) |
| T-PNL-04 | Career Center encodes | Pass | T-STF-02 |
| T-PNL-05 | Portfolio | Pass | Automated: `test_portfolio_links_are_revealed_to_the_employer_only_from_shortlisted`, `test_portfolio_rejects_script_links_and_caps_entries` |
| T-PNL-06 | Curriculum not on the form | Pass | Automated: `test_vacancy_form_omits_removed_fields_but_keeps_the_columns` |
| T-PNL-07 | Highlight failed fields | Pass | T-EMP-03 |
| T-PNL-08 | Required skills required | Pass | T-EMP-03 |
| T-PNL-09 | Percent breakdown | Pass | T-MAT-02 |
| T-PNL-10 | Unneeded vacancy fields removed (columns kept) | Pass | T-PNL-06 test |

## E. Database, deployment, interface

| ID | Feature | Expected | Actual | Result | Evidence | Issue |
|---|---|---|---|---|---|---|
| T-DB-01 | Fresh install on PostgreSQL | Migrations run | 4 migrations, no errors | Pass | Runtime: `evidence/docker-run.txt`; suite on PostgreSQL | — |
| T-DB-02 | Full suite on PostgreSQL | All pass | 50/50 | Pass | `evidence/phpunit-pgsql.txt` | — |
| T-DB-03 | Migrate onto the C# schema | The 29 C# tables keep schema and rows; only 10 Laravel tables added | Schema and row counts unchanged; 10 tables added | Pass | Runtime: `evidence/pg-migration-rehearsal.txt` | — |
| T-DB-04 | C# accounts after migration | Sign in over HTTP with existing passwords; wrong password refused | As expected (Student and Placement Officer); hashes unchanged | Pass | Runtime: `evidence/pg-migration-rehearsal.txt` | — |
| T-DB-05 | Backup, rehearsal, apply, rollback tool | Checksummed backup; rehearsal refuses an existing DB; apply needs `APPLY`; rollback restores exactly | As expected; the rollback removed the Laravel tables and a row written after the backup | Pass | Runtime: `evidence/pg-migration-rehearsal.txt` | Hardened during testing: a failed dump no longer leaves a file; dumps without a checksum or unreadable dumps are refused |
| T-DEP-01 | Docker image | Builds; PostgreSQL driver and sodium present; migrations on request; first Admin bootstrap; staff pages 200 | As expected | Pass | Runtime: `evidence/docker-run.txt` | Dev package cache had leaked into local builds; fixed in `.dockerignore`. Base images came from a mirror because Docker Hub rate-limited this sandbox. |
| T-DEP-02 | Admin bootstrap safety | Existing account never changed; weak password refused | As expected | Pass | Runtime (11 Dec, scratch DB) | — |
| T-DEP-04 | Release package `JobMatchAI-Laravel-Final.zip` | Contains no `.env`, `vendor/`, database files, backups or real personal data; installs with the README quick start | 638 tracked files only (`git archive`); a fresh copy ran `composer install`, `key:generate`, `migrate`, all 46 tests passed, pages answered 200 | Pass | Runtime, 11 Dec | Found during this check and fixed: an empty `tests/Unit` suite in `phpunit.xml` stopped the tests on a fresh copy |
| T-DEP-03 | Windows/Laragon setup script | Sets up the app on Windows | Ran on a team member's Windows PC with Laragon PHP 8.3: "Check passed", "Done" | Pass (reported by the team, screenshot) | `tools/setup-windows.ps1` | Found on that PC: XAMPP PHP 8.2 was first on PATH, and `zip` was disabled in php.ini. The launcher (T-DEP-05) now handles both. |
| T-DEP-05 | Windows launcher `Start-JobMatchAI.bat` / `Setup-JobMatchAI.bat` (`tools/start-jobmatchai.ps1`) | Picks Laragon PHP 8.3; enables missing PHP extensions; creates `.env`, key and SQLite file; applies database updates (PostgreSQL only after typing `MIGRATE`); checks mail login and the Gemini key; offers Gmail/Gemini setup and staff accounts; starts on 8000 or the next free port; reuses a running copy | On a fresh copy: `.env`, key, database, migrations and storage link created; Gmail and Gemini setup wrote one line per setting, kept `.env.backup`, wrote no BOM, removed spaces from the app password; failed mail and Gemini checks were reported with the reason; port 8000 busy → started on 8001 and `/health` answered; running copy detected; setup menu worked | Pass on PowerShell 7.4 (Linux) | Runtime, 11 Dec, scratch copy | **Not run on Windows PowerShell 5.1** (no Windows machine). Hidden password prompts and the staff-account prompts need a real console; they were checked separately (`create-staff`, `reset-staff-password`). |
| T-DEP-06 | Launcher commands `jobmatch:doctor`, `jobmatch:mail-test --connect`, `jobmatch:gemini-test --quick`, `jobmatch:reset-staff-password`, `jobmatch:last-code` | Report what is missing without printing secrets; reset only staff passwords, with strength check | As expected | Pass | Automated: `ConsoleCommandsTest` (4 tests); mail login against a local SMTP server; Gemini key check against Google with a fake key (HTTP 400 reported) | — |
| T-UI-01 | Every navigation link, all roles | No 4xx/5xx, no console errors | 88 links, none | Pass | Runtime: `evidence/ui-crawl.txt` | — |
| T-UI-02 | Phone layout | No horizontal scrolling | 0 px overflow on 5 pages | Pass | Runtime: `evidence/ui-crawl.txt`, `evidence/screenshots/m_*.jpg` | The floating Jay-Jay button can cover list edges (original C# design) |
| T-UI-03 | Error pages in WCC design | 403/404/419/429/500/503 styled | As expected | Pass | Automated: `test_error_pages_use_the_jobmatch_design`; `evidence/screenshots/err-404.jpg` | Missing before; found during the route comparison |
| T-UI-04 | Same look as C# | Same CSS/JS/images; Blade matches Razor | Assets copied unchanged; pages compared visually with the C# screenshots during porting | Pass (visual comparison) | Screenshots `evidence/screenshots/` | Visual comparison, not pixel diff |

## F. Not tested, and why

| Item | Reason | How to test it |
|---|---|---|
| Live Gemini replies (Jay-Jay, screening checklist) | No API key in the development environment | Set `GEMINI_API_KEY` on the server; send one message in English and one in Filipino |
| Real e-mail delivery from this sandbox | Gmail SMTP is blocked by the sandbox network | On the team's Windows PC, `php artisan jobmatch:mail-test` through Gmail reported "Sent" (screenshot from the team); register a test address to confirm the code arrives |
| Presidio masking driver | No Presidio service available | Deploy Presidio; set `PII_DRIVER=presidio` |
| Real production data | Not available | Follow `DATA-MIGRATION.md` on a copy |
| OpenStreetMap embed, Remotive listings | Blocked by this sandbox's network policy | Open `/about` and `/jobs` on a normal host |
| Launcher on Windows PowerShell 5.1 | No Windows machine | Double-click `Start-JobMatchAI.bat` in Laragon's project folder |
| This branch on Render | Not deployed; the live site runs `main` | Merge after review; Render redeploys |
| Load/performance | Out of scope of this migration | — |

Earlier evaluation results in the thesis (survey, RQ answers) were measured on the earlier system and are not re-measured here.
