<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section;

use Livewire\Attributes\Lazy;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\HasPlatformMetrics;

#[Lazy]
class Attention extends Component
{
    use AuthorizesDashboard;
    use HasPlatformMetrics;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.attention');
    }

    public function placeholder()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.skeleton', [
            'span' => 'min-[960px]:col-span-6',
            'height' => 'h-24',
        ]);
    }
}
