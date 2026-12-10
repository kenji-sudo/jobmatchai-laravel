<?php

namespace App\Http\Controllers;

use App\Models\Employer;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Services\Career\CareerExamples;
use App\Services\Career\ExternalJobs;
use App\Services\Career\JobBoard;
use App\Services\Career\VacancyCriteria;
use App\Services\Feed\FeedCompanies;
use App\Support\AcademicPrograms;
use App\ViewModels\Catalog;
use Illuminate\Http\Request;

/** Public pages (port of the C# HomeController). */
class HomeController extends Controller
{
    public function __construct(private readonly JobBoard $board, private readonly ExternalJobs $feeds) {}

    public function index()
    {
        $m = new Catalog;
        $m->board = $this->board->items()->take(3)->values();
        $m->mySkills = $this->board->mySkills($this->me());
        $m->matchScores = $this->board->matchScores($this->me());
        $m->external = $this->feeds->get();
        $m->external['jobs'] = array_values(array_filter($m->external['jobs'], [ExternalJobs::class, 'openToPhilippines']));
        $examples = collect(CareerExamples::search(type: 'FullTime'))->unique('program')->take(6)->values()->all();

        return view('home.index', compact('m', 'examples'));
    }

    private function registeredProgram(): ?string
    {
        $u = $this->me();
        if ($u?->role === 'Student') {
            return AcademicPrograms::knownCode($u->student?->program);
        }
        if ($u?->role === 'Alumni') {
            return AcademicPrograms::knownCode($u->alumnus?->program);
        }

        return null;
    }

    public function jobs(Request $request)
    {
        $m = new Catalog;
        $m->query = trim((string) $request->query('q'));
        $m->where = trim((string) $request->query('where'));
        $m->filter = $request->query('type') ?: null;
        $sort = $request->query('sort');
        $m->sort = in_array($sort, ['closing', 'match'], true) ? $sort : 'newest';
        $m->showAllRemote = $request->query('remote') === 'all';
        $program = $request->query('program');
        $m->programFilter = $program === null ? $this->registeredProgram() : AcademicPrograms::knownCode($program);
        $m->mySkills = $this->board->mySkills($this->me());
        $m->matchScores = $this->board->matchScores($this->me());
        if ($m->sort === 'match' && $m->mySkills === null && $m->matchScores === null) {
            $m->sort = 'newest';
        }
        $has = fn (string $text, string $term) => $term === '' || mb_stripos($text, $term) !== false;
        $jobs = $this->board->items()
            ->filter(fn ($i) => $has($i['job']->title.' '.$i['company'].' '.$i['industry'].' '.$i['job']->description.' '.$i['skills']->pluck('name')->implode(' '), $m->query))
            ->filter(fn ($i) => $has((string) $i['job']->location, $m->where))
            ->filter(fn ($i) => $m->programFilter === null || VacancyCriteria::parse($i['job']->requirements)->hasProgram($m->programFilter))
            ->filter(fn ($i) => ! $m->filter || strcasecmp($i['job']->employment_type, $m->filter) === 0);
        $m->board = match ($m->sort) {
            'closing' => $jobs->sortBy(fn ($i) => [$i['job']->deadline?->timestamp ?? PHP_INT_MAX, -$i['job']->posted_date->timestamp]),
            'match' => $m->matchScores !== null
                ? $jobs->sortBy(fn ($i) => [-($m->scoreFor($i['job']->id) ?? -1), -$i['job']->posted_date->timestamp])
                : $jobs->sortBy(fn ($i) => [-($i['skills']->isEmpty() ? -1 : $i['skills']->filter(fn ($s) => in_array($s['id'], $m->mySkills, true))->count() / $i['skills']->count()), -$i['job']->posted_date->timestamp]),
            default => $jobs->sortByDesc(fn ($i) => $i['job']->posted_date->timestamp),
        };
        $m->board = $m->board->values();
        $m->selected = $m->board->first(fn ($i) => $i['job']->id === $request->query('id')) ?? $m->board->first();

        $feed = $this->feeds->get();
        $external = array_filter($feed['jobs'], fn ($j) => $m->programFilter === null
            && $has($j['title'].' '.$j['company'], $m->query)
            && (strcasecmp($m->where, 'Remote') === 0 || $has($j['location'], $m->where))
            && (! $m->filter || strcasecmp($j['type'], $m->filter) === 0));
        $eligible = array_filter($external, [ExternalJobs::class, 'openToPhilippines']);
        $m->hiddenRemote = count($external) - count($eligible);
        $feed['jobs'] = array_values($m->showAllRemote ? $external : $eligible);
        $m->external = $feed;
        $examples = CareerExamples::search($m->programFilter, $m->filter, $m->query, $m->where);

        return view('home.jobs', compact('m', 'examples'));
    }

    public function job(string $id)
    {
        $mySkills = $this->board->mySkills($this->me());
        $published = $this->board->items()->first(fn ($i) => $i['job']->id === $id);
        if ($published) {
            $scores = $this->board->matchScores($this->me());

            return view('home.job', ['job' => $published['job'], 'company' => $published['company'], 'industry' => $published['industry'],
                'skills' => $published['skills'], 'mySkills' => $mySkills, 'score' => $scores[$id] ?? null, 'published' => true]);
        }
        // Not published: only the owning employer and staff may preview it.
        $job = JobPosting::with(['employer', 'jobSkills.skill'])->find($id);
        $u = $this->me();
        abort_unless($job && $u && ($u->isStaff() || $job->employer?->user_id === $u->id), 404);
        $item = JobBoard::item($job);

        return view('home.job', ['job' => $job, 'company' => null, 'industry' => null, 'skills' => $item['skills'], 'mySkills' => $mySkills, 'score' => null, 'published' => false]);
    }

    public function skills(Request $request)
    {
        $m = new Catalog;
        $m->query = (string) $request->query('q');
        $m->filter = $request->query('category') ?: null;
        $m->skills = Skill::orderBy('name')->get()
            ->filter(fn ($s) => trim($m->query) === '' || mb_stripos($s->name.' '.$s->description, $m->query) !== false)
            ->filter(fn ($s) => ! $m->filter || strcasecmp($s->category, $m->filter) === 0)->values();

        return view('home.skills', compact('m'));
    }

    public function employers()
    {
        $m = new Catalog;
        $ids = $this->board->items()->pluck('job.employer_id')->unique()->take(60);
        $m->employers = Employer::whereIn('id', $ids)->orderBy('company_name')->get();
        $m->external = $this->feeds->get();

        return view('home.employers', compact('m'));
    }

    public function employer(string $id, FeedCompanies $companies)
    {
        $employer = Employer::with('verification')->findOrFail($id);
        $jobs = $this->board->items()->filter(fn ($i) => $i['job']->employer_id === $id)->values();
        $company = $companies->forUser($this->me()->id)->firstWhere('employer_id', $id);
        $verified = $company !== null || $jobs->isNotEmpty() || $employer->isVerified();

        return view('home.employer', ['employer' => $employer, 'jobs' => $jobs, 'mySkills' => $this->board->mySkills($this->me()), 'company' => $company, 'verified' => $verified]);
    }
}
