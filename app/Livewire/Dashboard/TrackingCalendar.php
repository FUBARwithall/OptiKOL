<?php

namespace App\Livewire\Dashboard;

use App\Models\Campaign;
use App\Models\CampaignTask;
use App\Models\Content;
use Carbon\Carbon;
use Livewire\Component;

class TrackingCalendar extends Component
{
    public int $currentYear;
    public int $currentMonth;
    public string $selectedDate;
    public string $typeFilter = 'all';

    public function mount(): void
    {
        $now = now();
        $this->currentYear = (int) $now->year;
        $this->currentMonth = (int) $now->month;
        $this->selectedDate = $now->toDateString();
    }

    public function previousMonth(): void
    {
        $target = Carbon::create($this->currentYear, $this->currentMonth, 1)->subMonth();
        $this->currentYear = (int) $target->year;
        $this->currentMonth = (int) $target->month;
        $this->selectedDate = $this->resolveDefaultSelectedDate($target);
    }

    public function nextMonth(): void
    {
        $target = Carbon::create($this->currentYear, $this->currentMonth, 1)->addMonth();
        $this->currentYear = (int) $target->year;
        $this->currentMonth = (int) $target->month;
        $this->selectedDate = $this->resolveDefaultSelectedDate($target);
    }

    public function goToToday(): void
    {
        $now = now();
        $this->currentYear = (int) $now->year;
        $this->currentMonth = (int) $now->month;
        $this->selectedDate = $now->toDateString();
    }

