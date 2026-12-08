<?php

use App\Livewire\Campaigns\Broadcast;
use App\Livewire\Campaigns\Pipeline;
use App\Livewire\Campaigns\Show as CampaignShow;
use App\Livewire\Campaigns\TaskManagerModal;
use App\Livewire\Dashboard\TrackingCalendar;
use App\Livewire\Portal\Deliverables;
use App\Livewire\Portal\Submissions;
use App\Livewire\Videos\ReviewIndex;
use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\CampaignTask;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\Kol;
use App\Models\User;
use App\Models\VideoSubmission;
use App\Services\Analytics\LlmAuditService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

test('task manager modal creates multiple tasks within agreed rate and protects tasks with linked submissions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $campaign = Campaign::create([
        'name' => 'Torch Kanzaki Multi-VT',
        'status' => 'active',
        'budget' => 5000000,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(20)->toDateString(),
        'created_by' => $admin->id,
    ]);

    $kol = Kol::create(['name' => 'Raka Traveler', 'rate_card' => 2500000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'contacted',
        'agreed_rate' => 2500000,
    ]);

    $due1 = now()->addDays(5)->toDateString();
    $due2 = now()->addDays(10)->toDateString();

    Livewire::test(TaskManagerModal::class)
        ->call('open', $deal->id)
        ->set('taskRows', [
            [
                'id' => null,
                'title' => 'VT #1 Unboxing Kanzaki',
                'platform' => 'tiktok',
                'content_type' => 'tiktok_video',
                'creative_concept' => 'POV packing 3D2N',
                'brief_notes' => 'Tunjukkan kompartemen laptop',
                'budget' => '1500000',
                'due_date' => $due1,
                'status' => 'pending_draft',
            ],
            [
                'id' => null,
                'title' => 'VT #2 IG Reels Review',
                'platform' => 'instagram',
                'content_type' => 'reels',
                'creative_concept' => 'City commuting',
                'brief_notes' => 'Highlight raincover',
                'budget' => '1000000',
                'due_date' => $due2,
                'status' => 'pending_draft',
            ],
        ])
        ->call('saveTasks')
        ->assertDispatched('tasks-updated')
        ->assertHasNoErrors();

    $deal->refresh();
    expect((float) $deal->agreed_rate)->toBe(2500000.0);
    expect($deal->tasks)->toHaveCount(2);

    $task1 = $deal->tasks->firstWhere('task_number', 1);
    $task2 = $deal->tasks->firstWhere('task_number', 2);

    // Attach a submission to task 1 -> orphan guard must prevent deleting task 1
    VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task1->id,
        'submitted_by' => $admin->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/abc123/view',
        'version' => 1,
        'status' => 'pending_review',
    ]);

    Livewire::test(TaskManagerModal::class)
        ->call('open', $deal->id)
        ->set('taskRows', [[
            'id' => $task2->id,
            'title' => $task2->title,
            'platform' => $task2->platform,
            'content_type' => $task2->content_type,
            'creative_concept' => '',
            'brief_notes' => '',
            'budget' => '1000000',
            'due_date' => $due2,
            'status' => 'pending_draft',
        ]])
        ->call('saveTasks')
        ->assertNotDispatched('tasks-updated');

    expect(CampaignTask::find($task1->id))->not->toBeNull();
});

test('draft versions increment independently per task and sync task status on review and publish', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $this->actingAs($specialist);

    $campaign = Campaign::create([
        'name' => 'Torch Takahiro Launch',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $specialist->id,
    ]);
    $kol = Kol::create(['name' => 'Sinta Kreator', 'username' => 'sintakreator']);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 3000000,
    ]);

    $task1 = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 TikTok',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'budget' => 1500000,
        'status' => 'pending_draft',
    ]);
    $task2 = $deal->tasks()->create([
        'task_number' => 2,
        'title' => 'VT #2 IG Reels',
        'platform' => 'instagram',
        'content_type' => 'reels',
        'budget' => 1500000,
        'status' => 'pending_draft',
    ]);

    // Submit v1 and v2 for Task 1
    Livewire::test(ReviewIndex::class)
        ->set('submitCampaignKolId', $deal->id)
        ->set('submitCampaignTaskId', $task1->id)
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/t1v1/view')
        ->call('saveDraftSubmission')
        ->set('submitCampaignKolId', $deal->id)
        ->set('submitCampaignTaskId', $task1->id)
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/t1v2/view')
        ->call('saveDraftSubmission');

    // Submit v1 for Task 2 -> must start at version 1, not 3
    Livewire::test(ReviewIndex::class)
        ->set('submitCampaignKolId', $deal->id)
        ->set('submitCampaignTaskId', $task2->id)
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/t2v1/view')
        ->call('saveDraftSubmission');

    expect($task1->submissions()->pluck('version')->all())->toBe([2, 1]);
    expect($task2->submissions()->pluck('version')->all())->toBe([1]);
    expect($task1->fresh()->status)->toBe('in_review');

    $subTask2 = $task2->submissions()->first();

    Livewire::test(ReviewIndex::class)
        ->set('publishSubmissionId', $subTask2->id)
        ->set('publishPlatform', 'instagram')
        ->set('publishLiveUrl', 'https://www.instagram.com/reel/XYZ999/')
        ->set('publishDate', now()->toDateString())
        ->call('confirmPublish')
        ->assertHasNoErrors();

    expect($task2->fresh()->status)->toBe('published');
    $content = Content::where('video_submission_id', $subTask2->id)->first();
    expect($content)->not->toBeNull();
    expect($content->campaign_task_id)->toBe($task2->id);
});

