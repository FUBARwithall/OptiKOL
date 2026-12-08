<?php

namespace App\Livewire\Kols;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\KolNote;
use App\Models\LlmEvaluation;
use App\Models\Persona;
use App\Models\Product;
use App\Models\ScrapeRun;
use App\Services\Scraper\ProfileScraperService;
use App\Services\Scraper\ScrapeDispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Mary\Traits\Toast;

class Show extends Component
{
    use Toast;

    public Kol $kol;
    public ?array $activeJob = null;

    // Rate card editing per platform
    public array $editingRateCards = [];

    // Persona, products, and admin fields editing
    public bool $isEditingAdmin = false;
    public string $real_name = '';
    public string $persona = '';
    public string $featured_product_1 = '';
    public string $featured_product_2 = '';
    public bool $product_shipping_checklist = false;
    public string $base_rate_card = '';

    // Add platform state
    public bool $showAddPlatformModal = false;
    public string $newPlatform = '';
    public string $newUsername = '';
    public string $newRateCard = '';

    // Assign to Campaign modal state
    public bool $showAssignCampaignModal = false;
    public string $assignCampaignId = '';
    public string $assignAgreedRate = '';
    public string $assignDealStatus = 'contacted';
    public int $assignTaskCount = 1;
    public string $assignPlatform = 'tiktok';

    // Catatan Internal Tim
    public string $newNote = '';

    // Many-to-many selections
    public array $selectedPersonaIds = [];
    public array $selectedProductIds = [];

    protected $listeners = [
        'kol-scraped' => 'onKolScraped',
        'scraper-status-updated' => 'syncJobState',
    ];

    public function mount(string $kolId): void
    {
        $this->kol = Kol::with(['socials.contents', 'notes.user', 'personas', 'products', 'campaigns'])->findOrFail($kolId);
        $this->syncJobState();
        $this->loadFormData();
    }

    public function loadFormData(): void
    {
        $this->real_name = $this->kol->real_name ?? '';
        $this->persona = $this->kol->persona ?? '';
        $this->featured_product_1 = $this->kol->featured_product_1 ?? '';
        $this->featured_product_2 = $this->kol->featured_product_2 ?? '';
        $this->product_shipping_checklist = (bool) $this->kol->product_shipping_checklist;
        $this->base_rate_card = $this->kol->rate_card > 0 ? number_format((float) $this->kol->rate_card, 0, ',', '.') : '';

        $this->selectedPersonaIds = $this->kol->personas->pluck('id')->toArray();
        $this->selectedProductIds = $this->kol->products->pluck('id')->toArray();

        foreach ($this->kol->socials as $social) {
            $this->editingRateCards[$social->id] = $social->rate_card !== null ? number_format((float) $social->rate_card, 0, ',', '.') : '';
        }
    }

    public function saveAdminInfo(): void
    {
        $this->validate([
            'real_name' => 'nullable|string|max:255',
            'persona' => 'nullable|string|max:100',
            'featured_product_1' => 'nullable|string|max:255',
            'featured_product_2' => 'nullable|string|max:255',
            'base_rate_card' => 'nullable|string|max:50',
            'selectedPersonaIds' => 'array',
            'selectedProductIds' => 'array',
        ]);

        $cleanRate = preg_replace('/[^\d]/', '', (string) $this->base_rate_card);
        $numericBaseRate = $cleanRate !== '' ? (float) $cleanRate : 0;

        // Sync many-to-many
        $this->kol->personas()->sync($this->selectedPersonaIds);
        $this->kol->products()->sync($this->selectedProductIds);

        // Derive fallback strings for legacy compatibility if empty
        $selectedPersonas = Persona::whereIn('id', $this->selectedPersonaIds)->get();
        $selectedProducts = Product::whereIn('id', $this->selectedProductIds)->get();

        $primaryPersonaName = $selectedPersonas->pluck('name')->implode(', ') ?: ($this->persona ?: null);
        $product1Name = $selectedProducts->get(0)?->name ?: ($this->featured_product_1 ?: null);
        $product2Name = $selectedProducts->get(1)?->name ?: ($this->featured_product_2 ?: null);

        $this->kol->update([
            'real_name' => $this->real_name ?: null,
            'persona' => $primaryPersonaName,
            'featured_product_1' => $product1Name,
            'featured_product_2' => $product2Name,
            'product_shipping_checklist' => $this->product_shipping_checklist,
            'rate_card' => $numericBaseRate > 0 ? $numericBaseRate : 0,
        ]);

        // Re-evaluate CPMs if base rate card changed
        app(ProfileScraperService::class)->recalculateAggregates($this->kol);
        $this->kol->refresh();
        $this->kol->load(['personas', 'products']);

        $this->base_rate_card = $numericBaseRate > 0 ? number_format($numericBaseRate, 0, ',', '.') : '';

        $this->isEditingAdmin = false;
        $this->dispatch('admin-info-saved');
        $this->success('Data administrasi & kurasi berhasil diperbarui.');
    }

