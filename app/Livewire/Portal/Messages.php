<?php

namespace App\Livewire\Portal;

use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\KolMessage;
use App\Services\KolChatService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Mary\Traits\Toast;

class Messages extends Component
{
    use Toast;

    public string $activeRoom = 'personal';
    public string $messageBody = '';

    protected function resolveKol(): ?Kol
    {
        return Auth::user()?->resolveKolProfile();
    }

    public function mount(): void
    {
        $kol = $this->resolveKol();
        if ($kol && Auth::user()) {
            app(KolChatService::class)->markThreadAsRead($kol, Auth::user(), $this->activeRoom);
        }
    }

    public function selectRoom(string $room): void
    {
        $this->activeRoom = $room !== '' ? $room : 'personal';

        $kol = $this->resolveKol();
        if ($kol && Auth::user()) {
            app(KolChatService::class)->markThreadAsRead($kol, Auth::user(), $this->activeRoom);
        }
    }

    public function sendMessage(): void
    {
        $this->validate([
            'messageBody' => ['required', 'string', 'max:4000'],
        ], [
            'messageBody.required' => 'Tulis pesan terlebih dahulu.',
        ]);

        $kol = $this->resolveKol();
        if (! $kol) {
            $this->error('Profil KOL Anda belum tertaut. Silakan hubungi tim admin.');
            return;
        }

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

    public function render()
    {
        $kol = $this->resolveKol();
        $kolDeals = collect();
        $messages = collect();
        $teamParticipants = collect();
        $selectedDeal = null;
        $personalLastMsg = null;
        $roomUnreadCounts = [];

        if ($kol) {
            $kolDeals = CampaignKol::with(['campaign.creator'])
                ->where('kol_id', $kol->id)
                ->latest()
                ->get();

            if ($this->activeRoom !== 'personal' && ! $kolDeals->contains('id', $this->activeRoom)) {
                $this->activeRoom = 'personal';
            }

            if (Auth::user()) {
                app(KolChatService::class)->markThreadAsRead($kol, Auth::user(), $this->activeRoom);
            }

            $allKolMessages = KolMessage::with(['sender', 'campaignKol.campaign'])
                ->where('kol_id', $kol->id)
                ->orderBy('created_at')
                ->get();

            $personalLastMsg = $allKolMessages
                ->whereNull('campaign_kol_id')
                ->sortByDesc('created_at')
                ->first();

            $roomUnreadCounts['personal'] = $allKolMessages
                ->filter(fn (KolMessage $m) => $m->campaign_kol_id === null && $m->read_at === null && $m->isFromTeam())
                ->count();

            $latestByDeal = $allKolMessages
                ->whereNotNull('campaign_kol_id')
                ->sortByDesc('created_at')
                ->unique('campaign_kol_id')
                ->keyBy('campaign_kol_id');

            $kolDeals = $kolDeals->map(function (CampaignKol $deal) use ($latestByDeal, $allKolMessages, &$roomUnreadCounts) {
                $deal->setRelation('latestMessage', $latestByDeal->get($deal->id));
                $roomUnreadCounts[$deal->id] = $allKolMessages
                    ->filter(fn (KolMessage $m) => $m->campaign_kol_id === $deal->id && $m->read_at === null && $m->isFromTeam())
                    ->count();
                return $deal;
            });

            $teamParticipants = $allKolMessages
                ->filter(fn (KolMessage $m) => $m->isFromTeam() && $m->sender)
                ->pluck('sender')
                ->merge($kolDeals->map(fn ($d) => $d->campaign?->creator)->filter())
                ->unique('id')
                ->values();

            $messages = $this->activeRoom === 'personal'
                ? $allKolMessages->whereNull('campaign_kol_id')->values()
                : $allKolMessages->where('campaign_kol_id', $this->activeRoom)->values();

            $selectedDeal = $this->activeRoom !== 'personal'
                ? $kolDeals->firstWhere('id', $this->activeRoom)
                : null;
        }

        return view('livewire.portal.messages', [
            'kol' => $kol,
            'kolDeals' => $kolDeals,
            'messages' => $messages,
            'teamParticipants' => $teamParticipants,
            'selectedDeal' => $selectedDeal,
            'personalLastMsg' => $personalLastMsg,
            'roomUnreadCounts' => $roomUnreadCounts,
        ])->layout('layouts.app');
    }
}
