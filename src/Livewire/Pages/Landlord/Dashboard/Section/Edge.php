<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Component;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns\AuthorizesDashboard;
use Paparee\Rakaca\Services\PrometheusClient;

#[Lazy]
class Edge extends Component
{
    use AuthorizesDashboard;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.edge');
    }

    public function placeholder()
    {
        return view('rakaca::livewire.pages.landlord.dashboard.section.skeleton', [
            'span' => 'min-[960px]:col-span-4',
            'height' => 'h-32',
        ]);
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
}