    public function savePlatformRateCard(string $socialId): void
    {
        $social = $this->kol->socials->firstWhere('id', $socialId);
        if (! $social) {
            return;
        }

        $rawRate = $this->editingRateCards[$socialId] ?? null;
        $cleanRate = is_string($rawRate) ? preg_replace('/[^\d]/', '', $rawRate) : (is_numeric($rawRate) ? (string) $rawRate : '');
        $newRate = $cleanRate !== '' ? (float) $cleanRate : null;

        $effectiveRate = $newRate ?? (float) $this->kol->rate_card;

        $avgCpm = $effectiveRate > 0 && $social->avg_views > 0
            ? round(($effectiveRate / $social->avg_views) * 1000, 2)
            : null;
        $medianCpm = $effectiveRate > 0 && $social->median_views > 0
            ? round(($effectiveRate / $social->median_views) * 1000, 2)
            : null;
        $cpmStatus = $avgCpm !== null ? Kol::determineCpmStatus($avgCpm) : null;

        $social->update([
            'rate_card' => $newRate,
            'cpm_calculated' => $avgCpm,
            'median_cpm_calculated' => $medianCpm,
            'cpm_status' => $cpmStatus,
        ]);

        $this->editingRateCards[$socialId] = $newRate !== null ? number_format($newRate, 0, ',', '.') : '';

        $this->kol->load('socials.contents');
        $this->success('Rate card untuk ' . ucfirst($social->platform) . ' berhasil diperbarui.');
    }

    public function syncJobState(): void
    {
        $wasActive = $this->activeJob !== null;

        $runs = ScrapeRun::with('social')
            ->whereHas('social', fn ($query) => $query->where('kol_id', $this->kol->id))
            ->active()
            ->latest()
            ->get();

        $this->activeJob = $runs->isEmpty() ? null : [
            'status' => 'running',
            'social_ids' => $runs->pluck('kol_social_id')->all(),
            'platform' => $runs->first()->social?->platform,
            'started_at' => (int) $runs->min(fn (ScrapeRun $run) => ($run->created_at ?? now())->timestamp),
        ];

        if ($wasActive && $this->activeJob === null) {
            $this->kol = $this->kol->fresh(['socials.contents', 'notes.user', 'personas', 'products']);
        }
    }

    public function onKolScraped(string $kolId): void
    {
        if ($this->kol->id === $kolId) {
            $this->kol = $this->kol->fresh(['socials.contents', 'notes.user', 'personas', 'products']);
            $this->activeJob = null;
        }
    }

    public function syncScrape(): void
    {
        abort_unless(Auth::check(), 403);

        if (! app(\App\Services\Scraper\ProfileScraperService::class)->hasConfiguredToken()) {
            $this->error('Token Apify belum dikonfigurasi. Silakan isi di menu Pengaturan API.');
            return;
        }

        $runs = app(ScrapeDispatcher::class)->dispatchForKol($this->kol, Auth::id());

        if ($runs->isEmpty()) {
            return;
        }

        $this->syncJobState();
        $this->dispatch('scraper-started', runIds: $runs->pluck('id')->all());
    }

    public function syncPlatform(string $socialId): void
    {
        abort_unless(Auth::check(), 403);

        if (! app(\App\Services\Scraper\ProfileScraperService::class)->hasConfiguredToken()) {
            $this->error('Token Apify belum dikonfigurasi. Silakan isi di menu Pengaturan API.');
            return;
        }

        $social = $this->kol->socials->firstWhere('id', $socialId);

        if (! $social) {
            return;
        }

        $run = app(ScrapeDispatcher::class)->dispatch($social, Auth::id());

        $this->syncJobState();
        $this->dispatch('scraper-started', runIds: [$run->id]);
    }

