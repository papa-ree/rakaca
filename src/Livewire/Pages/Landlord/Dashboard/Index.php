<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard;

use Bale\Core\Models\ActivityLog;
use Bale\Niran\Facades\Niran;
use Bale\Niran\Models\NiranMonitor;
use Bale\Niran\Support\UptimeTimeline;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Services\PrometheusClient;

#[Layout('rakaca::layouts.app')]
#[Title('Rakaca | Overview')]
class Index extends Component
{
    public function mount(): void
    {
        if (! auth()->user()?->can('dashboard')) {
            abort(403);
        }
    }

    /** Cache Schema::hasTable per request. */
    private array $tables = [];

    private function has(string $table): bool
    {
        return $this->tables[$table] ??= Schema::hasTable($table);
    }

    private function url(string $name, array $parameters = []): string
    {
        return Route::has($name) ? route($name, $parameters) : '#';
    }

    #[Computed]
    public function counts(): array
    {
        $today = now()->toDateString();
        $reviewStatuses = [SubmissionStatus::SiapDireview->value, SubmissionStatus::Diproses->value];

        return [
            'aduan_pending' => $this->has('frasasti_aduans')
                ? DB::table('frasasti_aduans')->where('status', 'pending')->count()
                : 0,
            'aduan_total' => $this->has('frasasti_aduans')
                ? DB::table('frasasti_aduans')->count()
                : 0,
            'pengajuan_review' => $this->has('rakaca_submissions')
                ? DB::table('rakaca_submissions')->whereNull('deleted_at')->whereIn('status', $reviewStatuses)->count()
                : 0,
            'pengajuan_today' => $this->has('rakaca_submissions')
                ? DB::table('rakaca_submissions')->whereNull('deleted_at')->whereDate('created_at', $today)->count()
                : 0,
            'gupa_blocked_today' => $this->has('gupa_panel_blocked_ips')
                ? DB::table('gupa_panel_blocked_ips')->whereDate('created_at', $today)->count()
                : 0,
            'gupa_requests_today' => $this->has('gupa_panel_request_logs')
                ? DB::table('gupa_panel_request_logs')->whereDate('created_at', $today)->count()
                : 0,
            'srikandi_today' => $this->has('srikandi_naskah')
                ? DB::table('srikandi_naskah')->whereDate('created_at', $today)->count()
                : 0,
            'srikandi_total' => $this->has('srikandi_naskah')
                ? DB::table('srikandi_naskah')->count()
                : 0,
            'nawasara' => $this->has('nawasara_connections') ? DB::table('nawasara_connections')->count() : 0,
            'wara_total' => $this->has('wara_sessions') ? DB::table('wara_sessions')->count() : 0,
            'wara_connected' => $this->has('wara_sessions') ? DB::table('wara_sessions')->where('is_logged_in', true)->count() : 0,
        ];
    }

    /**
     * Monitor yang dipetakan ke tenant. Semua data berasal dari satu cache.
     *
     * @return array{rows: array<int, array<string, mixed>>, fetched_at: ?Carbon, configured: bool, stats: array<string, mixed>}
     */
    #[Computed]
    public function uptime(): array
    {
        $configured = Niran::configured();
        $monitors = $configured ? collect(Niran::monitors())->keyBy('id') : collect();
        $incidents = $configured ? collect(Niran::incidents())->groupBy('monitor') : collect();
        $stats = $configured ? Niran::dayStats() : [];

        // Ringkasan kosong berarti API gagal; jangan gambar strip hijau untuk data yang tidak ada.
        $available = $stats !== [];
        $rows = [];

        if ($this->has('niran_monitors') && $this->has('bale_lists')) {
            $tenants = DB::table('bale_lists')->pluck('name', 'id');

            foreach (NiranMonitor::query()->get() as $mapping) {
                $monitor = $monitors->get((string) $mapping->monitor_id);
                $bars = $available
                    ? UptimeTimeline::hours($incidents->get((string) $mapping->monitor_id, collect())->all())
                    : [];

                $rows[] = [
                    'tenant' => $tenants[$mapping->bale_id] ?? '—',
                    'name' => $monitor['name'] ?? __('Monitor #:id', ['id' => $mapping->monitor_id]),
                    'url' => $monitor['url'] ?? null,
                    'status' => $monitor['status'] ?? 'pending',
                    'label' => $monitor['label'] ?? __('Tidak ditemukan'),
                    'since' => $monitor['since'] ?? null,
                    'bars' => $bars,
                    'down' => array_sum(array_column($bars, 'down')),
                ];
            }
        }

        $rank = fn (string $status): int => match ($status) {
            'down' => 0,
            'pending' => 1,
            'paused' => 2,
            default => 3,
        };

        usort($rows, fn (array $a, array $b): int => $rank($a['status']) <=> $rank($b['status']));

        return [
            'rows' => $rows,
            'fetched_at' => $configured ? Niran::lastFetchedAt() : null,
            'configured' => $configured,
            'stats' => $stats,
        ];
    }

