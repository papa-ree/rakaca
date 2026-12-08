<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section;

use Livewire\Attributes\Lazy;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\HasPlatformMetrics;

#[Lazy]
class Finding extends Component
{
    use AuthorizesDashboard;
    use HasPlatformMetrics;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.finding');
    }

    public function placeholder()
    {
        return '<p class="mt-1 h-4 w-72 max-w-full animate-pulse rounded bg-gray-100 dark:bg-gray-800"></p>';
    }
}
