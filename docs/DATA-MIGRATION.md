# Moving the C# JobMatchAI data to the Laravel application

The Laravel application uses **the same PostgreSQL schema as the C# system**: the same table names and column names, including the quoted PascalCase tables (`"RecruitmentApplications"`, `"JobApprovals"`, `"EmployerVerifications"`, `"WorkflowAudits"`, `"Conversations"`, `"InboxMessages"`). Laravel reads and writes the C# password hash format (Argon2id, `base64(0x01 | salt[16] | hash[32])`, t=2, m=19456 KiB, p=1).

So a migration copies nothing and renames nothing. The Laravel migrations only **add** the tables Laravel needs on top of the C# tables. Accounts keep their passwords.

| Added by Laravel | Purpose |
|---|---|
| `migrations` | Laravel's record of applied migrations |
| `sessions`, `cache`, `cache_locks` | Sign-in sessions, rate limits, locks |
| `jobs`, `job_batches`, `failed_jobs` | Queue tables (the app runs with `QUEUE_CONNECTION=sync`) |
| `registration_codes` | E-mail verification codes; a resend invalidates the old code |
| `privacy_acknowledgements` | Privacy consent records |
| `assistant_messages` | Jay-Jay chat history, per user; users can clear it |

The migrations never drop, rename or alter a C# table or column. The core-schema migration creates a table only when it is missing, and its `down()` is deliberately empty, so `migrate:rollback` cannot drop production data. A rollback restores the backup instead (below).

## What carries over and what does not

| Data | Carries over? | Notes |
|---|---|---|
| Accounts, roles, active/inactive state | Yes, unchanged | Same `users` rows; passwords keep working |
| Student/alumni profiles, skills, portfolio entries, academic records | Yes | Same tables |
| Resume **text** and extracted skills (`resume_text`, `"ResumeText"`) | Yes | Matching and masking work from the text |
| Employers, verification, vacancies, approvals, applications, inbox, feed, audit trail | Yes | Same tables |
| Original resume **files** and profile photos (C# `Data/private-resumes`, `Data/private-profile-photos`) | **No** | The C# app encrypts them with ASP.NET Core Data Protection keys, which PHP cannot read. Students and alumni upload the file again if they want the original downloadable; their saved text and skills stay. |
| Saved remote-job plans (C# `Data/application-plans/*.json`) | **No** | The C# files use PascalCase fields; Laravel stores snake_case. They are created again from the suggestions. |
| Jay-Jay chat history | No | The C# assistant did not store history in the database. |
| Sign-in sessions | No | Everyone signs in again once. |

Sample records from the C# defense mode (`@sample.wcc-jobmatch.test`, roster "SD" numbers) are migrated like any other rows. Remove them with **Staff → Sample data** (`JOBMATCH_SAMPLE_DATA_PAGE=true`, Admin only). Laravel never creates sample or demo accounts.

## Tool

`tools/migrate-from-csharp.sh` wraps each step. It takes connection settings only from the standard PostgreSQL variables (`PGHOST`, `PGPORT`, `PGUSER`, `PGPASSWORD` or `~/.pgpass`, `PGSSLMODE`), never from the command line. It needs `pg_dump`, `pg_restore` and `psql` with the same major version as the server, plus PHP with `pdo_pgsql` and `sodium`.

```
tools/migrate-from-csharp.sh backup   <database>                   # custom-format dump + SHA-256 in ./backups (git-ignored)
tools/migrate-from-csharp.sh rehearse <backup.dump> <new_database>  # restore into a NEW database, migrate, compare
tools/migrate-from-csharp.sh apply    <database>                   # asks for APPLY, takes a fresh backup, then migrates
tools/migrate-from-csharp.sh rollback <backup.dump> <database>     # asks for ROLLBACK, restores the backup exactly
```

`php artisan jobmatch:migration-check` is read-only. It prints:
- the row count of each table;
- how many accounts use each password-hash format (an unrecognised format fails the check);
- accounts per role;
- the number of active administrators.

## Procedure

1. **Freeze writes.** Announce a short maintenance window and stop the C# web app, so no record is written between the backup and the switch.
2. **Back up production.**
   ```bash
   export PGHOST=<host> PGPORT=5432 PGUSER=<user> PGSSLMODE=require   # password via ~/.pgpass or PGPASSWORD
   tools/migrate-from-csharp.sh backup jobmatch
   ```
   Copy the `.dump` and `.sha256` files to a second place. They contain personal data and password hashes: never commit them or put them on the web server.
3. **Rehearse on a separate database.** This step is required.
   ```bash
   tools/migrate-from-csharp.sh rehearse backups/jobmatch-<time>.dump jobmatch_rehearsal
   ```
   The tool refuses an existing database name. It restores the backup, runs the migrations, and fails if any C# table's schema or row count changed.
4. **Try the rehearsal copy in the app.** Point a non-public copy of the Laravel app at `jobmatch_rehearsal` (`DB_DATABASE=jobmatch_rehearsal`) and check:
   - one known account of each role can sign in with its existing password;
   - the vacancy list and staff pages show the expected records.
5. **Apply.**
   ```bash
   tools/migrate-from-csharp.sh apply jobmatch
   ```
   It takes another backup first, then runs the migrations and the check.
6. **Switch the web app** to the Laravel deployment (`docs/DEPLOYMENT.md`). With `DB_CONNECTION=pgsql`, the Docker image does not migrate on start unless `RUN_MIGRATIONS=true`.
7. **Keep the backup** until the Laravel app has run without problems for an agreed period.

### Rollback

1. Stop the Laravel app.
2. Run `tools/migrate-from-csharp.sh rollback backups/<file>.dump jobmatch`.

This drops and recreates the `public` schema and restores the dump, so the database is exactly as it was at the backup. Anything written after the backup is lost: that is why step 1 freezes writes. The C# app can then be started again.

## What was actually tested

Everything below ran in the development container on a scratch PostgreSQL 16.15 cluster, never on the live database. No real WCC data was used. Details and evidence are in [`TEST-REPORT.md`](TEST-REPORT.md) (section D).

- **Schema source:** the C# EF Core create script, 29 tables, was loaded into a new database. An account was added using a hash produced by the C# hasher for a known test password.
- **Migration:** `php artisan migrate` added exactly the 10 tables listed above. The schema dump of the 29 C# tables (29 tables, 134 constraint lines) and the data dump were identical before and after.
- **Sign-in:** the C#-hashed account signed in over HTTP, and a wrong password was refused. This was done both with `php artisan serve` and in the Docker image. The stored hash was not rewritten.
- **Backup and rollback:**
  - `pg_dump`/`pg_restore` into a new database gave the same table count and the same checksum over all user rows.
  - The tool's `backup`, `rehearse`, `apply` and `rollback` ran end to end, including:
    - a wrong confirmation word, which cancelled and changed nothing;
    - a reused rehearsal name, which was refused;
    - a tampered dump, which was refused by its checksum;
    - a rollback, which removed the Laravel tables and a row written after the backup.
- **Test suite:** the full suite (35 tests) passed on PostgreSQL as well as on SQLite.

**Not tested:** a copy of the real production database (none was available here) and PostgreSQL versions other than 16.
