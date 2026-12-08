<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;

#[Lazy]
class Gupa extends Component
{
    use AuthorizesDashboard;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.gupa');
    }

    public function placeholder()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.skeleton', [
            'span' => 'min-[960px]:col-span-4',
            'height' => 'h-40',
        ]);
    }

    /**
     * Agregat Gupa Panel (kumpulan log tenant yang tersinkron) 7 hari terakhir.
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

    private array $tables = [];

    private function has(string $table): bool
    {
        return $this->tables[$table] ??= Schema::hasTable($table);
    }
}
