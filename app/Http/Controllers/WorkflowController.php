<?php

namespace App\Http\Controllers;

use App\Services\Career\ApplicationPlans;
use App\Services\Career\ExternalJobs;
use App\Services\Workflow\Workflow;
use App\Services\Workflow\WorkflowException;
use Illuminate\Http\Request;
use RuntimeException;

/** Applications, inbox and Placement Office support (C# web WorkflowController). */
class WorkflowController extends Controller
{
    public function __construct(private Workflow $workflow) {}

    public function applications(ExternalJobs $feeds, ApplicationPlans $plans)
    {
        $me = $this->me();
        $rows = $this->workflow->applications($me)->reject(fn ($a) => str_starts_with($a->cover_note, 'DEMO'))->values();
        $external = null;
        if ($me->isCandidate()) {
            $catalog = $feeds->get();
            $external = ['error' => $catalog['error'] ?? null, 'plans' => $plans->get($me->id, $catalog['jobs'] ?? [])];
        }

        return view('workflow.applications', ['rows' => $rows, 'external' => $external]);
    }

    public function apply(Request $request, string $id)
    {
        $note = trim((string) $request->input('coverNote'));
        if (mb_strlen($note) < 10 || mb_strlen($note) > 4000) {
            return redirect('/jobs/'.$id)->with('Error', 'Write an application note between 10 and 4,000 characters.');
        }
        try {
            $this->workflow->apply($this->me(), $id, $note, $request->boolean('shareResumeText'));
        } catch (WorkflowException $e) {
            return redirect('/jobs/'.$id)->with('Error', $e->getMessage())->with('ApplicationDraft', $note);
        }

        return redirect('/portal/applications')->with('Success', 'Application submitted. You can follow it in Applications and Inbox.');
    }

    public function status(Request $request, string $id)
    {
        try {
            $note = $request->input('note');
            if ($note !== null && mb_strlen($note) > 2000) {
                throw new WorkflowException('Keep the message within 2,000 characters.');
            }
            $this->workflow->changeStatus($this->me(), $id, (string) $request->input('status'), $note);
            session()->flash('Success', 'Application status updated. The conversation includes the update.');
        } catch (WorkflowException $e) {
            session()->flash('Error', $e->getMessage());
        }

        return redirect('/portal/applications');
    }

    public function externalApplied(Request $request, ApplicationPlans $plans, string $id)
    {
        abort_unless($request->boolean('confirmed'), 400, 'Confirm only after submitting on the external website.');
        try {
            $plans->markApplied($this->me()->id, (int) $id);
        } catch (RuntimeException) {
            abort(404);
        }

        return redirect('/portal/applications')->with('Success', 'Your personal tracker was updated. The employer has not confirmed this status.');
    }

    public function inbox(Request $request)
    {
        $kind = $request->query('kind');
        $status = $request->query('status');
        $rows = $this->workflow->inbox($this->me());
        if (in_array($kind, ['Support', 'Recruitment'], true)) {
            $rows = $rows->where('Kind', $kind);
        }
        if (in_array($status, ['Open', 'Resolved'], true)) {
            $rows = $rows->where('Status', $status);
        }

        return view('workflow.inbox', ['rows' => $rows->values(), 'kind' => $kind, 'status' => $status]);
    }

    public function thread(string $id)
    {
        try {
            $thread = $this->workflow->thread($this->me(), $id);
        } catch (WorkflowException $e) {
            if ($e->status === 404) {
                abort(404);
            }

            return redirect('/portal/inbox')->with('Error', $e->getMessage());
        }

        return view('workflow.thread', ['t' => $thread]);
    }

    public function reply(Request $request, string $id)
    {
        $message = (string) $request->input('message');
        if (trim($message) === '' || mb_strlen($message) > 4000) {
            return redirect('/portal/inbox/'.$id)->with('Error', 'Enter a message up to 4,000 characters.');
        }
        try {
            $this->workflow->reply($this->me(), $id, $message);
        } catch (WorkflowException $e) {
            return redirect('/portal/inbox/'.$id)->with('Error', $e->getMessage())->with('MessageDraft', $message);
        }

        return redirect('/portal/inbox/'.$id)->with('Success', 'Message sent.');
    }

    public function resolve(Request $request, string $id)
    {
        $resolved = $request->boolean('resolved');
        try {
            $this->workflow->resolve($this->me(), $id, $resolved);
            session()->flash('Success', $resolved ? 'Support request resolved.' : 'Support request reopened.');
        } catch (WorkflowException $e) {
            session()->flash('Error', $e->getMessage());
        }

        return redirect('/portal/inbox/'.$id);
    }

    public function support(Request $request)
    {
        $jobId = $request->query('jobId');
        $form = ['Subject' => '', 'Message' => ''];
        if ($jobId && \Illuminate\Support\Str::isUuid($jobId)) {
            $form = ['Subject' => 'Suspicious vacancy', 'Message' => "Vacancy reference: {$jobId}\n\nWhat happened: "];
        } elseif ($request->query('topic') === 'skills') {
            $form = ['Subject' => 'Request starter skills', 'Message' => 'Please add starter skills relevant to my WCC program. My program is: '];
        }

        return view('workflow.support', ['form' => $form]);
    }

    public function sendSupport(Request $request)
    {
        $data = $request->validate([
            'Subject' => ['required', 'string', 'min:3', 'max:150'],
            'Message' => ['required', 'string', 'min:10', 'max:4000'],
            'AiExcerpt' => ['nullable', 'string', 'max:6000'],
        ]);
        if (filled($data['AiExcerpt'] ?? null) && ! $request->boolean('ShareAiExcerpt')) {
            return back()->withErrors(['ShareAiExcerpt' => 'Confirm sharing before including selected AI context.'])->withInput();
        }
        try {
            $t = $this->workflow->support($this->me(), $data['Subject'], $data['Message'], $data['AiExcerpt'] ?? null, $request->boolean('ShareAiExcerpt'));
        } catch (WorkflowException $e) {
            return back()->withErrors(['Subject' => $e->getMessage()])->withInput();
        }

        return redirect('/portal/inbox/'.$t->Id)->with('Success', 'Your request was sent to the Placement Office.');
    }
}
