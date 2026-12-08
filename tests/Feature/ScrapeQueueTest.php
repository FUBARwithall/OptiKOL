<?php

use App\Jobs\PollScrapeRun;
use App\Jobs\StartScrapeRun;
use App\Livewire\Components\ScraperToast;
use App\Livewire\Kols\Index;
use App\Livewire\Kols\Show;
use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\ScrapeRun;
use App\Models\User;
use App\Services\Scraper\ProfileScraperService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();
    \App\Models\AppSetting::set('apify_api_token', 'test-token', true);
});

function makeScrapeQueueFixture(): array
{
    $user = User::factory()->create(['role' => 'kol_specialist']);
    $kol = Kol::create(['name' => 'Queued Creator', 'rate_card' => 1000000]);
    $social = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'queuedcreator',
        'profile_url' => 'https://www.tiktok.com/@queuedcreator',
    ]);

    return [$user, $kol, $social];
}

function makeScrapeRun(KolSocial $social, User $user, array $attributes = []): ScrapeRun
{
    return ScrapeRun::create([
        'kol_social_id' => $social->id,
        'requested_by' => $user->id,
        'status' => ScrapeRun::STATUS_QUEUED,
        ...$attributes,
    ]);
}

test('scraping a platform creates an audited run and queues the start job', function () {
    [$user, $kol, $social] = makeScrapeQueueFixture();

    Livewire::actingAs($user)
        ->test(Show::class, ['kolId' => $kol->id])
        ->call('syncPlatform', $social->id)
        ->assertDispatched('scraper-started');

    $run = ScrapeRun::sole();

    expect($run->status)->toBe(ScrapeRun::STATUS_QUEUED)
        ->and($run->kol_social_id)->toBe($social->id)
        ->and($run->requested_by)->toBe($user->id);

    Queue::assertPushed(StartScrapeRun::class, fn (StartScrapeRun $job) => $job->scrapeRunId === $run->id);
});

test('scraping the same platform twice reuses the active run', function () {
    [$user, $kol, $social] = makeScrapeQueueFixture();

    Livewire::actingAs($user)
        ->test(Show::class, ['kolId' => $kol->id])
        ->call('syncPlatform', $social->id)
        ->call('syncPlatform', $social->id);

    expect(ScrapeRun::count())->toBe(1);
    Queue::assertPushedTimes(StartScrapeRun::class, 1);
});

test('the database rejects two active runs for the same social', function () {
    [$user, , $social] = makeScrapeQueueFixture();

    makeScrapeRun($social, $user);

    makeScrapeRun($social, $user);
})->throws(QueryException::class);

test('start job records the apify run and queues the poll job', function () {
    [$user, , $social] = makeScrapeQueueFixture();
    $run = makeScrapeRun($social, $user);

    config(['services.apify.token' => 'test-token']);

    Http::fake([
        'api.apify.com/v2/acts/*/runs' => Http::response(['data' => ['id' => 'apify-run-123']], 201),
    ]);

    (new StartScrapeRun($run->id))->handle(app(ProfileScraperService::class));

    $run->refresh();

    expect($run->status)->toBe(ScrapeRun::STATUS_RUNNING)
        ->and($run->apify_run_id)->toBe('apify-run-123')
        ->and($run->actor_id)->toBe('clockworks~tiktok-scraper')
        ->and($run->attempt)->toBe(1);

    Queue::assertPushed(PollScrapeRun::class, fn (PollScrapeRun $job) => $job->scrapeRunId === $run->id);
});

