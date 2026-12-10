<?php

namespace Tests\Feature;

use App\Models\AssistantMessage;
use App\Models\CompanyFollow;
use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\FeedComment;
use App\Models\FeedPost;
use App\Models\FeedReaction;
use App\Models\FeedReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\Builds;
use Tests\TestCase;

class FeedAndAssistantTest extends TestCase
{
    use Builds, RefreshDatabase;

    public function test_only_verified_employers_and_staff_post_and_hidden_or_unverified_posts_disappear(): void
    {
        $job = $this->publishedJob();
        $owner = $job->employer->user;
        $student = $this->makeUser('Student');
        $this->actingAs($student)->get('/feed')->assertOk()->assertSee('No published community updates yet');
        $this->actingAs($student)->post('/feed', ['body' => 'Hello'])->assertForbidden();

        $pending = $this->makeUser('Employer');
        Employer::create(['user_id' => $pending->id, 'company_name' => 'Pending Co', 'industry' => 'Others']);
        $this->actingAs($pending)->get('/feed')->assertSee('You can post once the Placement Office verifies your company.');
        $this->actingAs($pending)->post('/feed', ['body' => 'We are hiring'])->assertSessionHas('Error');

        $this->actingAs($owner)->post('/feed', ['body' => str_repeat('x', 3001)])->assertSessionHas('Error');
        $this->actingAs($owner)->post('/feed', ['body' => 'We are hiring analysts!', 'jobId' => $job->id])->assertSessionHas('Success');
        $this->actingAs($this->makeUser('PlacementOfficer'))->post('/feed', ['body' => 'Job fair on Friday', 'jobId' => $job->id])->assertSessionHas('Error');
        $this->actingAs($this->makeUser('PlacementOfficer'))->post('/feed', ['body' => 'Job fair on Friday'])->assertSessionHas('Success');
        $this->actingAs($student)->get('/feed')->assertOk()->assertSee('We are hiring analysts!')->assertSee('Junior Analyst')->assertSee('WCC Placement Office');

        EmployerVerification::query()->update(['Verified' => false]);
        $this->actingAs($student)->get('/feed')->assertDontSee('We are hiring analysts!')->assertSee('Job fair on Friday');
    }

    public function test_like_comment_follow_report_and_moderation(): void
    {
        $job = $this->publishedJob();
        $owner = $job->employer->user;
        $this->actingAs($owner)->post('/feed', ['body' => 'Internship slots open'])->assertSessionHas('Success');
        $post = FeedPost::firstOrFail();
        $student = $this->makeUser('Student');

        $this->actingAs($student)->postJson("/feed/{$post->Id}/like")->assertOk()->assertJson(['liked' => true, 'likes' => 1]);
        $this->actingAs($student)->postJson("/feed/{$post->Id}/like")->assertJson(['liked' => false, 'likes' => 0]);
        $this->actingAs($student)->post("/feed/{$post->Id}/comments", ['body' => 'Interested!', 'returnUrl' => 'https://evil.example'])->assertRedirect('/feed#post-'.$post->Id);
        $this->actingAs($owner)->post("/feed/{$post->Id}/comments", ['body' => 'Apply through the portal.']);
        $this->assertSame('Acme Health Services', FeedComment::query()->where('AuthorUserId', $owner->id)->value('AuthorName'), 'Employers comment as their company.');
        $this->actingAs($student)->post("/feed/follow/{$job->employer_id}")->assertRedirect();
        $this->assertSame(1, CompanyFollow::count());
        $this->actingAs($student)->get('/feed?filter=following')->assertSee('Internship slots open');

        $this->actingAs($owner)->post("/feed/{$post->Id}/report", ['reason' => 'Spam or off-topic'])->assertSessionHas('Error', 'You cannot report your own post.');
        $this->actingAs($student)->post("/feed/{$post->Id}/report", ['reason' => 'Free text'])->assertSessionHas('Error');
        $this->actingAs($student)->post("/feed/{$post->Id}/report", ['reason' => 'Asks for a fee or payment', 'details' => 'Wants 500 pesos'])->assertSessionHas('Success');
        $this->actingAs($student)->post("/feed/{$post->Id}/report", ['reason' => 'Asks for a fee or payment'])->assertSessionHas('Error');
        $this->assertSame('Asks for a fee or payment — Wants 500 pesos', FeedReport::firstOrFail()->Reason);

        $this->actingAs($student)->post("/feed/{$post->Id}/delete")->assertForbidden();
        $this->actingAs($student)->get('/staff/feed')->assertForbidden();
        $officer = $this->makeUser('PlacementOfficer');
        $this->actingAs($officer)->get('/staff/feed')->assertOk()->assertSee('Wants 500 pesos');
        $this->actingAs($officer)->post("/staff/feed/{$post->Id}/hide", ['hidden' => 'true', 'reason' => 'Fee'])->assertSessionHas('Success');
        $this->assertTrue($post->fresh()->Hidden);
        $this->assertTrue(FeedReport::firstOrFail()->Resolved);
        $this->actingAs($student)->get('/feed')->assertDontSee('Internship slots open');
        $this->actingAs($student)->postJson("/feed/{$post->Id}/like")->assertStatus(409);

        $this->actingAs($owner)->post("/feed/{$post->Id}/delete")->assertSessionHas('Success');
        $this->assertSame(0, FeedPost::count());
        $this->assertSame(0, FeedComment::count() + FeedReaction::count());
    }

