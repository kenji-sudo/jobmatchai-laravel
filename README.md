# WCC JobMatchAI (Laravel)

The JobMatchAI career platform of World Citi Colleges (Quezon City), migrated from the original C# ASP.NET Core system to **Laravel 13 / PHP 8.3**.

It keeps:
- the same design (WCC blue and teal theme, Jay-Jay mascot, the original CSS, JavaScript and images, Razor views converted to Blade);
- the same pages for students, alumni, employers, Placement Officers and administrators;
- the same PostgreSQL schema.

Accounts from the C# database sign in with their existing passwords.

| Document | Contents |
|---|---|
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Settings; Docker, Render, Windows/Laragon and Linux setup |
| [`docs/DATA-MIGRATION.md`](docs/DATA-MIGRATION.md) | Moving the C# PostgreSQL data: backup, rehearsal on a separate database, apply, rollback |
| [`docs/MIGRATION-REPORT.md`](docs/MIGRATION-REPORT.md) | C# ↔ Laravel comparison, thesis traceability, discrepancies |
| [`docs/TEST-REPORT.md`](docs/TEST-REPORT.md) | Test table: automated, runtime and static-review results with evidence |
| [`docs/ANALYSIS.md`](docs/ANALYSIS.md) | Thesis vs. code analysis and the panel revisions |

## What it does

- **Accounts:**
  - Registration with a six-digit e-mail code. A resend invalidates the old code; a code expires after 10 minutes and locks after 5 wrong tries.
  - Password reset by e-mail code, without revealing whether an address has an account.
  - Argon2id hashes in the C# format.
  - Rate limits, CSRF protection, and five roles: Student, Alumni, Employer, PlacementOfficer, Admin.
- **Students and alumni:**
  - Profiles with only the necessary required fields. The C# columns are kept.
  - Skills, certifications, employment history and portfolio.
  - Resume upload: a text-based PDF or DOCX is extracted, then reviewed and corrected, then saved. The certification step is skipped when none are found. Scanned/image-only resumes are **not** supported (no OCR).
- **Matching:**
  - A transparent weighted formula: required skills 50, program 25, certifications 15, experience 10.
  - It is normalised to the criteria a vacancy specifies, with a percentage breakdown (met, weight, contribution).
  - It is **not** a trained model (no Random Forest), and the per-criterion contributions are not SHAP values.
- **Privacy:**
  - Resume text shown to employers is masked: name, e-mail, phone, address, links.
  - Portfolio links are revealed only from Shortlisted onward.
  - Privacy consent is recorded, and staff actions are written to an audit trail.
- **Employers:**
  - A company profile is required before posting; editing it sends the company back for verification.
  - Vacancies need at least one required skill; editing a vacancy sends it back for approval.
  - Applicants, inbox, feed posts.
- **Career Center (Placement Officer / Admin):**
  - Employer verification and vacancy approval. Only a Placement Officer can grant them, after review.
  - Encoding companies and vacancies on an employer's behalf.
  - Accounts, reports with CSV export, activity log, skills catalog, registrar roster upload, feed moderation, removal of C# sample data.
- **Jay-Jay assistant:**
  - Uses Google Gemini on the server; the key never reaches the browser.
  - It answers in the language of the user's message.
  - Each user's chat history is kept and can be cleared.
  - Without `GEMINI_API_KEY` the assistant says it needs setup; replies are never faked.

## Quick start (local)

```bash
composer install
```

```bash
cp .env.example .env && php artisan key:generate
```

```bash
touch database/database.sqlite && php artisan migrate
```

```bash
php artisan jobmatch:create-staff you@example.edu First Last --role=Admin
```

```bash
php artisan serve
```

The password is prompted for. On Windows, use `tools\setup-windows.ps1` (see `docs/DEPLOYMENT.md`). No demo accounts are created. To open it afterwards, double-click `Start-JobMatchAI.bat`: it checks PHP, the database, e-mail, Gemini and the staff accounts, offers to fix what is missing, then starts the site and opens the browser (close its window to stop). `Setup-JobMatchAI.bat` changes those settings later.

## Tests

```bash
php artisan test
```

Against PostgreSQL, use a separate, disposable database:

```bash
DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_DATABASE=jobmatch_test DB_USERNAME=postgres php vendor/bin/phpunit
```

Results and what was tested by hand are in [`docs/TEST-REPORT.md`](docs/TEST-REPORT.md).

## Console commands

| Command | Purpose |
|---|---|
| `jobmatch:create-staff {email} {first} {last} --role=Admin\|PlacementOfficer` | Create a staff account (password prompted) |
| `jobmatch:ensure-admin` | Docker/Render: create the first Admin from `ADMIN_*` variables if that account is missing |
| `jobmatch:migration-check` | Read-only: row counts, password-hash formats, roles, active admins |
