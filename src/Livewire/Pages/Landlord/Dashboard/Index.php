<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;

#[Layout('rakaca::layouts.app')]
#[Title('Rakaca | Overview')]
class Index extends Component
{
    use AuthorizesDashboard;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.index');
    }
}
