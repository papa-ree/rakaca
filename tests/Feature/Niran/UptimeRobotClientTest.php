<?php

namespace Paparee\Rakaca\Tests\Feature\Niran;

use Bale\Niran\Services\UptimeRobotClient;
use Bale\Niran\Support\MonitorStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
});

function niranClient(?string $key = 'kunci-uji'): UptimeRobotClient
{
    return new UptimeRobotClient('https://api.test/v3', $key, 300, 5);
}

it('memakai cache sehingga dua pemanggilan hanya menembak API sekali', function () {
    Http::fake([
        'api.test/*' => Http::response([
            'data' => [[
                'id' => 1,
                'friendlyName' => 'Bale Satu',
                'status' => 'UP',
                'url' => 'https://satu.test',
            ]],
            'nextLink' => null,
        ]),
    ]);

    $client = niranClient();

    expect($client->monitors())->toHaveCount(1)
        ->and($client->monitors())->toHaveCount(1);

    Http::assertSentCount(1);
});

it('mengikuti nextLink sampai halaman terakhir', function () {
    Http::fakeSequence('api.test/*')
        ->push([
            'data' => [['id' => 1, 'friendlyName' => 'Satu', 'status' => 'UP']],
            'nextLink' => 'https://api.test/v3/monitors?cursor=2',
        ])
        ->push([
            'data' => [['id' => 2, 'friendlyName' => 'Dua', 'status' => 'DOWN']],
            'nextLink' => null,
        ]);

    $monitors = niranClient()->monitors();

    expect($monitors)->toHaveCount(2)
        ->and($monitors[1]['status'])->toBe('down');
});

it('mengembalikan cache lama ketika API gagal', function () {
    Cache::put(UptimeRobotClient::CACHE_KEY, [
        ['id' => '9', 'name' => 'Lama', 'url' => null, 'status' => 'up', 'label' => 'Operasional', 'since' => null],
    ], 300);

    Http::fake(['api.test/*' => Http::response('boom', 500)]);

    expect(niranClient()->refresh())->toHaveCount(1)
        ->and(niranClient()->refresh()[0]['name'])->toBe('Lama');
});

it('tidak menyentuh jaringan saat kunci API kosong', function () {
    Http::fake();

    expect(niranClient(null)->monitors())->toBe([]);

    Http::assertNothingSent();
});

it('menormalkan status v3 dan v2', function () {
    expect(MonitorStatus::fromRaw('UP'))->toBe(MonitorStatus::Up)
        ->and(MonitorStatus::fromRaw('LOOKS_DOWN'))->toBe(MonitorStatus::Down)
        ->and(MonitorStatus::fromRaw('PAUSED'))->toBe(MonitorStatus::Paused)
        ->and(MonitorStatus::fromRaw(2))->toBe(MonitorStatus::Up)
        ->and(MonitorStatus::fromRaw(9))->toBe(MonitorStatus::Down)
        ->and(MonitorStatus::fromRaw(0))->toBe(MonitorStatus::Paused);
});

it('membaca insiden downtime satu kali lalu memakai cache', function () {
    Http::fake([
        'api.test/*' => Http::response([
            'data' => [[
                'id' => 'ins-1',
                'monitor' => ['id' => 7, 'friendlyName' => 'Bale Satu'],
                'startedAt' => '2026-12-06T10:00:00Z',
                'resolvedAt' => '2026-12-06T10:04:00Z',
                'duration' => 240,
                'reason' => 'Timeout',
            ]],
            'nextLink' => null,
        ]),
    ]);

    $client = niranClient();
    $incidents = $client->incidents();

    expect($incidents)->toHaveCount(1)
        ->and($incidents[0]['monitor'])->toBe('7')
        ->and($incidents[0]['reason'])->toBe('Timeout')
        ->and($client->incidents())->toHaveCount(1);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'incidents')
        && str_contains($request->url(), 'type=Downtime'));
});

it('mengembalikan array kosong ketika ringkasan harian gagal', function () {
    Http::fake(['api.test/*' => Http::response('boom', 500)]);

    expect(niranClient()->dayStats())->toBe([]);
});

it('menormalkan overallUptime rasio menjadi persen', function () {
    Http::fake(['api.test/*' => Http::response(['overallUptime' => 0.9998])]);

    expect(niranClient()->dayStats()['overallUptime'])->toEqualWithDelta(99.98, 0.001);
});

it('membiarkan overallUptime yang sudah dalam persen', function () {
    Http::fake(['api.test/*' => Http::response(['overallUptime' => 99.98])]);

    expect(niranClient()->dayStats()['overallUptime'])->toBe(99.98);
});