test('poll job applies metrics and marks the run succeeded', function () {
    [$user, , $social] = makeScrapeQueueFixture();
    $run = makeScrapeRun($social, $user, [
        'status' => ScrapeRun::STATUS_RUNNING,
        'actor_id' => 'clockworks~tiktok-scraper',
        'apify_run_id' => 'apify-run-123',
        'started_at' => now(),
    ]);

    $metrics = [
        'success' => true,
        'followers' => 12000,
        'avg_views' => 8000,
        'median_views' => 7500,
        'engagement_rate' => 4.2,
        'sample_videos' => [],
    ];

    $mock = Mockery::mock(ProfileScraperService::class);
    $mock->shouldReceive('checkActorRun')->once()->andReturn([
        'status' => 'SUCCEEDED',
        'metrics' => $metrics,
    ]);
    $mock->shouldReceive('applyMetrics')->once()->andReturn(true);

    (new PollScrapeRun($run->id))->handle($mock);

    $run->refresh();

    expect($run->status)->toBe(ScrapeRun::STATUS_SUCCEEDED)
        ->and($run->metrics['followers'])->toBe(12000)
        ->and($run->finished_at)->not->toBeNull();
});

test('poll job records a failed run when apify fails', function () {
    [$user, , $social] = makeScrapeQueueFixture();
    $run = makeScrapeRun($social, $user, [
        'status' => ScrapeRun::STATUS_RUNNING,
        'actor_id' => 'clockworks~tiktok-scraper',
        'apify_run_id' => 'apify-run-123',
        'started_at' => now(),
    ]);

    $mock = Mockery::mock(ProfileScraperService::class);
    $mock->shouldReceive('checkActorRun')->once()->andReturn([
        'status' => 'FAILED',
        'message' => 'Actor stopped unexpectedly.',
    ]);

    (new PollScrapeRun($run->id))->handle($mock);

    $run->refresh();

    expect($run->status)->toBe(ScrapeRun::STATUS_FAILED)
        ->and($run->error)->toBe('Actor stopped unexpectedly.');
});

test('cancelling aborts the apify run and marks the run aborted', function () {
    [$user, , $social] = makeScrapeQueueFixture();
    $run = makeScrapeRun($social, $user, [
        'status' => ScrapeRun::STATUS_RUNNING,
        'actor_id' => 'clockworks~tiktok-scraper',
        'apify_run_id' => 'apify-run-123',
        'started_at' => now(),
    ]);

    $mock = Mockery::mock(ProfileScraperService::class);
    $mock->shouldReceive('abortActorRun')
        ->once()
        ->with('clockworks~tiktok-scraper', 'apify-run-123')
        ->andReturn(true);

    $this->app->instance(ProfileScraperService::class, $mock);

    $component = Livewire::actingAs($user)
        ->test(ScraperToast::class)
        ->call('cancelJob');

    expect($component->get('job')['status'])->toBe('cancelled');
    expect($run->refresh()->status)->toBe(ScrapeRun::STATUS_ABORTED);
});

test('a user cannot attach to another users scrape run', function () {
    [$user, , $social] = makeScrapeQueueFixture();
    $otherUser = User::factory()->create(['role' => 'kol_specialist']);
    $run = makeScrapeRun($social, $otherUser);

    $component = Livewire::actingAs($user)
        ->test(ScraperToast::class)
        ->call('attachRuns', [$run->id]);

    expect($component->get('runIds'))->toBe([]);
});

test('index queues every platform for a kol', function () {
    [$user, $kol, $social] = makeScrapeQueueFixture();

    KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'instagram',
        'username' => 'queuedcreator',
        'profile_url' => 'https://www.instagram.com/queuedcreator',
    ]);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('syncScrape', $kol->id);

    expect(ScrapeRun::count())->toBe(2);
    Queue::assertPushedTimes(StartScrapeRun::class, 2);
});

test('show page resumes active scrape state from the database', function () {
    [$user, $kol, $social] = makeScrapeQueueFixture();
    makeScrapeRun($social, $user, ['status' => ScrapeRun::STATUS_RUNNING]);

    $component = Livewire::actingAs($user)
        ->test(Show::class, ['kolId' => $kol->id]);

    expect($component->get('activeJob'))->not->toBeNull()
        ->and($component->get('activeJob')['social_ids'])->toBe([$social->id]);
});