test('llm audit uses task-specific brief and submission caption', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    \App\Models\LlmConnection::create([
        'provider' => 'gemini',
        'api_key' => 'test-gemini-key',
        'selected_model' => 'gemini-3-flash-preview',
        'is_active' => true,
    ]);

    $campaign = Campaign::create([
        'name' => 'Torch Audit Campaign',
        'status' => 'active',
        'sow' => 'SoW Umum Torch',
        'created_by' => $admin->id,
    ]);
    $kol = Kol::create(['name' => 'Dina Audit']);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
    ]);

    $task1 = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Waterproof Test',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'brief_notes' => 'Wajib siram air ke tas Kanzaki',
    ]);

    $sub1 = VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task1->id,
        'submitted_by' => $admin->id,
        'submission_type' => 'published',
        'video_url' => 'https://tiktok.com/@dina/video/1',
        'live_content_url' => 'https://tiktok.com/@dina/video/1',
        'caption_draft' => 'Tes siram air tas Kanzaki 30L',
        'version' => 1,
        'status' => 'published',
    ]);

    $content = Content::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task1->id,
        'video_submission_id' => $sub1->id,
        'platform' => 'tiktok',
        'content_url' => 'https://tiktok.com/@dina/video/1',
        'published_at' => now()->subDays(7)->toDateString(),
        'scrape_status' => 'completed',
    ]);

    ContentMetric::create([
        'content_id' => $content->id,
        'views' => 12000,
        'likes' => 800,
        'comments_count' => 30,
        'shares' => 20,
        'engagement_rate' => 7.08,
        'raw_apify_data' => ['title' => 'Waterproof Test'],
        'comments_sample' => [['text' => 'Keren anti air']],
        'scraped_at' => now(),
    ]);

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'sentiment_result' => ['positive' => 80, 'neutral' => 15, 'negative' => 5, 'spam' => 0],
                            'brief_compliance_score' => 95,
                            'brief_compliance_details' => [['checkpoint' => 'Siram air', 'passed' => true, 'reason' => 'Terlihat']],
                            'rehire_score' => 92,
                            'rehire_narrative' => 'Sesuai brief task.',
                        ]),
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $result = app(LlmAuditService::class)->evaluateContent($content);
    expect($result['success'])->toBeTrue();

    Http::assertSent(function ($request) {
        $body = json_encode($request->data());

        return str_contains($body, 'Wajib siram air ke tas Kanzaki')
            && str_contains($body, 'Tes siram air tas Kanzaki 30L');
    });
});

test('kol portal lists tasks, allows per-task submission, and blocks cross-kol task access', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kolUser = User::factory()->create(['role' => 'kol', 'name' => 'Budi Portal']);
    $kol = Kol::create(['user_id' => $kolUser->id, 'name' => 'Budi Portal', 'email' => $kolUser->email]);

    $otherKol = Kol::create(['name' => 'Other KOL']);

    $campaign = Campaign::create([
        'name' => 'Torch Portal Task Test',
        'status' => 'active',
        'budget' => 5000000,
        'created_by' => $specialist->id,
    ]);

    $myDeal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 2000000,
    ]);
    $myTask = $myDeal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Portal TikTok',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'due_date' => now()->addDays(4)->toDateString(),
        'status' => 'pending_draft',
    ]);

    $otherDeal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $otherKol->id,
        'deal_status' => 'awaiting_draft',
    ]);
    $otherTask = $otherDeal->tasks()->create([
        'task_number' => 1,
        'title' => 'Other KOL Task',
        'platform' => 'instagram',
        'content_type' => 'reels',
        'status' => 'pending_draft',
    ]);

    $this->actingAs($kolUser);

    Livewire::test(Deliverables::class)
        ->assertSee('VT #1 Portal TikTok');

    Livewire::test(Submissions::class)
        ->set('submitCampaignKolId', $myDeal->id)
        ->set('submitCampaignTaskId', $myTask->id)
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/my-vt1/view')
        ->set('submitCaptionDraft', 'Caption VT #1')
        ->call('saveSubmission')
        ->assertHasNoErrors();

    expect($myTask->fresh()->status)->toBe('in_review');

    // Ownership guard: KOL cannot submit to another KOL's task
    expect(fn () => Livewire::test(Submissions::class)
        ->set('submitCampaignKolId', $myDeal->id)
        ->set('submitCampaignTaskId', $otherTask->id)
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/hijack/view')
        ->call('saveSubmission')
    )->toThrow(ModelNotFoundException::class);
});