    /**
     * Tujuh area layanan dengan tone yang dipakai view.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function health(): array
    {
        $count = $this->counts;
        $uptime = $this->uptime;
        $down = collect($uptime['rows'])->where('status', 'down')->count();

        $snapshot = $this->has('srikandi_session_snapshots')
            ? DB::table('srikandi_session_snapshots')->latest('started_at')->first()
            : null;
        $srikandiStale = $snapshot === null
            || Carbon::parse($snapshot->finished_at)->lt(now()->subDay());

        return [
            [
                'key' => 'aduan',
                'label' => __('Aduan Warga'),
                'icon' => 'message-square-warning',
                'tone' => $count['aduan_pending'] > 0 ? 'attention' : 'ok',
                'value' => $count['aduan_pending'].' '.__('menunggu'),
                'hint' => trans_choice('{0} Tidak ada aduan|[1,*] Dari :count aduan', $count['aduan_total'], ['count' => $count['aduan_total']]),
                'url' => $this->url('frasasti.aduan-masuk.index'),
            ],
            [
                'key' => 'pengajuan',
                'label' => __('Pengajuan Layanan'),
                'icon' => 'inbox',
                'tone' => $count['pengajuan_review'] > 0 ? 'attention' : 'ok',
                'value' => $count['pengajuan_review'].' '.__('perlu review'),
                'hint' => __(':count masuk hari ini', ['count' => $count['pengajuan_today']]),
                'url' => $this->url('rakaca.landlord.submission.index'),
            ],
            [
                'key' => 'uptime',
                'label' => __('Uptime Tenant'),
                'icon' => 'activity',
                'tone' => $down > 0 ? 'down' : ($uptime['rows'] === [] ? 'unknown' : 'ok'),
                'value' => $down > 0 ? $down.' '.__('gangguan') : __('Operasional'),
                'hint' => count($uptime['rows']).' '.__('tenant dipantau'),
                'url' => $this->url('rakaca.landlord.bale-list.index'),
            ],
            [
                'key' => 'gupa',
                'label' => __('Gupa Panel'),
                'icon' => 'shield-alert',
                'tone' => $count['gupa_blocked_today'] > 0 ? 'attention' : 'ok',
                'value' => $count['gupa_blocked_today'].' '.__('IP diblokir'),
                'hint' => __(':count permintaan hari ini', ['count' => $count['gupa_requests_today']]),
                'url' => $this->url('gupa-panel.blocked-ips'),
            ],
            [
                'key' => 'srikandi',
                'label' => __('Srikandi Sidecar'),
                'icon' => 'file-text',
                'tone' => $srikandiStale ? 'attention' : 'ok',
                'value' => $snapshot === null ? __('Belum ada sesi') : Carbon::parse($snapshot->started_at)->diffForHumans(),
                'hint' => __(':count naskah hari ini', ['count' => $count['srikandi_today']]),
                'url' => $this->url('srikandi.naskah.index'),
            ],
            [
                'key' => 'nawasara',
                'label' => __('Nawasara'),
                'icon' => 'plug-zap',
                'tone' => $count['nawasara'] > 0 ? 'ok' : 'unknown',
                'value' => $count['nawasara'].' '.__('koneksi'),
                'hint' => $count['nawasara'] > 0 ? __('Preflight siap') : __('Belum dikonfigurasi'),
                'url' => $this->url('nawasara.connection.index'),
            ],
            [
                'key' => 'wara',
                'label' => __('GOWA / Wara'),
                'icon' => 'message-circle',
                'tone' => $count['wara_total'] === 0 ? 'unknown' : ($count['wara_connected'] > 0 ? 'ok' : 'down'),
                'value' => $count['wara_connected'].' / '.$count['wara_total'].' '.__('device siap'),
                'hint' => $count['wara_connected'] > 0 ? __('Gateway terhubung') : __('Belum ada device login'),
                'url' => $this->url('wara.device.index'),
            ],
        ];
    }

    /**
     * Distribusi tone untuk ring dan legenda kondisi platform.
     *
     * @return array{ok: int, attention: int, down: int, unknown: int, total: int, ok_percent: int, worst: string}
     */
    #[Computed]
    public function toneCounts(): array
    {
        $tone = ['ok' => 0, 'attention' => 0, 'down' => 0, 'unknown' => 0];

        foreach ($this->health as $item) {
            $tone[$item['tone']] = ($tone[$item['tone']] ?? 0) + 1;
        }

        $total = count($this->health);

        return $tone + [
            'total' => $total,
            'ok_percent' => $total > 0 ? (int) round($tone['ok'] / $total * 100) : 0,
            'worst' => match (true) {
                $tone['down'] > 0 => 'down',
                $tone['attention'] > 0 => 'attention',
                $tone['ok'] > 0 => 'ok',
                default => 'unknown',
            },
        ];
    }

