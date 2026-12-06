<?php

namespace Paparee\Rakaca\Tests\Feature\Niran;

use Bale\Niran\Support\UptimeTimeline;
use Illuminate\Support\Carbon;

function timelineNow(): Carbon
{
    return Carbon::parse('2026-12-06 12:34:00');
}

it('mengisi 24 sel tanpa insiden sebagai operasional', function () {
    $hours = UptimeTimeline::hours([], timelineNow());

    expect($hours)->toHaveCount(24)
        ->and(array_unique(array_column($hours, 'state')))->toBe(['up'])
        ->and(array_sum(array_column($hours, 'down')))->toBe(0)
        ->and($hours[23]['at']->format('Y-m-d H:i'))->toBe('2026-12-06 12:00')
        ->and($hours[0]['at']->format('Y-m-d H:i'))->toBe('2026-12-05 13:00');
});

it('menghitung insiden di tengah jendela sebagai sel sebagian', function () {
    $hours = UptimeTimeline::hours([[
        'started_at' => '2026-12-06 10:05:00',
        'resolved_at' => '2026-12-06 10:35:00',
        'reason' => 'Timeout',
    ]], timelineNow());

    $ten = collect($hours)->firstWhere(fn (array $hour): bool => $hour['at']->format('H:i') === '10:00');

    expect($ten['down'])->toBe(1800)
        ->and($ten['state'])->toBe('partial')
        ->and($ten['reason'])->toBe('Timeout')
        ->and(array_sum(array_column($hours, 'down')))->toBe(1800);
});

it('memotong insiden yang dimulai sebelum jendela', function () {
    $hours = UptimeTimeline::hours([[
        'started_at' => '2026-12-05 06:34:00',
        'resolved_at' => '2026-12-05 16:34:00',
        'reason' => '5xx',
    ]], timelineNow());

    $states = array_column($hours, 'state');

    expect($hours[0]['down'])->toBe(3600)
        ->and($hours[0]['state'])->toBe('down')
        ->and($hours[3]['down'])->toBe(2040)
        ->and(array_sum(array_column($hours, 'down')))->toBe((3 * 3600) + 2040)
        ->and($states[5])->toBe('up');
});

it('menghitung insiden yang belum selesai sampai sekarang', function () {
    $hours = UptimeTimeline::hours([[
        'started_at' => '2026-12-06 12:14:00',
        'resolved_at' => null,
        'reason' => 'Timeout',
    ]], timelineNow());

    expect($hours[23]['down'])->toBe(1200)
        ->and($hours[23]['state'])->toBe('partial');
});

it('memformat durasi dalam jam, menit, dan detik', function () {
    expect(UptimeTimeline::duration(0))->toBe('—')
        ->and(UptimeTimeline::duration(45))->toBe('45s')
        ->and(UptimeTimeline::duration(432))->toBe('7m 12s')
        ->and(UptimeTimeline::duration(3900))->toBe('1j 05m');
});

it('menghitung total detik mati per hari untuk tujuh hari terakhir', function () {
    $days = UptimeTimeline::days([[
        'started_at' => '2026-12-06 10:05:00',
        'resolved_at' => '2026-12-06 10:35:00',
        'reason' => 'Timeout',
    ], [
        'started_at' => '2026-12-05 23:40:00',
        'resolved_at' => '2026-12-06 00:20:00',
        'reason' => '5xx',
    ]], timelineNow());

    $byDate = collect($days)->mapWithKeys(fn (array $day): array => [$day['at']->toDateString() => $day['down']]);

    expect($days)->toHaveCount(7)
        ->and($days[6]['at']->toDateString())->toBe('2026-12-06')
        ->and($days[0]['at']->toDateString())->toBe('2026-11-30')
        ->and($byDate['2026-12-06'])->toBe(1800 + 1200)
        ->and($byDate['2026-12-05'])->toBe(1200);
});

it('mengembalikan tujuh hari kosong saat tidak ada insiden', function () {
    $days = UptimeTimeline::days([], timelineNow());

    expect($days)->toHaveCount(7)
        ->and(array_sum(array_column($days, 'down')))->toBe(0);
});
