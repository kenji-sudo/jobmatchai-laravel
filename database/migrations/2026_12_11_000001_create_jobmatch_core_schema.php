<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The JobMatchAI schema, table for table and column for column the same as the C# system's
 * EF Core model (AppDbContext, PostgreSQL). Keeping the names identical lets an existing C# database
 * be used by the Laravel application without renaming or copying data.
 *
 * Every table is created only when it does not exist yet, so running this migration against a
 * restored copy of the C# database adds nothing and changes nothing. Columns are never dropped here.
 */
return new class extends Migration
{
    private function create(string $table, Closure $definition): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $definition);
        }
    }

    public function up(): void
    {
        $this->create('users', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('first_name', 100);
            $t->string('middle_name', 100)->nullable();
            $t->text('last_name');
            $t->string('email', 255)->unique('IX_users_email');
            $t->string('password_hash', 255);
            $t->string('role', 20);
            $t->timestamp('created_at');
            $t->timestamp('updated_at')->nullable();
            $t->boolean('is_active');
        });

        $this->create('academic_records', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('student_id_number', 30)->unique('IX_academic_records_student_id_number');
            $t->string('first_name', 100);
            $t->string('last_name', 100);
            $t->string('program', 100);
            $t->string('year_level', 20)->nullable();
            $t->date('graduation_date')->nullable();
            $t->decimal('gwa', 3, 2)->nullable();
            $t->boolean('graduated');
            $t->timestamp('uploaded_at');
        });

        $this->create('candidate_resumes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('file_name', 255);
            $t->text('raw_text');
            $t->timestamp('uploaded_at');
        });

        $this->create('WorkflowAudits', function (Blueprint $t) {
            $t->uuid('Id')->primary();
            $t->uuid('ActorUserId');
            $t->text('Action');
            $t->text('Target');
            $t->timestamp('CreatedAt');
        });

        $this->create('candidate_skills', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('candidate_id')->index('IX_candidate_skills_candidate_id');
            $t->string('skill_name', 100);
            $t->foreign('candidate_id')->references('id')->on('candidate_resumes')->cascadeOnDelete();
        });

        $this->create('alumni', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('user_id')->unique('IX_alumni_user_id');
            $t->string('program', 100);
            $t->date('graduation_year');
            $t->string('current_employer', 100)->nullable();
            $t->string('current_position', 50)->nullable();
            $t->text('SkillsSummary')->nullable();
            $t->text('ResumeFilePath')->nullable();
            $t->text('ResumeText')->nullable();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('employers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('user_id')->unique('IX_employers_user_id');
            $t->string('company_name', 80);
            $t->string('industry', 80);
            $t->string('website', 500)->nullable();
            $t->text('company_description')->nullable();
            $t->string('logo_url', 500)->nullable();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('portfolio_items', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('user_id')->index('IX_portfolio_items_user_id');
            $t->string('title', 120);
            $t->string('item_type', 30);
            $t->string('description', 1000)->nullable();
            $t->string('link_url', 500)->nullable();
            $t->integer('year')->nullable();
            $t->timestamp('created_at');
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('refresh_tokens', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('user_id')->index('IX_refresh_tokens_user_id');
            $t->string('token', 500)->unique('IX_refresh_tokens_token');
            $t->timestamp('expires_at');
            $t->timestamp('created_at');
            $t->timestamp('revoked_at')->nullable();
            $t->string('replaced_by_token', 500)->nullable();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('students', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('user_id')->unique('IX_students_user_id');
            $t->string('student_id_number', 30)->unique('IX_students_student_id_number');
            $t->string('program', 100);
            $t->string('year_level', 20);
            $t->decimal('gwa', 3, 2);
            $t->date('graduation_date')->nullable();
            $t->string('resume_file_path', 100)->nullable();
            $t->text('resume_text')->nullable();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('employment_histories', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('alumni_id')->index('IX_employment_histories_alumni_id');
            $t->string('company_name', 100);
            $t->string('position', 100);
            $t->date('start_date');
            $t->date('end_date')->nullable();
            $t->boolean('is_current');
            $t->text('responsibilities')->nullable();
            $t->foreign('alumni_id')->references('id')->on('alumni')->cascadeOnDelete();
        });

        $this->create('skills', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name', 100)->unique('IX_skills_name');
            $t->string('category', 20);
            $t->text('ontology_id')->nullable();
            $t->text('description')->nullable();
            $t->string('icon_url', 500)->nullable();
            $t->uuid('AlumniId')->nullable()->index('IX_skills_AlumniId');
            $t->foreign('AlumniId')->references('id')->on('alumni');
        });

        $this->create('company_follows', function (Blueprint $t) {
            $t->uuid('EmployerId');
            $t->uuid('UserId')->index('IX_company_follows_UserId');
            $t->timestamp('CreatedAt');
            $t->primary(['EmployerId', 'UserId']);
            $t->foreign('EmployerId')->references('id')->on('employers')->cascadeOnDelete();
            $t->foreign('UserId')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('EmployerVerifications', function (Blueprint $t) {
            $t->uuid('EmployerId')->primary();
            $t->boolean('Verified');
            $t->uuid('ReviewedBy');
            $t->timestamp('ReviewedAt');
            $t->foreign('EmployerId')->references('id')->on('employers')->cascadeOnDelete();
        });

        $this->create('job_postings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('employer_id')->index('IX_job_postings_employer_id');
            $t->string('title', 50);
            $t->text('description');
            $t->text('requirements');
            $t->string('preferred_skills', 150)->nullable();
            $t->integer('min_experience_years');
            $t->decimal('min_salary', 9, 2)->nullable();
            $t->decimal('max_salary', 9, 2)->nullable();
            // The columns below are kept for existing records. The panel removed them from the vacancy form.
            $t->text('salary_period')->nullable();
            $t->text('benefits')->nullable();
            $t->text('health_insurance')->nullable();
            $t->text('life_insurance')->nullable();
            $t->text('curriculum_eligibility')->nullable();
            $t->text('curriculum_notes')->nullable();
            $t->string('location', 100);
            $t->string('employment_type', 20);
            $t->timestamp('posted_date');
            $t->timestamp('deadline')->nullable();
            $t->boolean('is_active');
            $t->integer('views');
            $t->integer('applications');
            $t->foreign('employer_id')->references('id')->on('employers')->cascadeOnDelete();
        });

        $this->create('certifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('student_id')->index('IX_certifications_student_id');
            $t->string('name', 100);
            $t->string('issuing_authority', 100);
            $t->timestamp('date_issued');
            $t->timestamp('expiry_date')->nullable();
            $t->string('verification_url', 500)->nullable();
            $t->string('credential_id', 50)->nullable();
            $t->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });

        $this->create('internships', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('student_id')->index('IX_internships_student_id');
            $t->string('company_name', 100);
            $t->string('position', 50);
            $t->date('start_date');
            $t->date('end_date');
            $t->string('skills_gained', 200)->nullable();
            $t->string('supervisor', 150)->nullable();
            $t->string('supervisor_email', 150)->nullable();
            $t->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });

        $this->create('student_skills', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('student_id');
            $t->uuid('skill_id')->index('IX_student_skills_skill_id');
            $t->integer('proficiency_level');
            $t->integer('years_of_experience')->nullable();
            $t->unique(['student_id', 'skill_id'], 'IX_student_skills_student_id_skill_id');
            $t->foreign('skill_id')->references('id')->on('skills')->cascadeOnDelete();
            $t->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });

        $this->create('feed_posts', function (Blueprint $t) {
            $t->uuid('Id')->primary();
            $t->uuid('AuthorUserId')->index('IX_feed_posts_AuthorUserId');
            $t->uuid('EmployerId')->nullable()->index('IX_feed_posts_EmployerId');
            $t->string('Body', 3000);
            $t->uuid('JobId')->nullable()->index('IX_feed_posts_JobId');
            $t->timestamp('CreatedAt')->index('IX_feed_posts_CreatedAt');
            $t->boolean('Hidden');
            $t->text('HiddenReason')->nullable();
            $t->foreign('EmployerId')->references('id')->on('employers')->cascadeOnDelete();
            $t->foreign('JobId')->references('id')->on('job_postings')->nullOnDelete();
            $t->foreign('AuthorUserId')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('job_skills', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('job_posting_id');
            $t->uuid('skill_id')->index('IX_job_skills_skill_id');
            $t->boolean('is_required');
            $t->integer('min_proficiency_level')->nullable();
            $t->integer('priority')->nullable();
            $t->unique(['job_posting_id', 'skill_id'], 'IX_job_skills_job_posting_id_skill_id');
            $t->foreign('job_posting_id')->references('id')->on('job_postings')->cascadeOnDelete();
            $t->foreign('skill_id')->references('id')->on('skills')->cascadeOnDelete();
        });

        $this->create('JobApprovals', function (Blueprint $t) {
            $t->uuid('JobId')->primary();
            $t->boolean('Approved');
            $t->text('Note');
            $t->uuid('ReviewedBy');
            $t->timestamp('ReviewedAt');
            $t->foreign('JobId')->references('id')->on('job_postings')->cascadeOnDelete();
        });

        $this->create('match_results', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('student_id');
            $t->uuid('job_posting_id')->index('IX_match_results_job_posting_id');
            $t->decimal('match_score', 5, 2);
            $t->decimal('employability_score', 5, 2)->nullable();
            $t->text('match_explanation')->nullable();
            $t->text('feature_contributions')->nullable();
            $t->timestamp('generated_at');
            $t->boolean('was_viewed')->nullable();
            $t->boolean('was_applied')->nullable();
            $t->boolean('was_hired')->nullable();
            $t->timestamp('hire_date')->nullable();
            $t->unique(['student_id', 'job_posting_id'], 'IX_match_results_student_id_job_posting_id');
            $t->foreign('job_posting_id')->references('id')->on('job_postings')->cascadeOnDelete();
            $t->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });

        $this->create('placement_records', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('student_id');
            $t->uuid('job_posting_id')->index('IX_placement_records_job_posting_id');
            $t->timestamp('placement_date');
            $t->string('placement_status', 30);
            $t->text('notes')->nullable();
            $t->unique(['student_id', 'job_posting_id'], 'IX_placement_records_student_id_job_posting_id');
            $t->foreign('job_posting_id')->references('id')->on('job_postings')->cascadeOnDelete();
            $t->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
        });

        $this->create('RecruitmentApplications', function (Blueprint $t) {
            $t->uuid('Id')->primary();
            $t->uuid('CandidateUserId');
            $t->uuid('JobId')->index('IX_RecruitmentApplications_JobId');
            $t->text('CandidateName');
            $t->text('CoverNote');
            $t->text('ResumeText')->nullable();
            $t->text('Status');
            $t->timestamp('CreatedAt');
            $t->timestamp('UpdatedAt');
            $t->unique(['CandidateUserId', 'JobId'], 'IX_RecruitmentApplications_CandidateUserId_JobId');
            $t->foreign('JobId')->references('id')->on('job_postings')->restrictOnDelete();
            $t->foreign('CandidateUserId')->references('id')->on('users')->restrictOnDelete();
        });

        $this->create('feed_comments', function (Blueprint $t) {
            $t->uuid('Id')->primary();
            $t->uuid('PostId');
            $t->uuid('AuthorUserId')->index('IX_feed_comments_AuthorUserId');
            $t->text('AuthorName');
            $t->string('Body', 1000);
            $t->timestamp('CreatedAt');
            $t->boolean('Hidden');
            $t->index(['PostId', 'CreatedAt'], 'IX_feed_comments_PostId_CreatedAt');
            $t->foreign('PostId')->references('Id')->on('feed_posts')->cascadeOnDelete();
            $t->foreign('AuthorUserId')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('feed_reactions', function (Blueprint $t) {
            $t->uuid('PostId');
            $t->uuid('UserId')->index('IX_feed_reactions_UserId');
            $t->timestamp('CreatedAt');
            $t->primary(['PostId', 'UserId']);
            $t->foreign('PostId')->references('Id')->on('feed_posts')->cascadeOnDelete();
            $t->foreign('UserId')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('feed_reports', function (Blueprint $t) {
            $t->uuid('Id')->primary();
            $t->uuid('PostId');
            $t->uuid('CommentId')->nullable();
            $t->uuid('ReporterUserId')->index('IX_feed_reports_ReporterUserId');
            $t->string('Reason', 500);
            $t->timestamp('CreatedAt');
            $t->boolean('Resolved');
            $t->unique(['PostId', 'CommentId', 'ReporterUserId'], 'IX_feed_reports_PostId_CommentId_ReporterUserId');
            $t->foreign('PostId')->references('Id')->on('feed_posts')->cascadeOnDelete();
            $t->foreign('ReporterUserId')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->create('Conversations', function (Blueprint $t) {
            $t->uuid('Id')->primary();
            $t->uuid('OwnerUserId')->index('IX_Conversations_OwnerUserId');
            $t->uuid('EmployerUserId')->nullable();
            $t->uuid('ApplicationId')->nullable()->unique('IX_Conversations_ApplicationId');
            $t->text('Subject');
            $t->text('Kind');
            $t->text('Status');
            $t->timestamp('UpdatedAt');
            $t->foreign('ApplicationId')->references('Id')->on('RecruitmentApplications')->restrictOnDelete();
            $t->foreign('OwnerUserId')->references('id')->on('users')->restrictOnDelete();
        });

        $this->create('InboxMessages', function (Blueprint $t) {
            $t->uuid('Id')->primary();
            $t->uuid('ConversationId')->index('IX_InboxMessages_ConversationId');
            $t->uuid('SenderUserId')->index('IX_InboxMessages_SenderUserId');
            $t->text('SenderName');
            $t->text('Body');
            $t->timestamp('CreatedAt');
            $t->foreign('ConversationId')->references('Id')->on('Conversations')->cascadeOnDelete();
            $t->foreign('SenderUserId')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Deliberately empty: rolling back must never drop tables that may hold migrated C# production data.
     * Restore from the pre-migration backup instead (see docs/DATA-MIGRATION.md).
     */
    public function down(): void
    {
    }
};