    public function openAddPlatformModal(string $platform = ''): void
    {
        $existingPlatforms = $this->kol->socials->pluck('platform')->toArray();
        $available = array_diff(['tiktok', 'instagram', 'youtube'], $existingPlatforms);

        if (! empty($platform) && in_array($platform, $available)) {
            $this->newPlatform = $platform;
        } else {
            $this->newPlatform = reset($available) ?: '';
        }

        $this->newUsername = '';
        $this->newRateCard = $this->base_rate_card;
        $this->showAddPlatformModal = true;
    }

    public function saveNewPlatform(): void
    {
        $existingPlatforms = $this->kol->socials->pluck('platform')->toArray();
        $available = array_diff(['tiktok', 'instagram', 'youtube'], $existingPlatforms);

        $this->validate([
            'newPlatform' => ['required', 'string', \Illuminate\Validation\Rule::in($available)],
            'newUsername' => ['required', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9._-]+$/'],
            'newRateCard' => 'nullable|string|max:50',
        ]);

        $cleanUsername = ltrim(trim($this->newUsername), '@');
        $cleanRate = preg_replace('/[^\d]/', '', (string) $this->newRateCard);
        $customRate = $cleanRate !== '' ? (float) $cleanRate : null;

        $baseUrl = match ($this->newPlatform) {
            'tiktok' => "https://www.tiktok.com/@{$cleanUsername}",
            'instagram' => "https://www.instagram.com/{$cleanUsername}",
            'youtube' => "https://www.youtube.com/@{$cleanUsername}",
            default => "https://{$this->newPlatform}.com/{$cleanUsername}",
        };

        $effectiveRate = $customRate ?? ($this->kol->rate_card > 0 ? (float) $this->kol->rate_card : null);

        $social = \App\Models\KolSocial::create([
            'kol_id' => $this->kol->id,
            'platform' => $this->newPlatform,
            'username' => $cleanUsername,
            'profile_url' => $baseUrl,
            'rate_card' => $customRate,
            'cpm_calculated' => null,
            'median_cpm_calculated' => null,
            'cpm_status' => null,
            'follower_count' => 0,
            'avg_views' => 0,
            'median_views' => 0,
            'engagement_rate' => 0,
        ]);

        $this->kol->refresh();
        $this->kol->load(['socials.contents', 'notes.user']);
        $this->editingRateCards[$social->id] = $customRate !== null ? number_format($customRate, 0, ',', '.') : '';

        $this->showAddPlatformModal = false;
        $this->newPlatform = '';
        $this->newUsername = '';
        $this->newRateCard = '';

        $this->success("Platform " . ucfirst($social->platform) . " (@{$social->username}) berhasil ditambahkan ke profil {$this->kol->name}.");
    }

    public function openAssignCampaignModal(): void
    {
        $this->assignCampaignId = '';
        $this->assignAgreedRate = $this->kol->rate_card > 0 ? number_format((float) $this->kol->rate_card, 0, ',', '.') : '';
        $this->assignDealStatus = 'contacted';
        $this->assignTaskCount = 1;
        $this->assignPlatform = $this->kol->socials->first()?->platform ?? 'tiktok';
        $this->showAssignCampaignModal = true;
    }