test('kol show page renders with the database scraper toast', function () {
    [$user, $kol] = makeScrapeQueueFixture();

    $this->actingAs($user)
        ->get(route('kols.show', ['kolId' => $kol->id]))
        ->assertOk();
});

test('retry only requeues the failed platforms', function () {
    [$user, $kol, $social] = makeScrapeQueueFixture();

    $secondSocial = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'instagram',
        'username' => 'queuedcreator',
        'profile_url' => 'https://www.instagram.com/queuedcreator',
    ]);

    $failedRun = makeScrapeRun($social, $user, [
        'status' => ScrapeRun::STATUS_FAILED,
        'error' => 'Actor gagal.',
        'finished_at' => now(),
    ]);
    $succeededRun = makeScrapeRun($secondSocial, $user, [
        'status' => ScrapeRun::STATUS_SUCCEEDED,
        'finished_at' => now(),
    ]);

    $component = Livewire::actingAs($user)
        ->test(ScraperToast::class)
        ->call('attachRuns', [$failedRun->id, $succeededRun->id])
        ->call('retryFailed');

    $newRuns = ScrapeRun::whereKeyNot([$failedRun->id, $succeededRun->id])->get();

    expect($newRuns)->toHaveCount(1)
        ->and($newRuns->first()->kol_social_id)->toBe($social->id)
        ->and($newRuns->first()->status)->toBe(ScrapeRun::STATUS_QUEUED)
        ->and($component->get('job')['status'])->toBe('running');
});

test('a stale active run is failed and replaced', function () {
    [$user, $kol, $social] = makeScrapeQueueFixture();

    $stale = makeScrapeRun($social, $user, [
        'status' => ScrapeRun::STATUS_RUNNING,
        'created_at' => now()->subMinutes(11),
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['kolId' => $kol->id])
        ->call('syncPlatform', $social->id);

    expect(ScrapeRun::count())->toBe(2)
        ->and($stale->refresh()->status)->toBe(ScrapeRun::STATUS_FAILED)
        ->and(ScrapeRun::where('status', ScrapeRun::STATUS_QUEUED)->count())->toBe(1);
});

test('scraping is blocked when apify token is not configured', function () {
    \App\Models\AppSetting::where('key', 'apify_api_token')->delete();
    config(['services.apify.token' => null]);

    [$user, $kol, $social] = makeScrapeQueueFixture();

    Livewire::actingAs($user)
        ->test(Show::class, ['kolId' => $kol->id])
        ->call('syncPlatform', $social->id)
        ->call('syncScrape')
        ->assertNotDispatched('scraper-started');

    Livewire::actingAs($user)
        ->test(Index::class)
        ->call('syncScrape', $kol->id)
        ->assertNotDispatched('scraper-started');

    expect(ScrapeRun::count())->toBe(0);
    Queue::assertNothingPushed();
});

test('scrape dispatcher throws when apify token is missing', function () {
    \App\Models\AppSetting::where('key', 'apify_api_token')->delete();
    config(['services.apify.token' => null]);

    [$user, $kol, $social] = makeScrapeQueueFixture();

    expect(fn () => app(\App\Services\Scraper\ScrapeDispatcher::class)->dispatch($social, $user->id))
        ->toThrow(\RuntimeException::class);
});

test('apify quota exhausted returns clear error and marks run failed', function () {
    Http::fake([
        'api.apify.com/*' => Http::response([
            'error' => ['message' => 'Monthly usage limit exceeded'],
        ], 402),
    ]);

    [$user, $kol, $social] = makeScrapeQueueFixture();
    $run = makeScrapeRun($social, $user);

    (new StartScrapeRun($run->id))->handle(app(ProfileScraperService::class));

    $run->refresh();
    expect($run->status)->toBe(ScrapeRun::STATUS_FAILED)
        ->and($run->error)->toContain('Kuota atau saldo token Apify sudah habis');
});
