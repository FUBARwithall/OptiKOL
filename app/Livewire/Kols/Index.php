<?php

namespace App\Livewire\Kols;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\KolNote;
use App\Models\KolSocial;
use App\Models\Persona;
use App\Models\Product;
use App\Services\KolRecommendationService;
use App\Services\Scraper\ProfileScraperService;
use App\Services\Scraper\ScrapeDispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class Index extends Component
{
    use WithPagination, WithFileUploads, Toast;

    public string $search = '';
    public array $platformFilter = [];
    public array $tierFilter = [];
    public array $cpmFilter = [];
    public string $statusFilter = '';
    public int $perPage = 10;
    public string $sortBy = 'created_at';
    public string $sortDir = 'desc';

    // Assign to Campaign modal state
    public bool $showAssignCampaignModal = false;
    public ?string $assignKolId = null;
    public string $assignKolName = '';
    public string $assignCampaignId = '';
    public string $assignAgreedRate = '';
    public string $assignDealStatus = 'contacted';

    // Delete KOL confirmation modal state
    public bool $showDeleteModal = false;
    public ?string $deletingKolId = null;
    public string $deletingKolName = '';

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'desc';
        }
        $this->resetPage();
    }

    public function updatedPlatformFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTierFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCpmFilter(): void
    {
        $this->resetPage();
    }

    public function filterByCpm(string $status): void
    {
        if ($this->cpmFilter === [$status]) {
            $this->cpmFilter = [];
        } else {
            $this->cpmFilter = [$status];
        }
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->platformFilter = [];
        $this->tierFilter = [];
        $this->cpmFilter = [];
        $this->statusFilter = '';
        $this->resetPage();
    }

    // Create / Edit KOL Form state
    public bool $showCreateModal = false;
    public bool $isEditing = false;
    public ?string $editingKolId = null;
    public string $name = '';
    public $avatar = null;
    public ?string $existingAvatarUrl = null;
    public bool $removeExistingAvatar = false;
    public ?string $real_name = '';
    public ?string $email = '';
    public ?string $persona = '';
    public array $selectedPersonaIds = [];
    public array $selectedProductIds = [];
    /** @var array<int, array{platform:string, username:string, rate_card:?float}> */
    public array $accounts = [
        ['platform' => 'tiktok', 'username' => '', 'rate_card' => null],
    ];
    // Kept for backwards compatibility with existing Livewire callers.
    public string $platform = 'tiktok';
    public string $username = '';
    public ?string $phone = '';
    public $rate_card = 0;

    // Brand Curations & Shipping
    public ?string $featured_product_1 = '';
    public ?string $featured_product_2 = '';
    public bool $product_shipping_checklist = false;

    // Manual Fallback inputs (Accordion / optional override)
    public bool $showFallback = false;
    public ?int $manual_followers = null;
    public ?float $manual_avg_views = null;
    public ?string $editingPrimaryPlatform = null;

    // Detail Drawer state
    public bool $showDetailDrawer = false;
    public ?Kol $activeKol = null;

    // Notes Modal state
    public bool $showNotesModal = false;
    public string $newNote = '';

    // Platform removal confirmation state
    public bool $showRemovePlatformsModal = false;
    public array $pendingRemovedPlatforms = [];
    public bool $confirmingPlatformRemoval = false;

    // Cached KPI aggregates (Only recomputed on mount or mutation)
    public array $kpiStats = [];

    public function mount(): void
    {
        $this->loadKpiStats();
    }

    public function loadKpiStats(): void
    {
        $this->kpiStats = [
            'total' => Kol::count(),
            'worthIt' => Kol::where('cpm_status', 'worth_it')->count(),
            'bagus' => Kol::where('cpm_status', 'bagus')->count(),
            'sampleSent' => Kol::where('product_shipping_checklist', true)->count(),
        ];
    }

    protected $listeners = [
        'kol-scraped' => 'handleKolScraped',
    ];

    public function handleKolScraped(?string $kolId = null): void
    {
        $this->loadKpiStats();

        if ($kolId && $this->activeKol?->id === $kolId) {
            $this->activeKol = Kol::with(['socials', 'notes.user'])->find($kolId);
        }
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|lowercase|email|max:255',
            'accounts' => 'required|array|min:1|max:3',
            'accounts.*.platform' => 'required|in:instagram,tiktok,youtube|distinct',
            'accounts.*.username' => ['required', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9._-]+$/'],
            'phone' => 'nullable|string|max:30',
            'rate_card' => 'nullable|numeric|min:0',
            'manual_followers' => 'nullable|integer|min:0',
            'manual_avg_views' => 'nullable|numeric|min:0',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    protected function ensureAdmin(): void
    {
        abort_unless(Auth::user()?->role === 'admin' && Auth::user()?->isApproved(), 403);
    }

    public function addPlatform(): void
    {
        $availablePlatforms = array_values(array_diff(
            ['tiktok', 'instagram', 'youtube'],
            array_column($this->accounts, 'platform')
        ));

        if ($availablePlatforms !== []) {
            $this->accounts[] = ['platform' => $availablePlatforms[0], 'username' => '', 'rate_card' => null];
        }
    }

    public function removePlatform(int $index): void
    {
        if (count($this->accounts) > 1) {
            $wasPrimary = $index === 0;

            unset($this->accounts[$index]);
            $this->accounts = array_values($this->accounts);

            if ($wasPrimary) {
                $this->manual_followers = null;
                $this->manual_avg_views = null;
            }
        }
    }

    public function updatedAccounts($value, $key): void
    {
        if ($key === '0.platform') {
            $this->manual_followers = null;
            $this->manual_avg_views = null;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->reset([
            'name', 'email', 'real_name', 'persona', 'platform', 'username', 'phone', 'rate_card',
            'manual_followers', 'manual_avg_views', 'showFallback',
            'featured_product_1', 'featured_product_2', 'product_shipping_checklist',
            'selectedPersonaIds', 'selectedProductIds', 'isEditing', 'editingKolId',
            'avatar', 'existingAvatarUrl', 'removeExistingAvatar'
        ]);
        $this->accounts = [['platform' => 'tiktok', 'username' => '', 'rate_card' => null]];
        $this->isEditing = false;
        $this->editingKolId = null;
        $this->editingPrimaryPlatform = null;
        $this->showRemovePlatformsModal = false;
        $this->pendingRemovedPlatforms = [];
        $this->confirmingPlatformRemoval = false;
        $this->showCreateModal = true;
    }

    protected function parseCleanRupiah(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_int($raw) || is_float($raw)) {
            return max(0.0, (float) $raw);
        }
        $cleaned = preg_replace('/[^\d]/', '', (string) $raw);

        return $cleaned !== '' ? (float) $cleaned : null;
    }

    public function openEditModal(string $kolId): void
    {
        $this->ensureAdmin();

        $kol = Kol::with(['user', 'socials', 'personas', 'products'])->findOrFail($kolId);
        $this->editingKolId = $kol->id;
        $this->isEditing = true;

        $this->name = $kol->name;
        $this->email = (string) ($kol->user?->email ?? $kol->email ?? '');
        $this->avatar = null;
        $this->existingAvatarUrl = $kol->avatarUrl();
        $this->removeExistingAvatar = false;
        $this->real_name = $kol->real_name ?? '';
        $this->phone = $kol->phone ?? '';
        $this->rate_card = $kol->rate_card > 0 ? number_format((float) $kol->rate_card, 0, ',', '.') : '';
        $this->product_shipping_checklist = (bool) $kol->product_shipping_checklist;

        $this->selectedPersonaIds = $kol->personas->pluck('id')->toArray();
        $this->selectedProductIds = $kol->products->pluck('id')->toArray();

        // Populate accounts
        if ($kol->socials->isNotEmpty()) {
            $this->accounts = $kol->socials->map(fn ($social) => [
                'platform' => $social->platform,
                'username' => $social->username,
                'rate_card' => $social->rate_card > 0 ? number_format((float) $social->rate_card, 0, ',', '.') : null,
            ])->toArray();
        } else {
            $this->accounts = [['platform' => 'tiktok', 'username' => '', 'rate_card' => null]];
        }

        $primarySocial = $kol->socials->firstWhere('platform', strtolower($this->accounts[0]['platform'] ?? ''));
        $this->editingPrimaryPlatform = strtolower($this->accounts[0]['platform'] ?? '') ?: null;
        $this->manual_followers = $primarySocial && (int) $primarySocial->follower_count > 0
            ? (int) $primarySocial->follower_count
            : null;
        $this->manual_avg_views = $primarySocial && (float) $primarySocial->avg_views > 0
            ? (float) $primarySocial->avg_views
            : null;

        $this->showRemovePlatformsModal = false;
        $this->pendingRemovedPlatforms = [];
        $this->confirmingPlatformRemoval = false;
        $this->showCreateModal = true;
    }

    public function confirmRemovePlatforms(): void
    {
        $this->ensureAdmin();

        $this->showRemovePlatformsModal = false;
        $this->confirmingPlatformRemoval = true;

        $this->saveKol();
    }

    public function cancelRemovePlatforms(): void
    {
        $this->showRemovePlatformsModal = false;
        $this->pendingRemovedPlatforms = [];
        $this->confirmingPlatformRemoval = false;
    }

    public function saveKol(): void
    {
        // Support older callers that still populate the former single-account fields.
        if (count($this->accounts) === 1 && blank($this->accounts[0]['username'] ?? '') && filled($this->username)) {
            $this->accounts[0] = [
                'platform' => $this->platform,
                'username' => $this->username,
            ];
        }

        $this->email = $this->email !== null ? mb_strtolower(trim($this->email)) : '';
        $this->rate_card = $this->parseCleanRupiah($this->rate_card) ?? 0;

        if ($this->isEditing && $this->editingKolId) {
            $this->ensureAdmin();
            $editingKol = Kol::with('user')->findOrFail($this->editingKolId);

            $rules = $this->rules();
            $rules['email'] = $editingKol->user_id
                ? ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($editingKol->user_id)]
                : ['nullable', 'string', 'lowercase', 'email', 'max:255'];

            $this->validate($rules, [
                'email.required' => 'Email wajib diisi karena KOL ini sudah tertaut ke akun portal.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            ]);
        } else {
            $this->validate();
        }

        $baseRateCard = (float) $this->rate_card;

        if ($this->isEditing && $this->editingKolId) {
            $kol = Kol::with(['socials', 'user'])->findOrFail($this->editingKolId);

            $platforms = collect($this->accounts)
                ->pluck('platform')
                ->map(fn ($platform) => strtolower($platform))
                ->unique();

            $removedSocials = $kol->socials->whereNotIn('platform', $platforms);

            if ($removedSocials->isNotEmpty() && ! $this->confirmingPlatformRemoval) {
                $this->pendingRemovedPlatforms = $removedSocials
                    ->pluck('platform')
                    ->map(fn ($platform) => ucfirst($platform))
                    ->values()
                    ->all();
                $this->showRemovePlatformsModal = true;

                return;
            }

            $this->confirmingPlatformRemoval = false;

            $kolAvatarPath = $kol->avatar_path;
            $linkedUser = $kol->user;

            if ($this->removeExistingAvatar) {
                if ($linkedUser && $linkedUser->avatar_path && Storage::disk('public')->exists($linkedUser->avatar_path)) {
                    Storage::disk('public')->delete($linkedUser->avatar_path);
                }
                if ($kolAvatarPath && Storage::disk('public')->exists($kolAvatarPath)) {
                    Storage::disk('public')->delete($kolAvatarPath);
                }
                $linkedUser?->update(['avatar_path' => null]);
                $kolAvatarPath = null;
            }

            if ($this->avatar) {
                if ($linkedUser) {
                    if ($linkedUser->avatar_path && Storage::disk('public')->exists($linkedUser->avatar_path)) {
                        Storage::disk('public')->delete($linkedUser->avatar_path);
                    }
                    $linkedUser->update(['avatar_path' => $this->avatar->store('avatars/users', 'public')]);
                    if ($kolAvatarPath && Storage::disk('public')->exists($kolAvatarPath)) {
                        Storage::disk('public')->delete($kolAvatarPath);
                    }
                    $kolAvatarPath = null;
                } else {
                    if ($kolAvatarPath && Storage::disk('public')->exists($kolAvatarPath)) {
                        Storage::disk('public')->delete($kolAvatarPath);
                    }
                    $kolAvatarPath = $this->avatar->store('avatars/kols', 'public');
                }
            }

            $cleanEmail = $this->email !== '' ? $this->email : null;
            if ($linkedUser && $cleanEmail !== null && $linkedUser->email !== $cleanEmail) {
                $linkedUser->update(['email' => $cleanEmail]);
            }

            $kol->update([
                'name' => $this->name,
                'email' => $cleanEmail,
                'avatar_path' => $kolAvatarPath,
                'real_name' => $this->real_name ?: null,
                'phone' => $this->phone ?: null,
                'rate_card' => $baseRateCard,
                'product_shipping_checklist' => $this->product_shipping_checklist,
            ]);

            // Sync socials (update existing or create new ones)
            $existingSocials = $kol->socials->keyBy('platform');

            foreach ($this->accounts as $account) {
                $platform = strtolower($account['platform']);
                $cleanUsername = ltrim(trim($account['username']), '@');
                $customRate = $this->parseCleanRupiah($account['rate_card'] ?? null);

                $baseUrl = match ($platform) {
                    'tiktok' => "https://www.tiktok.com/@{$cleanUsername}",
                    'instagram' => "https://www.instagram.com/{$cleanUsername}",
                    'youtube' => "https://www.youtube.com/@{$cleanUsername}",
                    default => "https://{$platform}.com/{$cleanUsername}",
                };

                if ($existingSocial = $existingSocials->get($platform)) {
                    $effectiveRate = $customRate ?? ($baseRateCard > 0 ? $baseRateCard : null);
                    $avgCpm = ($effectiveRate > 0 && $existingSocial->avg_views > 0)
                        ? round(($effectiveRate / $existingSocial->avg_views) * 1000, 2)
                        : $existingSocial->cpm_calculated;

                    $existingSocial->update([
                        'username' => $cleanUsername,
                        'profile_url' => $baseUrl,
                        'rate_card' => $customRate,
                        'cpm_calculated' => $avgCpm,
                        'cpm_status' => $avgCpm ? Kol::determineCpmStatus($avgCpm) : $existingSocial->cpm_status,
                    ]);
                } else {
                    KolSocial::create([
                        'kol_id' => $kol->id,
                        'platform' => $platform,
                        'username' => $cleanUsername,
                        'profile_url' => $baseUrl,
                        'rate_card' => $customRate,
                    ]);
                }
            }

            // Remove platform accounts the user deleted in the edit form.
            // The cascade also removes that platform's scraped content history.
            $kol->socials()->whereNotIn('platform', $platforms)->delete();
            $kol->load('socials');

            // Manual metrics describe the profile as a whole, so they belong to
            // the primary account only. Blank fields keep the last scraped value.
            $primaryPlatform = strtolower($this->accounts[0]['platform'] ?? '');
            $primarySocial = $kol->socials->firstWhere('platform', $primaryPlatform);
            $primaryIsUnchanged = $this->editingPrimaryPlatform === null
                || $primaryPlatform === $this->editingPrimaryPlatform;

            if ($primaryIsUnchanged && $primarySocial && ($this->manual_followers !== null || $this->manual_avg_views !== null)) {
                $effectiveRate = (float) ($primarySocial->rate_card > 0 ? $primarySocial->rate_card : $kol->rate_card);
                $avgViews = (float) ($this->manual_avg_views ?? $primarySocial->avg_views);
                $medianViews = (float) ($this->manual_avg_views ?? $primarySocial->median_views);
                $avgCpm = $effectiveRate > 0 && $avgViews > 0 ? round(($effectiveRate / $avgViews) * 1000, 2) : null;

                $primarySocial->update([
                    'follower_count' => $this->manual_followers ?? $primarySocial->follower_count,
                    'tier' => $this->manual_followers !== null
                        ? Kol::determineTier((int) $this->manual_followers)
                        : $primarySocial->tier,
                    'avg_views' => $avgViews,
                    'median_views' => $medianViews,
                    'cpm_calculated' => $avgCpm,
                    'median_cpm_calculated' => $effectiveRate > 0 && $medianViews > 0
                        ? round(($effectiveRate / $medianViews) * 1000, 2)
                        : null,
                    'cpm_status' => $avgCpm !== null ? Kol::determineCpmStatus($avgCpm) : null,
                ]);
            }

            app(ProfileScraperService::class)->recalculateAggregates($kol);
            $kol->refresh();

            if (!empty($this->selectedPersonaIds)) {
                $kol->personas()->sync($this->selectedPersonaIds);
            } else {
                $kol->personas()->detach();
            }
            if (!empty($this->selectedProductIds)) {
                $kol->products()->sync($this->selectedProductIds);
            } else {
                $kol->products()->detach();
            }

            $this->reset([
                'name', 'email', 'real_name', 'persona', 'platform', 'username', 'phone', 'rate_card',
                'manual_followers', 'manual_avg_views', 'showFallback',
                'featured_product_1', 'featured_product_2', 'product_shipping_checklist',
                'selectedPersonaIds', 'selectedProductIds', 'isEditing', 'editingKolId', 'editingPrimaryPlatform',
                'avatar', 'existingAvatarUrl', 'removeExistingAvatar'
            ]);
            $this->accounts = [['platform' => 'tiktok', 'username' => '', 'rate_card' => null]];
            $this->showCreateModal = false;
            $this->showRemovePlatformsModal = false;
            $this->pendingRemovedPlatforms = [];
            $this->confirmingPlatformRemoval = false;
            $this->loadKpiStats();
            $this->success("KOL '{$kol->name}' berhasil diperbarui.");
            return;
        }

        // 1. Save Base KOL Personal Info & Kurasi Internal
        $kolAvatarPath = $this->avatar ? $this->avatar->store('avatars/kols', 'public') : null;

        $kol = Kol::create([
            'name' => $this->name,
            'email' => $this->email !== '' ? $this->email : null,
            'avatar_path' => $kolAvatarPath,
            'real_name' => $this->real_name ?: null,
            'phone' => $this->phone ?: null,
            'persona' => $this->persona ?: null,
            'rate_card' => $baseRateCard,
            'featured_product_1' => $this->featured_product_1 ?: null,
            'featured_product_2' => $this->featured_product_2 ?: null,
            'product_shipping_checklist' => $this->product_shipping_checklist,
        ]);

        // 2. Save every optional platform account without scraping.
        // Manual followers/views describe the profile as a whole, so they are
        // stored on the primary (first) account only. Other platforms stay empty
        // until they are scraped, which keeps aggregate metrics from multiplying.
        foreach ($this->accounts as $index => $account) {
            $isPrimary = $index === 0;
            $platform = strtolower($account['platform']);
            $cleanUsername = ltrim(trim($account['username']), '@');
            $customRate = $this->parseCleanRupiah($account['rate_card'] ?? null);
            $baseUrl = match ($platform) {
                'tiktok' => "https://www.tiktok.com/@{$cleanUsername}",
                'instagram' => "https://www.instagram.com/{$cleanUsername}",
                'youtube' => "https://www.youtube.com/@{$cleanUsername}",
                default => "https://{$platform}.com/{$cleanUsername}",
            };

            $effectiveRate = $customRate ?? ($baseRateCard > 0 ? $baseRateCard : null);
            $followerCount = $isPrimary ? (int) ($this->manual_followers ?? 0) : 0;
            $avgViews = $isPrimary ? (float) ($this->manual_avg_views ?? 0) : 0;
            $avgCpm = ($effectiveRate > 0 && $avgViews > 0)
                ? round(($effectiveRate / $avgViews) * 1000, 2)
                : null;

            KolSocial::create([
                'kol_id' => $kol->id,
                'platform' => $platform,
                'username' => $cleanUsername,
                'profile_url' => $baseUrl,
                'rate_card' => $customRate,
                'cpm_calculated' => $avgCpm,
                'cpm_status' => $avgCpm ? Kol::determineCpmStatus($avgCpm) : null,
                'follower_count' => $followerCount,
                'tier' => $followerCount > 0 ? Kol::determineTier($followerCount) : null,
                'avg_views' => $avgViews,
                'median_views' => $avgViews,
                'engagement_rate' => 0,
            ]);
        }

        $socials = $kol->fresh('socials')->socials;
        $hasFollowerData = $socials->contains(fn ($social) => (int) $social->follower_count > 0);
        $hasViewData = $socials->contains(fn ($social) => (float) $social->avg_views > 0);
        $followerCount = (int) $socials->sum('follower_count');
        $averageViews = (float) $socials->sum('avg_views');
        $updates = [
            'follower_count' => $followerCount,
            'tier' => $hasFollowerData ? Kol::determineTier($followerCount) : null,
            'aggregate_avg_views' => $averageViews,
            'aggregate_engagement_rate' => 0,
            'cpv_calculated' => 0,
            'cpm_calculated' => null,
            'cpm_status' => null,
        ];

        if ($this->rate_card > 0 && $averageViews > 0) {
            $updates['cpv_calculated'] = round($this->rate_card / $averageViews, 4);
            $updates['cpm_calculated'] = round(($this->rate_card / $averageViews) * 1000, 2);
            $updates['cpm_status'] = Kol::determineCpmStatus($updates['cpm_calculated']);
        }

        $kol->forceFill($updates)->saveQuietly();

        if (!empty($this->selectedPersonaIds)) {
            $kol->personas()->sync($this->selectedPersonaIds);
        }
        if (!empty($this->selectedProductIds)) {
            $kol->products()->sync($this->selectedProductIds);
        }

        $this->reset([
            'name', 'email', 'real_name', 'persona', 'platform', 'username', 'phone', 'rate_card',
            'manual_followers', 'manual_avg_views', 'showFallback',
            'featured_product_1', 'featured_product_2', 'product_shipping_checklist',
            'selectedPersonaIds', 'selectedProductIds', 'editingPrimaryPlatform',
            'avatar', 'existingAvatarUrl', 'removeExistingAvatar'
        ]);
        $this->accounts = [['platform' => 'tiktok', 'username' => '', 'rate_card' => null]];
        $this->showCreateModal = false;
        $this->showRemovePlatformsModal = false;
        $this->pendingRemovedPlatforms = [];
        $this->confirmingPlatformRemoval = false;

        $this->loadKpiStats();
        $this->success("KOL {$kol->name} berhasil didaftarkan. Data performa dapat ditambahkan atau di-scrape nanti.");
    }

    public function openDetail(string $kolId)
    {
        return $this->redirectRoute('kols.show', ['kolId' => $kolId], navigate: true);
    }

    public function syncScrape(string $kolId): void
    {
        abort_unless(Auth::check(), 403);

        if (! app(ProfileScraperService::class)->hasConfiguredToken()) {
            $this->error('Token Apify belum dikonfigurasi. Silakan isi di menu Pengaturan API.');
            return;
        }

        $kol = Kol::with('socials')->find($kolId);

        if (! $kol) {
            return;
        }

        $runs = app(ScrapeDispatcher::class)->dispatchForKol($kol, Auth::id());

        if ($runs->isEmpty()) {
            return;
        }

        $this->dispatch('scraper-started', runIds: $runs->pluck('id')->all());
    }

    public function openNotes(string $kolId): void
    {
        $this->activeKol = Kol::with(['notes.user'])->findOrFail($kolId);
        $this->newNote = '';
        $this->showNotesModal = true;
    }

    public function addNote(): void
    {
        if (empty(trim($this->newNote)) || !$this->activeKol) {
            return;
        }

        KolNote::create([
            'kol_id' => $this->activeKol->id,
            'user_id' => auth()->id(),
            'note' => $this->newNote,
        ]);

        $this->newNote = '';
        $this->activeKol->load('notes.user');
    }

    public function toggleActive(string $id): void
    {
        $kol = Kol::findOrFail($id);
        $kol->update(['is_active' => !$kol->is_active]);
        $status = $kol->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->success("KOL '{$kol->name}' telah {$status}.");
    }

    public function confirmDelete(string $id): void
    {
        $this->ensureAdmin();

        $kol = Kol::findOrFail($id);
        $this->deletingKolId = $kol->id;
        $this->deletingKolName = $kol->name;
        $this->showDeleteModal = true;
    }

    public function removeKolAvatar(): void
    {
        $this->avatar = null;
        $this->existingAvatarUrl = null;
        $this->removeExistingAvatar = true;
    }

    public function deleteKol(?string $id = null): void
    {
        $this->ensureAdmin();

        $targetId = $id ?: $this->deletingKolId;
        if (!$targetId) {
            return;
        }

        $kol = Kol::findOrFail($targetId);
        $name = $kol->name;
        if ($kol->avatar_path && Storage::disk('public')->exists($kol->avatar_path)) {
            Storage::disk('public')->delete($kol->avatar_path);
        }
        $kol->delete();

        if ($this->activeKol?->id === $targetId) {
            $this->showDetailDrawer = false;
            $this->activeKol = null;
        }

        $this->showDeleteModal = false;
        $this->deletingKolId = null;
        $this->loadKpiStats();
        $this->success("KOL '{$name}' berhasil dihapus dari database.");
    }

    public function openAssignCampaignModal(string $kolId): void
    {
        $kol = Kol::findOrFail($kolId);
        $this->assignKolId = $kol->id;
        $this->assignKolName = $kol->name;
        $this->assignAgreedRate = $kol->rate_card > 0 ? number_format((float) $kol->rate_card, 0, ',', '.') : '';
        $this->assignDealStatus = 'contacted';
        $this->assignCampaignId = '';
        $this->showAssignCampaignModal = true;
    }

    public function assignToCampaign(): void
    {
        $this->validate([
            'assignCampaignId' => 'required|uuid|exists:campaigns,id',
            'assignDealStatus' => 'required|string|in:contacted,negotiating,deal_agreed,product_sent,awaiting_draft,rejected',
            'assignAgreedRate' => 'nullable|string',
        ], [
            'assignCampaignId.required' => 'Pilih salah satu kampanye terlebih dahulu.',
        ]);

        $campaign = Campaign::findOrFail($this->assignCampaignId);

        $cleanRate = preg_replace('/[^\d]/', '', (string) $this->assignAgreedRate);
        $numericRate = $cleanRate !== '' ? (float) $cleanRate : null;

        $existing = CampaignKol::where('campaign_id', $this->assignCampaignId)
            ->where('kol_id', $this->assignKolId)
            ->first();

        if ($existing) {
            $this->error("KOL {$this->assignKolName} sudah terdaftar pada kampanye '{$campaign->name}' di Deal Pipeline.");
            return;
        }

        CampaignKol::create([
            'campaign_id' => $campaign->id,
            'kol_id' => $this->assignKolId,
            'deal_status' => $this->assignDealStatus,
            'agreed_rate' => $numericRate,
        ]);
        $this->success("KOL {$this->assignKolName} berhasil ditugaskan ke kampanye '{$campaign->name}'!");

        $this->showAssignCampaignModal = false;
    }

    public function render()
    {
        $query = Kol::with(['user', 'socials', 'notes'])
            ->when($this->search, function ($q) {
                $term = '%' . mb_strtolower(trim($this->search)) . '%';

                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$term])
                        ->orWhereHas('socials', function ($sq) use ($term) {
                            $sq->whereRaw('LOWER(username) LIKE ?', [$term]);
                        });
                });
            })
            ->when(!empty($this->tierFilter), function ($q) {
                $q->whereIn('tier', $this->tierFilter);
            })
            ->when(!empty($this->cpmFilter), function ($q) {
                $q->whereIn('cpm_status', $this->cpmFilter);
            })
            ->when(!empty($this->platformFilter), function ($sq) {
                $sq->whereHas('socials', function ($sub) {
                    $sub->whereIn('platform', $this->platformFilter);
                });
            })
            ->when($this->statusFilter !== '', function ($q) {
                $q->where('is_active', (bool) $this->statusFilter);
            });

        $allowedSorts = ['name', 'follower_count', 'rate_card', 'cpm_calculated', 'created_at'];
        $sortColumn = in_array($this->sortBy, $allowedSorts, true) ? $this->sortBy : 'created_at';
        $sortDirection = $this->sortDir === 'asc' ? 'asc' : 'desc';

        if ($sortColumn === 'rate_card' || $sortColumn === 'cpm_calculated') {
            // Nulls last in postgres
            $query->orderByRaw("{$sortColumn} IS NULL ASC, {$sortColumn} {$sortDirection}");
        } else {
            $query->orderBy($sortColumn, $sortDirection);
        }

        $perPage = in_array($this->perPage, [10, 20, 50], true) ? $this->perPage : 10;

        $assignedCampaignIds = $this->assignKolId
            ? CampaignKol::where('kol_id', $this->assignKolId)->pluck('campaign_id')->all()
            : [];

        $assignKol = $this->assignKolId
            ? Kol::with(['personas', 'products', 'socials.contents'])->find($this->assignKolId)
            : null;
        $recService = $assignKol ? app(KolRecommendationService::class) : null;

        $availableCampaigns = Campaign::with('products')
            ->withSum('campaignKols as allocated_budget', 'agreed_rate')
            ->whereIn('status', ['draft', 'active'])
            ->when(!empty($assignedCampaignIds), fn($q) => $q->whereNotIn('id', $assignedCampaignIds))
            ->orderBy('name')
            ->get()
            ->map(function (Campaign $camp) use ($assignKol, $recService) {
                $camp->remaining_budget = (float) $camp->budget - (float) ($camp->allocated_budget ?? 0);
                $camp->fit_score = ($assignKol && $recService)
                    ? $recService->calculateKolScore($assignKol, $camp)['total']
                    : null;
                return $camp;
            });

        if ($assignKol) {
            $availableCampaigns = $availableCampaigns->sortByDesc('fit_score')->values();
        }

        return view('livewire.kols.index', [
            'kols' => $query->paginate($perPage),
            'kpiStats' => $this->kpiStats,
            'availablePersonas' => Persona::where('is_active', true)->orderBy('category')->orderBy('name')->get(),
            'availableProducts' => Product::where('is_active', true)->orderBy('category')->orderBy('name')->get(),
            'availableCampaigns' => $availableCampaigns,
        ])->layout('layouts.app');
    }
}
