<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section;

use Bale\Core\Models\ActivityLog;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;

#[Lazy]
class Activity extends Component
{
    use AuthorizesDashboard;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.activity');
    }

    public function placeholder()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.skeleton', [
            'span' => 'min-[960px]:col-span-6',
            'height' => 'h-28',
        ]);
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

    private array $tables = [];

    private function has(string $table): bool
    {
        return $this->tables[$table] ??= Schema::hasTable($table);
    }
}