    public function assignToCampaign(): void
    {
        $kolPlatforms = $this->kol->socials
            ->pluck('platform')
            ->map(fn ($p) => strtolower((string) $p))
            ->unique()
            ->values()
            ->all();
        $allowedPlatforms = !empty($kolPlatforms) ? $kolPlatforms : ['tiktok', 'instagram', 'youtube'];

        $this->validate([
            'assignCampaignId' => 'required|uuid|exists:campaigns,id',
            'assignDealStatus' => 'required|string|in:contacted,negotiating,deal_agreed,product_sent,awaiting_draft,rejected',
            'assignAgreedRate' => 'nullable|string',
            'assignTaskCount' => 'required|integer|min:1|max:20',
            'assignPlatform' => ['required', Rule::in($allowedPlatforms)],
        ], [
            'assignCampaignId.required' => 'Pilih salah satu kampanye terlebih dahulu.',
        ]);

        $campaign = Campaign::findOrFail($this->assignCampaignId);

        // Check if already assigned
        $existing = CampaignKol::where('campaign_id', $this->assignCampaignId)
            ->where('kol_id', $this->kol->id)
            ->first();

        $cleanRate = preg_replace('/[^\d]/', '', (string) $this->assignAgreedRate);
        $numericRate = $cleanRate !== '' ? (float) $cleanRate : ($this->kol->rate_card > 0 ? (float) $this->kol->rate_card : null);

        if ($existing) {
            $this->error("KOL {$this->kol->name} sudah terdaftar pada kampanye '{$campaign->name}' di Deal Pipeline.");
            return;
        }

        $deal = CampaignKol::create([
            'campaign_id' => $campaign->id,
            'kol_id' => $this->kol->id,
            'deal_status' => $this->assignDealStatus,
            'agreed_rate' => $numericRate,
        ]);

        $taskCount = max(1, (int) $this->assignTaskCount);
        $perTaskBudget = $numericRate ? round($numericRate / $taskCount, 2) : 0;
        for ($i = 1; $i <= $taskCount; $i++) {
            $deal->tasks()->create([
                'task_number' => $i,
                'title' => "VT #{$i} - Konten Utama",
                'platform' => $this->assignPlatform,
                'content_type' => $this->assignPlatform === 'instagram' ? 'reels' : ($this->assignPlatform === 'youtube' ? 'youtube_shorts' : 'tiktok_video'),
                'budget' => $perTaskBudget,
                'status' => 'pending_draft',
            ]);
        }

        $this->success("KOL {$this->kol->name} berhasil ditugaskan ke kampanye '{$campaign->name}' dengan {$taskCount} task!");

        $this->showAssignCampaignModal = false;
        $this->kol->refresh();
        $this->kol->load(['campaigns']);
    }

    public function addNote(): void
    {
        $userId = Auth::id();
        abort_unless($userId !== null, 403);

        $this->validate([
            'newNote' => 'required|string|min:2|max:1000',
        ], [
            'newNote.required' => 'Tulis catatan terlebih dahulu.',
            'newNote.min' => 'Catatan minimal 2 karakter.',
        ]);

        KolNote::create([
            'kol_id' => $this->kol->id,
            'user_id' => $userId,
            'note' => trim($this->newNote),
        ]);

        $this->newNote = '';
        $this->success('Catatan internal berhasil ditambahkan.');
    }

    public function deleteNote(string $noteId): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $note = KolNote::where('kol_id', $this->kol->id)->findOrFail($noteId);

        if ($note->user_id !== $user->id && $user->role !== 'admin') {
            abort(403, 'Anda hanya dapat menghapus catatan milik sendiri.');
        }

        $note->delete();
        $this->info('Catatan internal dihapus.');
    }

    public function render()
    {
        $this->syncJobState();

        $assignedCampaignIds = $this->kol->campaigns()->pluck('campaigns.id')->all();
        $availableCampaigns = Campaign::whereIn('status', ['draft', 'active'])
            ->when(!empty($assignedCampaignIds), fn($q) => $q->whereNotIn('id', $assignedCampaignIds))
            ->orderBy('name')
            ->get();

        $campaignDeals = CampaignKol::with(['campaign', 'tasks'])
            ->where('kol_id', $this->kol->id)
            ->latest()
            ->get();

        $evaluations = LlmEvaluation::with(['content.campaignKol.campaign'])
            ->whereHas('content.campaignKol', fn ($q) => $q->where('kol_id', $this->kol->id))
            ->latest()
            ->get();

        $avgRehireScore = $evaluations->isNotEmpty()
            ? round((float) $evaluations->avg('rehire_score'), 1)
            : null;
        $avgComplianceScore = $evaluations->isNotEmpty()
            ? round((float) $evaluations->avg('brief_compliance_score'), 1)
            : null;

        $notes = KolNote::with('user')
            ->where('kol_id', $this->kol->id)
            ->latest()
            ->get();

        return view('livewire.kols.show', [
            'availablePersonas' => Persona::where('is_active', true)->orderBy('category')->orderBy('name')->get(),
            'availableProducts' => Product::where('is_active', true)->orderBy('category')->orderBy('name')->get(),
            'availableCampaigns' => $availableCampaigns,
            'campaignDeals' => $campaignDeals,
            'evaluations' => $evaluations,
            'avgRehireScore' => $avgRehireScore,
            'avgComplianceScore' => $avgComplianceScore,
            'notes' => $notes,
        ])->layout('layouts.app');
    }
}
