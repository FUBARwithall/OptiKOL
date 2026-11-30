<?php

namespace App\Livewire\Kols;

use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\KolSocialContent;
use Livewire\Component;

class Calculator extends Component
{
    public float $rateCard = 1500000;
    public array $views = [
        35000, 42000, 39000, 50000, 41000,
        38000, 37000, 45000, 36000, 40000,
    ];

    // Optional quick save fields
    public string $kolName = '';
    public string $platform = 'tiktok';
    public string $profileUrl = '';
    public int $followers = 50000;

    public function getAvgViewsProperty(): float
    {
        $filtered = array_filter($this->views, fn($v) => is_numeric($v) && $v > 0);
        if (empty($filtered)) {
            return 0;
        }

        return round(array_sum($filtered) / count($filtered), 2);
    }

    public function getMedianViewsProperty(): float
    {
        $filtered = array_filter($this->views, fn($v) => is_numeric($v) && $v > 0);
        if (empty($filtered)) {
            return 0;
        }

        sort($filtered);
        $count = count($filtered);
        $middle = floor($count / 2);

        if ($count % 2 === 0) {
            return round(($filtered[$middle - 1] + $filtered[$middle]) / 2, 2);
        }

        return round($filtered[$middle], 2);
    }

    public function getCpmProperty(): float
    {
        $avg = $this->avgViews;
        if ($avg <= 0 || $this->rateCard <= 0) {
            return 0;
        }

        return round(($this->rateCard / $avg) * 1000, 2);
    }

    public function getCpmStatusProperty(): ?string
    {
        $cpm = $this->cpm;
        if ($cpm <= 0) {
            return null;
        }

        return Kol::determineCpmStatus($cpm);
    }

    public function saveToDatabase(): void
    {
        $this->validate([
            'kolName' => 'required|string|max:255',
            'profileUrl' => 'required|url',
            'followers' => 'required|integer|min:0',
        ]);

        $kol = Kol::create([
            'name' => $this->kolName,
            'follower_count' => $this->followers,
            'rate_card' => $this->rateCard,
            'cpv_calculated' => $this->rateCard > 0 && $this->avgViews > 0 ? round($this->rateCard / $this->avgViews, 4) : 0,
            'cpm_calculated' => $this->cpm,
            'aggregate_avg_views' => $this->avgViews,
            'cpm_status' => $this->cpmStatus,
            'tier' => Kol::determineTier($this->followers),
        ]);

        $social = KolSocial::create([
            'kol_id' => $kol->id,
            'platform' => $this->platform,
            'profile_url' => $this->profileUrl,
            'avg_views' => $this->avgViews,
            'median_views' => $this->medianViews,
            'cpm_calculated' => $this->cpm,
            'median_cpm_calculated' => $this->rateCard > 0 && $this->medianViews > 0 ? round(($this->rateCard / $this->medianViews) * 1000, 2) : null,
            'raw_video_data' => $this->views,
        ]);

        foreach (array_values($this->views) as $index => $views) {
            KolSocialContent::create([
                'kol_social_id' => $social->id,
                'sample_rank' => $index + 1,
                'views' => (int) $views,
            ]);
        }

        $this->reset(['kolName', 'profileUrl']);
        session()->flash('success', 'KOL berhasil disimpan ke database dengan hasil kalkulasi CPM!');
    }

    public function render()
    {
        return view('livewire.kols.calculator')->layout('layouts.app');
    }
}