    public function selectDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->selectedDate = $date;
        }
    }

    public function setTypeFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'campaign', 'planned', 'scrape', 'published'], true)) {
            $this->typeFilter = $filter;
        }
    }

    protected function resolveDefaultSelectedDate(Carbon $monthStart): string
    {
        $today = now();
        if ($monthStart->year === $today->year && $monthStart->month === $today->month) {
            return $today->toDateString();
        }

        return $monthStart->toDateString();
    }

    public function render()
    {
        $monthStart = Carbon::create($this->currentYear, $this->currentMonth, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $startStr = $gridStart->toDateString();
        $endStr = $gridEnd->toDateString();
        $monthStartStr = $monthStart->toDateString();
        $monthEndStr = $monthEnd->toDateString();
        $todayStr = now()->toDateString();

        // Campaigns overlapping the visible calendar grid
        $campaigns = Campaign::query()
            ->whereNotNull('start_date')
            ->where('start_date', '<=', $endStr)
            ->where(function ($q) use ($startStr) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $startStr);
            })
            ->orderBy('start_date')
            ->get(['id', 'name', 'status', 'start_date', 'end_date']);

        $contents = Content::query()
            ->with(['campaignKol.kol:id,name', 'campaignKol.campaign:id,name'])
            ->where(function ($q) use ($startStr, $endStr) {
                $q->whereBetween('published_at', [$startStr, $endStr])
                    ->orWhereBetween('scrape_due_at', [$startStr, $endStr]);
            })
            ->get(['id', 'campaign_kol_id', 'platform', 'content_url', 'published_at', 'scrape_due_at', 'scrape_status']);

        $plannedTasks = CampaignTask::query()
            ->with(['campaignKol.kol:id,name', 'campaignKol.campaign:id,name'])
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [$startStr, $endStr])
            ->whereNotIn('status', ['published', 'completed', 'cancelled'])
            ->get(['id', 'campaign_kol_id', 'task_number', 'title', 'platform', 'due_date', 'status']);

        $pointEventsByDate = [];
        $monthCounts = [
            'campaign' => 0,
            'planned' => 0,
            'scrape' => 0,
            'published' => 0,
        ];

        foreach ($campaigns as $c) {
            $cStart = $c->start_date->toDateString();
            $cEnd = ($c->end_date ?? $c->start_date)->toDateString();
            if ($cStart <= $monthEndStr && $cEnd >= $monthStartStr) {
                $monthCounts['campaign']++;
            }
        }

        foreach ($contents as $content) {
            $kolName = $content->campaignKol?->kol?->name ?? 'Kreator';
            $campName = $content->campaignKol?->campaign?->name ?? 'Kampanye Torch';
            $platform = strtoupper($content->platform);
            $trackerUrl = route('videos.tracker');

            if ($content->published_at) {
                $dateStr = $content->published_at->toDateString();
                if ($dateStr >= $startStr && $dateStr <= $endStr) {
                    if ($dateStr >= $monthStartStr && $dateStr <= $monthEndStr) {
                        $monthCounts['published']++;
                    }
                    $pointEventsByDate[$dateStr][] = [
                        'type' => 'published',
                        'glyph' => '●',
                        'short' => 'Live: ' . $kolName,
                        'title' => "{$kolName} — {$campName}",
                        'meta' => "{$platform} · Konten Tayang",
                        'tone' => 'blue',
                        'url' => $trackerUrl,
                        'external_url' => $content->content_url,
                    ];
                }
            }

            if ($content->scrape_due_at) {
                $dateStr = $content->scrape_due_at->toDateString();
                if ($dateStr >= $startStr && $dateStr <= $endStr) {
                    if ($dateStr >= $monthStartStr && $dateStr <= $monthEndStr) {
                        $monthCounts['scrape']++;
                    }
                    $isDone = $content->scrape_status === 'completed';
                    $pointEventsByDate[$dateStr][] = [
                        'type' => 'scrape',
                        'glyph' => $isDone ? '✓' : '!',
                        'short' => 'H+7: ' . $kolName,
                        'title' => "{$kolName} — {$campName}",
                        'meta' => "{$platform} · Scrape H+7 (" . strtoupper($content->scrape_status) . ')',
                        'tone' => $isDone ? 'emerald' : 'amber',
                        'url' => $trackerUrl,
                        'external_url' => null,
                    ];
                }
            }
        }

        foreach ($plannedTasks as $task) {
            $dateStr = $task->due_date->toDateString();
            if ($dateStr >= $monthStartStr && $dateStr <= $monthEndStr) {
                $monthCounts['planned']++;
            }
            $kolName = $task->campaignKol?->kol?->name ?? 'Kreator';
            $campName = $task->campaignKol?->campaign?->name ?? 'Kampanye Torch';
            $platform = strtoupper($task->platform);
            $isOverdue = $dateStr < $todayStr;

            $pointEventsByDate[$dateStr][] = [
                'type' => 'planned',
                'glyph' => $isOverdue ? '!' : '○',
                'short' => "VT #{$task->task_number}: " . $kolName,
                'title' => "{$kolName} — {$campName}",
                'meta' => "{$platform} · {$task->title} (" . ($isOverdue ? 'Melewati Target' : 'Target Posting') . ')',
                'tone' => $isOverdue ? 'amber' : 'blue',
                'url' => route('campaigns.pipeline', ['campaignId' => $task->campaignKol?->campaign_id]),
                'external_url' => null,
            ];
        }

        // Build week rows with spanning campaign bars
        $weeks = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $weekStart = $cursor->copy();
            $weekEnd = $cursor->copy()->addDays(6);
            $weekStartStr = $weekStart->toDateString();
            $weekEndStr = $weekEnd->toDateString();

            $weekDays = [];
            for ($i = 0; $i < 7; $i++) {
                $d = $weekStart->copy()->addDays($i);
                $dStr = $d->toDateString();
                $dayPoints = $pointEventsByDate[$dStr] ?? [];
                if ($this->typeFilter === 'campaign') {
                    $dayPoints = [];
                } elseif (in_array($this->typeFilter, ['planned', 'scrape', 'published'], true)) {
                    $dayPoints = array_values(array_filter($dayPoints, fn ($e) => $e['type'] === $this->typeFilter));
                }

                $weekDays[] = [
                    'date' => $dStr,
                    'day' => $d->day,
                    'inMonth' => $d->month === $this->currentMonth,
                    'isToday' => $dStr === $todayStr,
                    'isSelected' => $dStr === $this->selectedDate,
                    'events' => $dayPoints,
                ];
            }

            $spanningBars = [];
            if (in_array($this->typeFilter, ['all', 'campaign'], true)) {
                foreach ($campaigns as $campaign) {
                    $cStart = $campaign->start_date->toDateString();
                    $cEnd = ($campaign->end_date ?? $campaign->start_date)->toDateString();

                    if ($cStart <= $weekEndStr && $cEnd >= $weekStartStr) {
                        $clampedStart = $cStart > $weekStartStr ? Carbon::parse($cStart) : $weekStart;
                        $clampedEnd = $cEnd < $weekEndStr ? Carbon::parse($cEnd) : $weekEnd;

                        $colStart = (int) $weekStart->diffInDays($clampedStart) + 1;
                        $colSpan = (int) $clampedStart->diffInDays($clampedEnd) + 1;

                        $spanningBars[] = [
                            'id' => $campaign->id,
                            'name' => $campaign->name,
                            'status' => $campaign->status,
                            'colStart' => $colStart,
                            'colSpan' => $colSpan,
                            'isStart' => $cStart >= $weekStartStr,
                            'isEnd' => $cEnd <= $weekEndStr,
                            'focusDate' => $clampedStart->toDateString(),
                        ];
                    }
                }
            }

            $weeks[] = [
                'days' => $weekDays,
                'bars' => array_slice($spanningBars, 0, 3),
                'hiddenBarsCount' => max(0, count($spanningBars) - 3),
            ];

            $cursor->addDays(7);
        }

        // Selected date agenda: active campaigns spanning selectedDate + point events on selectedDate
        $selectedCampaigns = [];
        if (in_array($this->typeFilter, ['all', 'campaign'], true)) {
            $selectedCarbon = Carbon::parse($this->selectedDate);
            foreach ($campaigns as $campaign) {
                $cStart = $campaign->start_date->toDateString();
                $cEnd = ($campaign->end_date ?? $campaign->start_date)->toDateString();
                if ($this->selectedDate >= $cStart && $this->selectedDate <= $cEnd) {
                    $totalDays = max(1, (int) Carbon::parse($cStart)->diffInDays(Carbon::parse($cEnd)) + 1);
                    $dayIndex = (int) Carbon::parse($cStart)->diffInDays($selectedCarbon) + 1;

                    $selectedCampaigns[] = [
                        'type' => 'campaign',
                        'glyph' => $this->selectedDate === $cStart ? '▶' : ($this->selectedDate === $cEnd ? '■' : '—'),
                        'title' => $campaign->name,
                        'meta' => strtoupper($campaign->status) . " · Hari ke-{$dayIndex} dari {$totalDays}",
                        'period' => Carbon::parse($cStart)->format('d M') . ' – ' . Carbon::parse($cEnd)->format('d M Y'),
                        'tone' => $campaign->status === 'active' ? 'slate' : 'emerald',
                        'url' => route('campaigns.pipeline', ['campaignId' => $campaign->id]),
                        'external_url' => null,
                    ];
                }
            }
        }

        $selectedPointEvents = $pointEventsByDate[$this->selectedDate] ?? [];
        if ($this->typeFilter === 'campaign') {
            $selectedPointEvents = [];
        } elseif (in_array($this->typeFilter, ['scrape', 'published'], true)) {
            $selectedPointEvents = array_values(array_filter($selectedPointEvents, fn ($e) => $e['type'] === $this->typeFilter));
        }

        $selectedEvents = array_merge($selectedCampaigns, $selectedPointEvents);
        $selectedDateLabel = Carbon::parse($this->selectedDate)->translatedFormat('d F Y');

        // Upcoming point events + campaign deadlines in active month
        $upcomingEvents = [];
        foreach ($pointEventsByDate as $dateStr => $events) {
            if ($dateStr >= $todayStr && $dateStr >= $monthStartStr && $dateStr <= $monthEndStr) {
                foreach ($events as $ev) {
                    if ($this->typeFilter === 'all' || $this->typeFilter === $ev['type']) {
                        $upcomingEvents[] = array_merge($ev, [
                            'date' => $dateStr,
                            'date_label' => Carbon::parse($dateStr)->translatedFormat('d M'),
                        ]);
                    }
                }
            }
        }
        if (in_array($this->typeFilter, ['all', 'campaign'], true)) {
            foreach ($campaigns as $campaign) {
                $cEnd = ($campaign->end_date ?? $campaign->start_date)->toDateString();
                if ($cEnd >= $todayStr && $cEnd >= $monthStartStr && $cEnd <= $monthEndStr) {
                    $upcomingEvents[] = [
                        'type' => 'campaign',
                        'short' => 'Deadline: ' . $campaign->name,
                        'meta' => 'Batas Akhir Kampanye · ' . strtoupper($campaign->status),
                        'date' => $cEnd,
                        'date_label' => Carbon::parse($cEnd)->translatedFormat('d M'),
                    ];
                }
            }
        }
        usort($upcomingEvents, fn ($a, $b) => strcmp($a['date'], $b['date']));
        $upcomingEvents = array_slice($upcomingEvents, 0, 4);

        return view('livewire.dashboard.tracking-calendar', [
            'monthLabel' => $monthStart->translatedFormat('F Y'),
            'weeks' => $weeks,
            'selectedEvents' => $selectedEvents,
            'selectedDateLabel' => $selectedDateLabel,
            'monthCounts' => $monthCounts,
            'upcomingEvents' => $upcomingEvents,
        ]);
    }
}