    /**
     * Trafik gateway dan pemblokiran 5 menit terakhir.
     *
     * @return array{configured: bool, available: bool, data: ?array<string, mixed>}
     */
    #[Computed]
    public function edge(): array
    {
        return app(PrometheusClient::class)->edge();
    }

    /**
     * Request log dan IP diblokir per hari selama 7 hari terakhir.
     *
     * @return array{available: bool, days: array<int, array{at: string, requests: int, blocked: int}>}
     */
    #[Computed]
    public function gupaDaily(): array
    {
        if (! $this->has('gupa_panel_request_logs') || ! $this->has('gupa_panel_blocked_ips')) {
            return ['available' => false, 'days' => []];
        }

        // Tanggal disimpan sebagai string: `cache.serializable_classes` menolak
        // objek, dan Carbon yang terserialisasi kembali sebagai __PHP_Incomplete_Class.
        // Versi key dinaikkan agar entri lama (berisi Carbon) tidak dibaca.
        // shortcut: agregat cache 5 menit, tidak di-invalidate saat IP diblokir; upgrade kalau butuh realtime.
        return Cache::remember('rakaca:overview:gupa-daily:v2', now()->addMinutes(5), function (): array {
            $start = now()->startOfDay()->subDays(6);

            $counts = function (string $table) use ($start): array {
                return DB::table($table)
                    ->where('created_at', '>=', $start)
                    ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
                    ->groupBy('day')
                    ->pluck('total', 'day')
                    ->all();
            };

            $requests = $counts('gupa_panel_request_logs');
            $blocked = $counts('gupa_panel_blocked_ips');

            $days = [];

            for ($i = 0; $i < 7; $i++) {
                $at = $start->copy()->addDays($i);
                $key = $at->toDateString();

                $days[] = [
                    'at' => $key,
                    'requests' => (int) ($requests[$key] ?? 0),
                    'blocked' => (int) ($blocked[$key] ?? 0),
                ];
            }

            return ['available' => true, 'days' => $days];
        });
    }

    #[Computed]
    public function attention(): array
    {
        return collect($this->health)
            ->filter(fn (array $item): bool => in_array($item['tone'], ['attention', 'down'], true))
            ->sortBy(fn (array $item): int => $item['tone'] === 'down' ? 0 : 1)
            ->values()
            ->all();
    }

    /**
     * Satu kalimat yang menjawab pertanyaan utama layar: apa yang menunggu?
     */
    #[Computed]
    public function finding(): string
    {
        $attention = $this->attention;

        if ($attention === []) {
            return __('Tidak ada antrean atau gangguan pada layanan yang dipantau.');
        }

        return collect($attention)
            ->map(fn (array $item): string => $item['label'].' — '.$item['value'])
            ->implode('  ·  ');
    }

    #[Computed]
    public function recentSubmissions(): Collection
    {
        if (! $this->has('rakaca_submissions')) {
            return collect();
        }

        return RakacaSubmission::query()
            ->with(['form.service', 'user', 'uploads'])
            ->latest()
            ->limit(5)
            ->get();
    }

    /**
     * Aktivitas terbaru dari activity_log, hanya subject paket layanan.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function recentActivity(): array
    {
        if (! $this->has('activity_log')) {
            return [];
        }

        $prefixes = [
            'Bale\\Rakaca\\Models\\',
            'Bale\\Frasasti\\Models\\',
            'Bale\\Wara\\Models\\',
            'Bale\\Srikandi\\Models\\',
            'Bale\\Ikm\\Models\\',
            'Bale\\Loker\\Models\\',
        ];

        $url = Route::has('activity-log') && auth()->user()?->can('activity-log.read')
            ? route('activity-log')
            : null;

        $labels = [
            'created' => __('dibuat'),
            'updated' => __('diperbarui'),
            'deleted' => __('dihapus'),
        ];

        return ActivityLog::query()
            ->with('causer')
            ->where(function ($query) use ($prefixes) {
                foreach ($prefixes as $prefix) {
                    // ESCAPE '!' agar backslash namespace tetap literal (MySQL default-nya escape LIKE).
                    $query->orWhereRaw("subject_type LIKE ? ESCAPE '!'", [$prefix.'%']);
                }
            })
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (ActivityLog $row): array => [
                'icon' => match ($row->event) {
                    'created' => 'plus',
                    'updated' => 'pencil',
                    'deleted' => 'trash-2',
                    default => 'history',
                },
                'tone' => match ($row->event) {
                    'created' => 'teal',
                    'updated' => 'sky',
                    'deleted' => 'rose',
                    default => 'amber',
                },
                'title' => class_basename((string) $row->subject_type).' '.($labels[$row->event] ?? $row->event ?? __('aktivitas')),
                'actor' => $row->causer?->name ?? __('sistem'),
                'at' => $row->created_at,
                'url' => $url,
            ])
            ->all();
    }

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.index');
    }
}
