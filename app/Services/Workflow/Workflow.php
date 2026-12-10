<?php

namespace App\Services\Workflow;

use App\Models\Alumnus;
use App\Models\Certification;
use App\Models\Conversation;
use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\EmploymentHistory;
use App\Models\InboxMessage;
use App\Models\JobApproval;
use App\Models\JobPosting;
use App\Models\PlacementRecord;
use App\Models\RecruitmentApplication;
use App\Models\Skill;
use App\Models\Student;
use App\Models\User;
use App\Models\WorkflowAudit;
use App\Services\Academic\AcademicRecords;
use App\Services\AI\PiiMasker;
use App\Services\Resume\ResumeSkillDiscovery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Recruitment applications, inbox and candidate profiles (port of the C# WorkflowController). */
class Workflow
{
    public const STATUSES = ['Submitted', 'Under review', 'Shortlisted', 'Interview', 'Offered', 'Hired', 'Rejected', 'Withdrawn'];

    public const TRANSITIONS = [
        'Submitted' => ['Under review', 'Shortlisted', 'Interview', 'Rejected', 'Withdrawn'],
        'Under review' => ['Shortlisted', 'Interview', 'Rejected', 'Withdrawn'],
        'Shortlisted' => ['Interview', 'Offered', 'Rejected', 'Withdrawn'],
        'Interview' => ['Offered', 'Rejected', 'Withdrawn'],
        'Offered' => ['Hired', 'Rejected', 'Withdrawn'],
        'Hired' => [], 'Rejected' => [], 'Withdrawn' => [],
    ];

    public function __construct(private PiiMasker $masker, private AcademicRecords $academic) {}

    /** Excludes seeded demo applications from @demo.example accounts, as C# does. */
    private function realApplications(): Builder
    {
        return RecruitmentApplication::query()->where(fn ($q) => $q->where('CoverNote', 'not like', 'DEMO%')
            ->orWhereNotExists(fn ($s) => $s->from('users')->whereColumn('users.id', 'RecruitmentApplications.CandidateUserId')->where('users.email', 'like', '%@demo.example')));
    }

    public function applications(User $me): Collection
    {
        $staff = $me->isStaff();
        $q = $this->realApplications();
        if (! $staff) {
            $me->hasRole('Employer')
                ? $q->whereIn('JobId', JobPosting::query()->whereIn('employer_id', Employer::query()->where('user_id', $me->id)->select('id'))->select('id'))
                : $q->where('CandidateUserId', $me->id);
        }
        $rows = $q->orderByDesc('UpdatedAt')->limit(500)->get();
        $titles = JobPosting::query()->whereIn('id', $rows->pluck('JobId'))->pluck('title', 'id');
        $threads = Conversation::query()->whereIn('ApplicationId', $rows->pluck('Id'))->pluck('Id', 'ApplicationId');
        $verification = $me->hasRole('Employer') ? $this->academic->statuses($rows->pluck('CandidateUserId')->all()) : [];

        return $rows->map(fn ($a) => (object) [
            'id' => $a->Id, 'job_id' => $a->JobId, 'job_title' => $titles[$a->JobId] ?? 'Opportunity',
            'candidate_name' => $staff ? 'Private candidate' : $a->CandidateName,
            'cover_note' => $staff ? '' : $a->CoverNote,
            'resume_text' => $staff ? null : ($a->ResumeText === null ? null : $this->masker->mask($a->ResumeText)),
            'status' => $a->Status, 'created_at' => $a->CreatedAt, 'updated_at' => $a->UpdatedAt,
            'conversation_id' => $staff ? null : ($threads[$a->Id] ?? null),
            'candidate_user_id' => $staff ? null : $a->CandidateUserId,
            'academic_status' => $verification[$a->CandidateUserId] ?? null,
        ]);
    }

    public function apply(User $me, string $jobId, string $coverNote, bool $shareResume): RecruitmentApplication
    {
        $job = JobPosting::query()->with('employer')->find($jobId);
        if (! $job || ! $job->is_active || $job->deadline <= now()
            || ! JobApproval::query()->where('JobId', $jobId)->where('Approved', true)->exists()
            || ! EmployerVerification::query()->where('EmployerId', $job->employer_id)->where('Verified', true)->exists()) {
            throw new WorkflowException('This job is not accepting applications.', 409);
        }
        $student = $me->hasRole('Student');
        $profile = $student ? Student::query()->where('user_id', $me->id)->first() : Alumnus::query()->where('user_id', $me->id)->first();
        if (! $profile) {
            throw new WorkflowException('Complete your candidate profile before applying.');
        }
        if (RecruitmentApplication::query()->where('JobId', $jobId)->where('CandidateUserId', $me->id)->exists()) {
            throw new WorkflowException('An application already exists for this opportunity.', 409);
        }
        $resume = null;
        if ($shareResume) {
            $resume = $this->masker->mask($student ? $profile->resume_text : $profile->ResumeText, $me->full_name);
            if (trim($resume) === '') {
                throw new WorkflowException('Upload your resume before choosing to share its text.');
            }
        }

        return DB::transaction(function () use ($me, $job, $coverNote, $resume) {
            $now = now();
            $app = RecruitmentApplication::create(['CandidateUserId' => $me->id, 'JobId' => $job->id, 'CandidateName' => $me->full_name,
                'CoverNote' => trim($coverNote), 'ResumeText' => $resume, 'Status' => 'Submitted', 'CreatedAt' => $now, 'UpdatedAt' => $now]);
            $thread = Conversation::create(['OwnerUserId' => $me->id, 'EmployerUserId' => $job->employer->user_id, 'ApplicationId' => $app->Id,
                'Subject' => $job->title, 'Kind' => 'Recruitment', 'Status' => 'Open', 'UpdatedAt' => $now]);
            $this->message($thread, $me, "Application submitted.\n\n".$app->CoverNote);
            WorkflowAudit::record($me->id, 'Application submitted', $app->Id);
            JobPosting::query()->whereKey($job->id)->increment('applications');

            return $app;
        });
    }

    public function changeStatus(User $me, string $id, string $status, ?string $note): void
    {
        DB::transaction(function () use ($me, $id, $status, $note) {
            $app = RecruitmentApplication::query()->lockForUpdate()->find($id) ?? throw new WorkflowException('Application not found.', 404);
            $owner = JobPosting::query()->whereKey($app->JobId)->with('employer')->first()?->employer?->user_id;
            $candidate = $app->CandidateUserId === $me->id;
            if (! ($me->hasRole('Employer') && $owner === $me->id) && ! $candidate) {
                throw new WorkflowException('You cannot change this application.', 403);
            }
            if (! in_array($status, self::STATUSES, true) || $status === 'Submitted' || ($candidate && $status !== 'Withdrawn') || (! $candidate && $status === 'Withdrawn')) {
                throw new WorkflowException('Choose a valid status.');
            }
            if (! in_array($status, self::TRANSITIONS[$app->Status] ?? [], true)) {
                throw new WorkflowException('This status transition is not available. Refresh the application.', 409);
            }
            $app->Status = $status;
            $app->UpdatedAt = now();
            $app->save();
            if ($status === 'Hired' && ($studentId = Student::query()->where('user_id', $app->CandidateUserId)->value('id'))) {
                $placement = PlacementRecord::query()->firstOrNew(['student_id' => $studentId, 'job_posting_id' => $app->JobId]);
                if (! $placement->exists) {
                    $placement->notes = 'Recorded from the recruitment application workflow.';
                }
                $placement->placement_status = 'Hired';
                $placement->placement_date = now();
                $placement->save();
            }
            $thread = Conversation::query()->where('ApplicationId', $id)->firstOrFail();
            $thread->UpdatedAt = $app->UpdatedAt;
            $thread->save();
            $this->message($thread, $me, 'Application status: '.$status.(trim((string) $note) === '' ? '' : "\n\n".trim($note)));
            WorkflowAudit::record($me->id, 'Application status: '.$status, $id);
        });
    }

    public function inbox(User $me): Collection
    {
        $q = Conversation::query();
        $me->isStaff() ? $q->where('Kind', 'Support') : $q->where(fn ($w) => $w->where('OwnerUserId', $me->id)->orWhere('EmployerUserId', $me->id));

        return $q->orderByDesc('UpdatedAt')->limit(500)->get();
    }

    public function canRead(User $me, Conversation $c): bool
    {
        return ($me->isStaff() && $c->Kind === 'Support') || $c->OwnerUserId === $me->id
            || ($c->EmployerUserId === $me->id && $c->Kind === 'Recruitment' && $me->is_active);
    }

    public function thread(User $me, string $id): Conversation
    {
        $c = Conversation::query()->with('messages')->find($id) ?? throw new WorkflowException('Conversation not found.', 404);
        if (! $this->canRead($me, $c)) {
            throw new WorkflowException('You cannot open this conversation.', 403);
        }

        return $c;
    }

    public function support(User $me, string $subject, string $message, ?string $aiExcerpt, bool $shareAi): Conversation
    {
        if (trim((string) $aiExcerpt) !== '' && ! $shareAi) {
            throw new WorkflowException('Sharing selected AI context requires explicit consent.');
        }

        return DB::transaction(function () use ($me, $subject, $message, $aiExcerpt, $shareAi) {
            $t = Conversation::create(['OwnerUserId' => $me->id, 'Subject' => trim($subject), 'Kind' => 'Support', 'Status' => 'Open', 'UpdatedAt' => now()]);
            $this->message($t, $me, trim($message).($shareAi && trim((string) $aiExcerpt) !== '' ? "\n\nUser-selected AI context:\n".trim($aiExcerpt) : ''));
            WorkflowAudit::record($me->id, 'Placement support requested', $t->Id);

            return $t;
        });
    }

    public function reply(User $me, string $id, string $message): void
    {
        $t = Conversation::query()->find($id) ?? throw new WorkflowException('Conversation not found.', 404);
        if (! $this->canRead($me, $t)) {
            throw new WorkflowException('You cannot reply to this conversation.', 403);
        }
        if ($t->Status === 'Resolved') {
            throw new WorkflowException('Reopen this support request before replying.', 409);
        }
        DB::transaction(function () use ($me, $t, $message) {
            $this->message($t, $me, trim($message));
            $t->UpdatedAt = now();
            $t->save();
            WorkflowAudit::record($me->id, 'Message sent', $t->Id);
        });
    }

    public function resolve(User $me, string $id, bool $resolved): void
    {
        $t = Conversation::query()->find($id) ?? throw new WorkflowException('Conversation not found.', 404);
        if ($t->Kind !== 'Support') {
            throw new WorkflowException('Only support requests can be resolved.');
        }
        $t->Status = $resolved ? 'Resolved' : 'Open';
        $t->UpdatedAt = now();
        $t->save();
        WorkflowAudit::record($me->id, 'Support '.$t->Status, $t->Id);
    }

    private function message(Conversation $t, User $me, string $body): void
    {
        InboxMessage::create(['ConversationId' => $t->Id, 'SenderUserId' => $me->id, 'SenderName' => $me->full_name, 'Body' => $body, 'CreatedAt' => now()]);
    }

    public function employerStatus(User $me): ?array
    {
        $employer = Employer::query()->where('user_id', $me->id)->first();
        if (! $employer) {
            return null;
        }

        return [
            'verified' => EmployerVerification::query()->where('EmployerId', $employer->id)->where('Verified', true)->exists(),
            'approved_job_ids' => JobApproval::query()->where('Approved', true)->whereIn('JobId', JobPosting::query()->where('employer_id', $employer->id)->select('id'))->pluck('JobId')->all(),
        ];
    }

    /**
     * A candidate's profile. The candidate always sees it; an employer only when the candidate applied to one of
     * its vacancies (GWA is withheld from employers). Staff do not read candidate profiles here.
     */
    public function candidateProfile(User $me, string $userId): ?array
    {
        $self = $userId === $me->id;
        $applications = [];
        if (! $self) {
            if (! $me->hasRole('Employer')) {
                throw new WorkflowException('You cannot view this profile.', 403);
            }
            $ownJobs = JobPosting::query()->whereIn('employer_id', Employer::query()->where('user_id', $me->id)->select('id'))->pluck('title', 'id');
            $applications = RecruitmentApplication::query()->where('CandidateUserId', $userId)->whereIn('JobId', $ownJobs->keys())
                ->orderByDesc('CreatedAt')->get()
                ->map(fn ($a) => (object) ['id' => $a->Id, 'job_title' => $ownJobs[$a->JobId], 'status' => $a->Status, 'created_at' => $a->CreatedAt])->all();
            if (! $applications) {
                return null;
            }
        }
        $user = User::query()->whereKey($userId)->where('is_active', true)->first();
        if (! $user) {
            return null;
        }
        $base = ['user_id' => $user->id, 'full_name' => $user->full_name, 'program' => '', 'headline' => null, 'summary' => null, 'year_level' => null,
            'graduation_year' => null, 'gwa' => null, 'skills' => [], 'certifications' => [], 'experience' => [], 'has_resume' => false, 'applications' => $applications, 'academic_status' => null];
        if ($user->role === 'Student') {
            $student = Student::query()->with('skills.skill')->where('user_id', $userId)->first();
            if (! $student) {
                return $self ? null : $base + ['role' => 'Student'];
            }

            return array_merge($base, ['role' => 'Student', 'program' => $student->program,
                'headline' => ($student->year_level === 'Graduating' ? 'Graduating student' : 'Student').' · World Citi Colleges',
                'year_level' => $student->year_level, 'graduation_year' => $student->graduation_date?->year, 'gwa' => $self ? $student->gwa : null,
                'skills' => $student->skills->sortBy([fn ($a, $b) => $b->proficiency_level <=> $a->proficiency_level, fn ($a, $b) => strcasecmp($a->skill->name ?? '', $b->skill->name ?? '')])
                    ->map(fn ($s) => (object) ['name' => $s->skill->name ?? '', 'years' => $s->years_of_experience, 'proficiency' => $s->proficiency_level])->values()->all(),
                'certifications' => Certification::query()->where('student_id', $student->id)->orderByDesc('date_issued')->get()
                    ->map(fn ($c) => (object) ['name' => $c->name, 'issuer' => $c->issuing_authority, 'issued' => $c->date_issued, 'expires' => $c->expiry_date])->all(),
                'has_resume' => trim((string) $student->resume_text) !== '', 'academic_status' => $this->academic->status($userId)]);
        }
        if ($user->role === 'Alumni') {
            $alumni = Alumnus::query()->where('user_id', $userId)->first();
            if (! $alumni) {
                return $self ? null : $base + ['role' => 'Alumni'];
            }
            $experience = EmploymentHistory::query()->where('alumni_id', $alumni->id)->orderByDesc('is_current')->orderByDesc('start_date')->get()
                ->map(fn ($e) => (object) ['company' => $e->company_name, 'position' => $e->position, 'start' => $e->start_date, 'end' => $e->end_date, 'current' => $e->is_current, 'responsibilities' => $e->responsibilities])->all();
            $text = ($alumni->SkillsSummary ?? '')."\n".($alumni->ResumeText ?? '');
            $catalog = Skill::query()->pluck('name')->all();
            $names = $self ? array_merge(ResumeSkillDiscovery::discover($alumni->ResumeText ?? '', $catalog), $catalog) : $catalog;
            $skills = collect($names)->unique(fn ($n) => mb_strtolower($n))->filter(fn ($n) => ResumeSkillDiscovery::mentions($text, $n))
                ->sort()->map(fn ($n) => (object) ['name' => $n, 'years' => null, 'proficiency' => null])->values()->all();
            $year = Carbon::parse($alumni->graduation_year)->year;
            $headline = trim((string) $alumni->current_position) !== ''
                ? $alumni->current_position.(trim((string) $alumni->current_employer) === '' ? '' : ' at '.$alumni->current_employer)
                : "WCC alumnus · Class of {$year}";

            return array_merge($base, ['role' => 'Alumni', 'program' => $alumni->program, 'headline' => $headline, 'summary' => $alumni->SkillsSummary,
                'graduation_year' => $year, 'skills' => $skills, 'experience' => $experience, 'has_resume' => trim((string) $alumni->ResumeText) !== '',
                'academic_status' => $this->academic->status($userId)]);
        }

        return null;
    }
}