test('broadcast template, campaign show, and tracking calendar render multi-task info', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $campaign = Campaign::create([
        'name' => 'Torch Calendar & Broadcast',
        'status' => 'active',
        'budget' => 5000000,
        'start_date' => now()->startOfMonth()->toDateString(),
        'end_date' => now()->endOfMonth()->toDateString(),
        'created_by' => $admin->id,
    ]);
    $kol = Kol::create(['name' => 'Andi Calendar']);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 1500000,
    ]);
    $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Calendar Video',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'due_date' => now()->toDateString(),
        'status' => 'pending_draft',
    ]);

    $broadcast = new Broadcast();
    $broadcast->mount();
    $rendered = $broadcast->renderTemplate($deal);
    expect($rendered)->toContain('VT #1 Calendar Video');

    Livewire::test(CampaignShow::class, ['campaignId' => $campaign->id])
        ->assertSee('VT #1 Calendar Video');

    Livewire::test(TrackingCalendar::class)
        ->assertSee('Target Posting')
        ->assertSee('VT #1: Andi Calendar');
});


test('task manager blocks exceeding agreed_rate and never mutates agreed_rate once deal is deal_agreed', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $campaign = Campaign::create([
        'name' => 'Locked Rate Campaign',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $admin->id,
    ]);
    $kol = Kol::create(['name' => 'Rate Guard KOL', 'rate_card' => 5000000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 5000000,
    ]);

    Livewire::test(TaskManagerModal::class)
        ->call('open', $deal->id)
        ->set('taskRows', [
            [
                'id' => null,
                'title' => 'VT #1',
                'platform' => 'tiktok',
                'content_type' => 'tiktok_video',
                'budget' => '4000000',
                'due_date' => '',
            ],
            [
                'id' => null,
                'title' => 'VT #2',
                'platform' => 'tiktok',
                'content_type' => 'tiktok_video',
                'budget' => '3000000',
                'due_date' => '',
            ],
        ])
        ->call('saveTasks')
        ->assertSet('showModal', true);

    $deal->refresh();
    expect((float) $deal->agreed_rate)->toBe(5000000.0)
        ->and($deal->tasks()->count())->toBe(0);
});


test('task manager and syncTasksForDeal exclude cancelled tasks from budget limit and splitBudgetEvenly', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $campaign = Campaign::create([
        'name' => 'Cancelled Task Budget Campaign',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $admin->id,
    ]);
    $kol = Kol::create(['name' => 'Cancel Budget KOL', 'rate_card' => 5000000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 5000000,
    ]);

    $cancelledTask = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Cancelled',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'budget' => 3000000,
        'status' => 'cancelled',
    ]);

    $activeTask = $deal->tasks()->create([
        'task_number' => 2,
        'title' => 'VT #2 Active',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'budget' => 2000000,
        'status' => 'pending_draft',
    ]);

    Livewire::test(TaskManagerModal::class)
        ->call('open', $deal->id)
        ->call('splitBudgetEvenly')
        ->call('saveTasks')
        ->assertSet('showModal', false);

    // Cancelled task must NOT absorb half the budget; active task gets full 5.000.000
    expect((float) $activeTask->fresh()->budget)->toBe(5000000.0);
    expect((float) $cancelledTask->fresh()->budget)->toBe(3000000.0);
});


test('task manager enforces aggregate budget <= agreed_rate across all stages including contacted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $campaign = Campaign::create([
        'name' => 'Uniform Cap Campaign',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $admin->id,
    ]);
    $kol = Kol::create(['name' => 'Contacted Cap KOL', 'rate_card' => 4000000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'contacted',
        'agreed_rate' => 4000000,
    ]);

    Livewire::test(TaskManagerModal::class)
        ->call('open', $deal->id)
        ->set('taskRows', [
            [
                'id' => null,
                'title' => 'VT #1',
                'platform' => 'tiktok',
                'content_type' => 'tiktok_video',
                'budget' => '2500000',
                'due_date' => '',
            ],
            [
                'id' => null,
                'title' => 'VT #2',
                'platform' => 'tiktok',
                'content_type' => 'tiktok_video',
                'budget' => '2500000',
                'due_date' => '',
            ],
        ])
        ->call('saveTasks')
        ->assertSet('showModal', true);

    expect((float) $deal->fresh()->agreed_rate)->toBe(4000000.0)
        ->and($deal->tasks()->count())->toBe(0);
});