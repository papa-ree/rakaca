<?php

namespace Paparee\Rakaca\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Ringkasan trafik gateway dan pemblokiran dari Prometheus.
 *
 * Query-nya tetap (tidak menerima input pengguna) dan di-cache, supaya membuka
 * dashboard tidak memanggil lima query setiap kali.
 */
class PrometheusClient
{
    private const CACHE_KEY = 'rakaca:edge:snapshot:v1';

    /**
     * @return array{configured: bool, available: bool, data: ?array<string, mixed>}
     */
    public function edge(): array
    {
        if (! $this->configured()) {
            return ['configured' => false, 'available' => false, 'data' => null];
        }

        $cached = Cache::remember(
            self::CACHE_KEY,
            (int) config('rakaca.prometheus.cache_ttl', 60),
            function (): array {
                try {
                    return ['available' => true, 'data' => $this->fetch()];
                } catch (\Throwable $e) {
                    report($e);

                    // Kegagalan tetap di-cache: tanpa ini setiap muat halaman menunggu timeout.
                    return ['available' => false, 'data' => null];
                }
            },
        );

        return ['configured' => true] + $cached;
    }

    public function configured(): bool
    {
        return filled(config('rakaca.prometheus.url'));
    }

    /**
     * @return array<string, mixed>
     */
    private function fetch(): array
    {
        return [
            'rps' => $this->scalar('sum(rate(traefik_entrypoint_requests_total[5m]))'),
            'error_rate' => $this->scalar('sum(rate(traefik_entrypoint_requests_total{code=~"5.."}[5m])) / sum(rate(traefik_entrypoint_requests_total[5m]))'),
            'p95' => $this->scalar('histogram_quantile(0.95, sum by (le) (rate(traefik_entrypoint_request_duration_seconds_bucket[5m])))'),
            'bans' => (int) round($this->scalar('sum(cs_active_decisions)') ?? 0),
            'threats' => $this->threats(),
            'at' => now()->toIso8601String(),
        ];
    }

    /**
     * Scenario dengan alert terbanyak. Nama scenario dipotong namespace-nya.
     *
     * @return array<int, array{label: string, count: int}>
     */
    private function threats(): array
    {
        $rows = $this->query('sum by (reason) (cs_alerts)')['data']['result'] ?? [];
        $threats = [];

        foreach ($rows as $row) {
            $count = (int) ($row['value'][1] ?? 0);

            if ($count <= 0) {
                continue;
            }

            $threats[] = [
                'label' => Str::headline(Str::afterLast((string) ($row['metric']['reason'] ?? ''), '/')),
                'count' => $count,
            ];
        }

        usort($threats, fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return array_slice($threats, 0, 3);
    }

    private function scalar(string $expression): ?float
    {
        $value = $this->query($expression)['data']['result'][0]['value'][1] ?? null;

        // Prometheus mengirim "NaN"/"+Inf" saat pembagi nol (server sepi).
        return is_string($value) && is_numeric($value) ? (float) $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function query(string $expression): array
    {
        return Http::acceptJson()
            ->timeout((int) config('rakaca.prometheus.timeout', 5))
            ->get(rtrim((string) config('rakaca.prometheus.url'), '/').'/api/v1/query', [
                'query' => $expression,
            ])
            ->throw()
            ->json() ?? [];
    }
}