    public function test_assistant_needs_setup_consent_and_keeps_history(): void
    {
        config(['jobmatch.gemini.api_key' => '', 'jobmatch.gemini.model' => 'gemini-flash-lite-latest']);
        $user = $this->makeUser('Student');
        $this->actingAs($user)->get('/portal/assistant')->assertOk()->assertSee('Setup needed');
        $this->actingAs($user)->postJson('/portal/assistant', ['message' => 'Hi', 'consent' => '1'])->assertStatus(503)->assertJson(['code' => 'setup_needed']);

        config(['jobmatch.gemini.api_key' => 'test-key-not-real']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Kaya mo yan! Narito ang mga hakbang.']]]]]])]);
        $this->actingAs($user)->postJson('/portal/assistant', ['message' => 'Hi'])->assertStatus(400);
        $this->actingAs($user)->postJson('/portal/assistant', ['message' => str_repeat('a', 2001), 'consent' => '1'])->assertStatus(400);
        $this->actingAs($user)->postJson('/portal/assistant', ['message' => 'Paano mag-apply?', 'consent' => '1'])->assertOk()->assertJson(['reply' => 'Kaya mo yan! Narito ang mga hakbang.']);

        Http::assertSent(fn (HttpRequest $r) => $r->hasHeader('x-goog-api-key', 'test-key-not-real') && ! str_contains($r->url(), 'test-key-not-real')
            && str_contains(json_encode($r->data()), 'infer the language from the most recent user message'));
        $this->assertSame(2, AssistantMessage::count());
        $this->actingAs($user)->getJson('/portal/assistant/state')->assertJson(['consent' => true, 'messages' => [['role' => 'user'], ['role' => 'model']]]);
        $this->actingAs($user)->get('/portal/assistant')->assertSee('Paano mag-apply?')->assertDontSee('test-key-not-real');

        // A second account never sees this history.
        $this->actingAs($this->makeUser('Alumni'))->getJson('/portal/assistant/state')->assertJson(['messages' => []]);
        $this->actingAs($user)->deleteJson('/portal/assistant')->assertNoContent();
        $this->assertSame(0, AssistantMessage::count());
    }

    public function test_assistant_sends_only_the_last_ten_turns(): void
    {
        config(['jobmatch.gemini.api_key' => 'test-key-not-real', 'jobmatch.gemini.model' => 'gemini-flash-lite-latest']);
        $user = $this->makeUser('Alumni');
        foreach (range(1, 30) as $i) {
            AssistantMessage::create(['user_id' => $user->id, 'role' => $i % 2 ? 'user' : 'model', 'text' => "turn {$i}", 'created_at' => now()]);
        }
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'ok']]]]]])]);
        $this->actingAs($user)->postJson('/portal/assistant', ['message' => 'latest', 'consent' => '1'])->assertOk();
        Http::assertSent(fn (HttpRequest $r) => count($r->data()['contents']) === 11 && $r->data()['contents'][0]['parts'][0]['text'] === 'turn 21');
    }
}
