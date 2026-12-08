<?php

namespace App\Livewire\Messages;

use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\KolMessage;
use App\Services\KolChatService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Mary\Traits\Toast;

class Inbox extends Component
{
    use Toast;

    #[Url(except: '')]
    public string $kolId = '';

    #[Url(except: '')]
    public string $dealId = '';

    public string $search = '';
    public string $activeRoom = 'personal';
    public string $messageBody = '';

    public function mount(): void
    {
        if ($this->dealId !== '') {
            $deal = CampaignKol::find($this->dealId);
            if ($deal) {
                $this->kolId = $deal->kol_id;
                $this->activeRoom = $deal->id;
            }
        }

        if ($this->kolId === '') {
            $latestMsg = KolMessage::latest('created_at')->first();
            $this->kolId = $latestMsg?->kol_id
                ?? (Kol::where('is_active', true)->orderBy('name')->value('id') ?? '');

            if ($latestMsg && $this->dealId === '') {
                $this->activeRoom = $latestMsg->campaign_kol_id ?: 'personal';
            }
        }

        $this->markSelectedAsRead();
    }

    public function selectKol(string $id): void
    {
        $this->kolId = $id;
        $this->dealId = '';

        $latestMsg = KolMessage::where('kol_id', $id)->latest('created_at')->first();
        $this->activeRoom = $latestMsg?->campaign_kol_id ?: 'personal';

        $this->markSelectedAsRead();
    }

    public function selectRoom(string $room): void
    {
        $this->activeRoom = $room !== '' ? $room : 'personal';
        $this->dealId = $this->activeRoom === 'personal' ? '' : $this->activeRoom;
        $this->markSelectedAsRead();
    }

    public function sendMessage(): void
    {
        $this->validate([
            'messageBody' => ['required', 'string', 'max:4000'],
        ], [
            'messageBody.required' => 'Tulis pesan terlebih dahulu.',
        ]);

        if ($this->kolId === '') {
            $this->error('Pilih KOL terlebih dahulu.');
            return;
        }

        $kol = Kol::findOrFail($this->kolId);
        $deal = $this->activeRoom !== 'personal'
            ? CampaignKol::where('kol_id', $kol->id)->find($this->activeRoom)
            : null;

        app(KolChatService::class)->sendMessage(
            $kol,
            Auth::user(),
            $this->messageBody,
            $deal,
            'text'
        );

        $this->messageBody = '';
    }

    protected function markSelectedAsRead(): void
    {
        if ($this->kolId === '' || ! Auth::user()) {
            return;
        }

        $kol = Kol::find($this->kolId);
        if ($kol) {
            app(KolChatService::class)->markThreadAsRead($kol, Auth::user(), $this->activeRoom);
        }
    }

    public function render()
    {
        $this->markSelectedAsRead();

        $kols = Kol::query()
            ->with(['user', 'socials'])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q->whereNull('read_at')
                    ->whereHas('sender', fn ($sq) => $sq->where('role', 'kol')),
            ])
            ->when($this->search !== '', function ($q) {
                $term = '%' . mb_strtolower(trim($this->search)) . '%';
                $q->whereRaw('LOWER(name) LIKE ?', [$term]);
            })
            ->get();

        $latestMessagesByKol = $kols->isNotEmpty()
            ? KolMessage::with('sender')
                ->whereIn('kol_id', $kols->pluck('id'))
                ->orderByDesc('created_at')
                ->get()
                ->unique('kol_id')
                ->keyBy('kol_id')
            : collect();

        $kols = $kols->map(function (Kol $kol) use ($latestMessagesByKol) {
            $kol->setRelation('latestMessage', $latestMessagesByKol->get($kol->id));
            return $kol;
        })->sort(function (Kol $a, Kol $b): int {
            $tsA = $a->latestMessage?->created_at?->timestamp ?? 0;
            $tsB = $b->latestMessage?->created_at?->timestamp ?? 0;
            if ($tsA !== $tsB) {
                return $tsB <=> $tsA;
            }

            return strcmp($a->name, $b->name);
        })->values();

        $selectedKol = $this->kolId !== ''
            ? Kol::with(['user', 'socials'])->find($this->kolId)
            : null;

        $kolDeals = collect();
        $messages = collect();
        $waUrl = null;
        $activeDeal = null;
        $roomUnreadCounts = [];

        if ($selectedKol) {
            $kolDeals = CampaignKol::with('campaign')
                ->where('kol_id', $selectedKol->id)
                ->latest()
                ->get();

            if ($this->activeRoom !== 'personal' && ! $kolDeals->contains('id', $this->activeRoom)) {
                $this->activeRoom = 'personal';
            }

            $activeDeal = $this->activeRoom !== 'personal'
                ? $kolDeals->firstWhere('id', $this->activeRoom)
                : null;

            $allSelectedMessages = KolMessage::with(['sender', 'campaignKol.campaign'])
                ->where('kol_id', $selectedKol->id)
                ->orderBy('created_at')
                ->get();

            $roomUnreadCounts['personal'] = $allSelectedMessages
                ->filter(fn (KolMessage $m) => $m->campaign_kol_id === null && $m->read_at === null && ! $m->isFromTeam())
                ->count();

            foreach ($kolDeals as $deal) {
                $roomUnreadCounts[$deal->id] = $allSelectedMessages
                    ->filter(fn (KolMessage $m) => $m->campaign_kol_id === $deal->id && $m->read_at === null && ! $m->isFromTeam())
                    ->count();
            }

            $messages = $this->activeRoom === 'personal'
                ? $allSelectedMessages->whereNull('campaign_kol_id')->values()
                : $allSelectedMessages->where('campaign_kol_id', $this->activeRoom)->values();

            $waUrl = app(KolChatService::class)->whatsappUrl($selectedKol->phone);
        }

        return view('livewire.messages.inbox', [
            'kols' => $kols,
            'selectedKol' => $selectedKol,
            'kolDeals' => $kolDeals,
            'activeDeal' => $activeDeal,
            'roomUnreadCounts' => $roomUnreadCounts,
            'messages' => $messages,
            'waUrl' => $waUrl,
        ])->layout('layouts.app');
    }
}
