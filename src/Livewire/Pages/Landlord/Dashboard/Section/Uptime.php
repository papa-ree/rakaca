<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section;

use Livewire\Attributes\Lazy;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\HasPlatformMetrics;

#[Lazy]
class Uptime extends Component
{
    use AuthorizesDashboard;
    use HasPlatformMetrics;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.uptime');
    }

    public function placeholder()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.skeleton', [
            'span' => 'min-[960px]:col-span-8',
            'height' => 'h-40',
        ]);
    }
}
