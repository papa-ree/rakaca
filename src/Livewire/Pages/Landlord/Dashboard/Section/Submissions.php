<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;
use Paparee\Rakaca\Models\RakacaSubmission;

#[Lazy]
class Submissions extends Component
{
    use AuthorizesDashboard;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.submissions');
    }

    public function placeholder()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.skeleton', [
            'span' => 'min-[960px]:col-span-12',
            'height' => 'h-20',
        ]);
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

    private array $tables = [];

    private function has(string $table): bool
    {
        return $this->tables[$table] ??= Schema::hasTable($table);
    }
}
