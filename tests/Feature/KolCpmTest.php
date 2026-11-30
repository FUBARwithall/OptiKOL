<?php

use App\Models\Kol;

test('torch tiering correctly classifies follower counts', function () {
    expect(Kol::determineTier(5000))->toBe('nano')
        ->and(Kol::determineTier(25000))->toBe('micro_b')
        ->and(Kol::determineTier(75000))->toBe('micro_a')
        ->and(Kol::determineTier(150000))->toBe('middle_b')
        ->and(Kol::determineTier(350000))->toBe('middle_a')
        ->and(Kol::determineTier(750000))->toBe('macro_b')
        ->and(Kol::determineTier(1000000))->toBe('macro_a')
        ->and(Kol::determineTier(2000000))->toBe('mega')
        ->and(Kol::determineTier(2000001))->toBe('super_mega');
});

test('torch cpm status matches authentic company thresholds', function () {
    // < 10.000 => worth_it
    expect(Kol::determineCpmStatus(8500))->toBe('worth_it')
        // 10.000 - 15.999 => bagus
        ->and(Kol::determineCpmStatus(12000))->toBe('bagus')
        // 16.000 - 29.999 => ok
        ->and(Kol::determineCpmStatus(22000))->toBe('ok')
        // 30.000 - 44.999 => perlu_diperbaiki
        ->and(Kol::determineCpmStatus(35000))->toBe('perlu_diperbaiki')
        // >= 45.000 => gagal
        ->and(Kol::determineCpmStatus(50000))->toBe('gagal');
});
