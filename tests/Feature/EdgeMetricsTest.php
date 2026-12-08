<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Paparee\Rakaca\Services\PrometheusClient;

beforeEach(function () {
    Cache::flush();
    config(['rakaca.prometheus.url' => 'http://prometheus:9090']);
});

function rakacaFakePrometheus(string $value = '12.5'): void
{
    Http::fake(function ($request) use ($value) {
        $url = urldecode($request->url());

        $result = match (true) {
            str_contains($url, 'cs_alerts') => [
                ['metric' => ['reason' => 'crowdsecurity/http-probing'], 'value' => [0, '9']],
                ['metric' => ['reason' => 'crowdsecurity/http-bad-user-agent'], 'value' => [0, '4']],
                ['metric' => ['reason' => 'custom/low'], 'value' => [0, '0']],
            ],
            str_contains($url, 'cs_active_decisions') => [['metric' => [], 'value' => [0, '7']]],
            str_contains($url, 'code=~') => [['metric' => [], 'value' => [0, '0.05']]],
            str_contains($url, 'histogram_quantile') => [['metric' => [], 'value' => [0, '0.42']]],
            default => [['metric' => [], 'value' => [0, $value]]],
        };

        return Http::response(['status' => 'success', 'data' => ['resultType' => 'vector', 'result' => $result]]);
    });
}

it('memetakan angka trafik dan nama ancaman tanpa namespace', function () {
    rakacaFakePrometheus();

    $edge = app(PrometheusClient::class)->edge();

    expect($edge['configured'])->toBeTrue()
        ->and($edge['available'])->toBeTrue()
        ->and($edge['data']['rps'])->toBe(12.5)
        ->and($edge['data']['error_rate'])->toBe(0.05)
        ->and($edge['data']['p95'])->toBe(0.42)
        ->and($edge['data']['bans'])->toBe(7)
        ->and($edge['data']['threats'])->toHaveCount(2)
        ->and($edge['data']['threats'][0])->toBe(['label' => 'Http Probing', 'count' => 9]);
});

it('tidak memanggil apa pun saat belum dikonfigurasi', function () {
    config(['rakaca.prometheus.url' => null]);

    $edge = app(PrometheusClient::class)->edge();

    expect($edge)->toBe(['configured' => false, 'available' => false, 'data' => null]);
    Http::assertNothingSent();
});

it('mengembalikan data kosong saat sumber tidak dapat dihubungi', function () {
    Http::fake(fn () => Http::response('down', 500));

    $edge = app(PrometheusClient::class)->edge();

    expect($edge['configured'])->toBeTrue()
        ->and($edge['available'])->toBeFalse()
        ->and($edge['data'])->toBeNull();
});

it('menganggap NaN sebagai nilai kosong', function () {
    rakacaFakePrometheus('NaN');

    $edge = app(PrometheusClient::class)->edge();

    expect($edge['data']['rps'])->toBeNull();
});
