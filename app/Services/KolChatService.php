<?php

namespace App\Services;

use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\KolMessage;
use App\Models\User;

class KolChatService
{
    public const TEAM_ROLES = ['admin', 'kol_specialist'];

    public function sendMessage(
        Kol $kol,
        User $sender,
        string $body,
        ?CampaignKol $deal = null,
        string $type = 'text',
    ): KolMessage {
        $campaignKolId = ($deal && $deal->kol_id === $kol->id) ? $deal->id : null;

        return KolMessage::create([
            'kol_id' => $kol->id,
            'sender_id' => $sender->id,
            'campaign_kol_id' => $campaignKolId,
            'message_type' => $type,
            'body' => trim($body),
        ]);
    }

    /**
     * Mark unread messages sent by the opposite side as read.
     *
     * @param  string|null  $room  'personal' for personal chat (campaign_kol_id IS NULL),
     *                             a campaign_kol UUID for a specific campaign room,
     *                             or null to mark all rooms for the KOL.
     */
    public function markThreadAsRead(Kol $kol, User $viewer, ?string $room = null): int
    {
        $viewerIsTeam = in_array($viewer->role, self::TEAM_ROLES, true);

        return KolMessage::where('kol_id', $kol->id)
            ->whereNull('read_at')
            ->when($room === 'personal', fn ($q) => $q->whereNull('campaign_kol_id'))
            ->when($room !== null && $room !== 'personal', fn ($q) => $q->where('campaign_kol_id', $room))
            ->whereHas('sender', function ($q) use ($viewerIsTeam) {
                if ($viewerIsTeam) {
                    $q->where('role', 'kol');
                } else {
                    $q->whereIn('role', self::TEAM_ROLES);
                }
            })
            ->update(['read_at' => now()]);
    }

    /**
     * Count total unread messages sent by KOLs across all threads (for Admin/Specialist sidebar).
     */
    public function unreadCountForTeam(): int
    {
        return KolMessage::whereNull('read_at')
            ->whereHas('sender', fn ($q) => $q->where('role', 'kol'))
            ->count();
    }

    /**
     * Count unread messages sent by Team for a specific KOL (for Creator Portal sidebar).
     */
    public function unreadCountForKol(?Kol $kol): int
    {
        if (! $kol) {
            return 0;
        }

        return KolMessage::where('kol_id', $kol->id)
            ->whereNull('read_at')
            ->whereHas('sender', fn ($q) => $q->whereIn('role', self::TEAM_ROLES))
            ->count();
    }

    /**
     * Normalize Indonesian phone number into international digits format (628xxx).
     */
    public function formatPhone(?string $phone): string
    {
        $digits = preg_replace('/[^\d]/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Build a wa.me quick-open URL for direct WhatsApp Web communication.
     */
    public function whatsappUrl(?string $phone, string $prefill = ''): ?string
    {
        $digits = $this->formatPhone($phone);
        if ($digits === '') {
            return null;
        }

        return $prefill !== ''
            ? "https://wa.me/{$digits}?text=" . rawurlencode($prefill)
            : "https://wa.me/{$digits}";
    }
}
