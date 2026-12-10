<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use App\Models\Conversation;
use App\Models\Employer;
use App\Models\FeedPost;
use App\Models\InboxMessage;
use App\Models\JobPosting;
use App\Models\RecruitmentApplication;
use App\Models\User;
use App\Models\WorkflowAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sample data page. The Laravel port does NOT create fictional records (project rule: no demo accounts and no
 * fictional vacancies presented as real). It only reports and removes sample records that a database migrated from
 * the C# system may still contain: accounts on the reserved @sample.wcc-jobmatch.test domain and everything attached.
 */
class SampleDataController extends Controller
{
    public const DOMAIN = 'sample.wcc-jobmatch.test';

    private function userIds(): array
    {
        return User::query()->where('email', 'like', '%@'.self::DOMAIN)->pluck('id')->map(fn ($id) => (string) $id)->all();
    }

    public function index()
    {
        $users = $this->userIds();
        $employers = Employer::query()->whereIn('user_id', $users)->pluck('id');

        return view('staff.sample-data', ['status' => (object) [
            'present' => (bool) $users, 'accounts' => count($users), 'companies' => $employers->count(),
            'vacancies' => JobPosting::query()->whereIn('employer_id', $employers)->count(),
            'posts' => FeedPost::query()->whereIn('AuthorUserId', $users)->count(),
            'applications' => RecruitmentApplication::query()->whereIn('CandidateUserId', $users)->count(),
        ]]);
    }

    /** Removes every sample account and everything attached to it; real accounts are never touched (port of C# RemoveAsync). */
    public function remove(Request $request)
    {
        if (! $request->boolean('confirm')) {
            return redirect('/staff/sample-data')->with('Error', 'Tick the confirmation box to remove the sample data.');
        }
        $userIds = $this->userIds();
        if (! $userIds) {
            return redirect('/staff/sample-data')->with('Success', 'There is no sample data to remove.');
        }
        $me = $this->me();
        $removed = DB::transaction(function () use ($userIds, $me) {
            $employerIds = Employer::query()->whereIn('user_id', $userIds)->pluck('id')->all();
            $jobIds = JobPosting::query()->whereIn('employer_id', $employerIds)->pluck('id')->all();
            $applicationIds = RecruitmentApplication::query()->where(fn ($q) => $q->whereIn('CandidateUserId', $userIds)->orWhereIn('JobId', $jobIds))->pluck('Id')->all();
            $conversationIds = Conversation::query()->where(fn ($q) => $q->whereIn('OwnerUserId', $userIds)->orWhereIn('EmployerUserId', $userIds)->orWhereIn('ApplicationId', $applicationIds))->pluck('Id')->all();
            // Applications, conversations and messages use restrict foreign keys, so they go first.
            InboxMessage::query()->where(fn ($q) => $q->whereIn('ConversationId', $conversationIds)->orWhereIn('SenderUserId', $userIds))->delete();
            Conversation::query()->whereIn('Id', $conversationIds)->delete();
            RecruitmentApplication::query()->whereIn('Id', $applicationIds)->delete();
            FeedPost::query()->where(fn ($q) => $q->whereIn('AuthorUserId', $userIds)->orWhereIn('EmployerId', $employerIds))->delete();
            // Only roster rows in the reserved "SD" range that also carry a sample person's name.
            $names = User::query()->whereIn('id', $userIds)->get()->map(fn ($u) => $u->first_name."\0".$u->last_name)->all();
            AcademicRecord::query()->get()->filter(fn ($r) => substr((string) $r->student_id_number, 3, 2) === 'SD' && in_array($r->first_name."\0".$r->last_name, $names, true))
                ->each->delete();
            JobPosting::query()->whereIn('id', $jobIds)->delete();
            $removed = User::query()->whereIn('id', $userIds)->delete();
            WorkflowAudit::record($me->id, 'Sample data removed', "{$removed} sample accounts");

            return $removed;
        });

        return redirect('/staff/sample-data')->with('Success', "Sample data removed ({$removed} accounts). Real accounts and records were not changed.");
    }
}
