<?php

use App\Livewire\Videos\ReviewIndex;
use App\Models\CampaignTask;
use App\Services\WahaService;

test('waha service normalizes indonesian numbers and chat ids', function () {
    $waha = new WahaService();

    expect($waha->formatPhone('0812-3456-7890'))->toBe('6281234567890')
        ->and($waha->formatPhone('+62 812 3456 7890'))->toBe('6281234567890')
        ->and($waha->toChatId('081234567890'))->toBe('6281234567890@c.us')
        ->and($waha->generateWaMeLink('081234567890', 'Halo Kak'))->toContain('https://wa.me/6281234567890?text=Halo%20Kak');
});

test('campaign task filters content types strictly per platform', function () {
    $tiktok = CampaignTask::contentTypesForPlatform('tiktok');
    $instagram = CampaignTask::contentTypesForPlatform('instagram');
    $youtube = CampaignTask::contentTypesForPlatform('youtube');

    expect($tiktok)->toHaveKey('tiktok_video')
        ->and($tiktok)->not->toHaveKey('reels')
        ->and($tiktok)->not->toHaveKey('youtube_shorts');

    expect($instagram)->toHaveKey('reels')
        ->and($instagram)->not->toHaveKey('tiktok_video')
        ->and($instagram)->not->toHaveKey('youtube_shorts');

    expect($youtube)->toHaveKey('youtube_shorts')
        ->and($youtube)->not->toHaveKey('tiktok_video')
        ->and($youtube)->not->toHaveKey('reels');
});

test('video review embed resolver detects drive, youtube, loom, and direct video urls', function () {
    $drive = ReviewIndex::resolveEmbedConfig('https://drive.google.com/file/d/1AbCdEfGhIjK/view?usp=sharing');
    $yt = ReviewIndex::resolveEmbedConfig('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    $loom = ReviewIndex::resolveEmbedConfig('https://www.loom.com/share/abcdef123456');
    $mp4 = ReviewIndex::resolveEmbedConfig('https://cdn.example.com/video.mp4');
    $other = ReviewIndex::resolveEmbedConfig('https://example.com/some-page');

    expect($drive['type'])->toBe('iframe')
        ->and($drive['src'])->toBe('https://drive.google.com/file/d/1AbCdEfGhIjK/preview')
        ->and($yt['type'])->toBe('iframe')
        ->and($yt['src'])->toBe('https://www.youtube.com/embed/dQw4w9WgXcQ')
        ->and($loom['type'])->toBe('iframe')
        ->and($loom['src'])->toBe('https://www.loom.com/embed/abcdef123456')
        ->and($mp4['type'])->toBe('video')
        ->and($other['type'])->toBe('link');
});
