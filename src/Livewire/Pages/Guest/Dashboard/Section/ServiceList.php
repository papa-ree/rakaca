<?php

namespace Paparee\Rakaca\Livewire\Pages\Guest\Dashboard\Section;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaServiceGroup;
use Paparee\Rakaca\Support\ServicePalette;

#[Layout('rakaca::layouts.app')]
class ServiceList extends Component
{
    public function render()
    {
        return view('rakaca::livewire.pages.guest.dashboard.section.service-list');
    }

    #[Computed()]
    public function groups()
    {
        return RakacaServiceGroup::where('actived', true)
            ->with(['services' => fn ($q) => $q->where('actived', true)
                ->whereHas('forms', fn ($f) => $f->where('actived', true))
                ->with(['forms' => fn ($f) => $f->where('actived', true)])])
            ->orderBy('name')
            ->get()
            ->filter(fn (RakacaServiceGroup $group) => $group->services->isNotEmpty())
            ->values();
    }

    #[Computed()]
    public function services()
    {
        return RakacaService::where('actived', true)
            ->whereNull('rakaca_service_group_id')
            ->whereHas('forms', fn ($q) => $q->where('actived', true))
            ->with(['forms' => fn ($q) => $q->where('actived', true)])
            ->orderBy('name')
            ->get();
    }

    /**
     * Group = satu baris (jumlah layanan), layanan tanpa group = satu baris.
     * Hanya layanan yang punya form aktif yang bisa diajukan.
     */
    #[Computed()]
    public function rows()
    {
        $groups = $this->groups->map(function (RakacaServiceGroup $group): array {
            $single = $group->services->count() === 1 ? $group->services->first() : null;

            return [
                'key' => 'group-'.$group->id,
                'name' => $group->name,
                'description' => $group->description,
                'url' => $single
                    ? route('rakaca.guest.submission.create', ['service_id' => $single->id])
                    : route('rakaca.guest.submission.create', ['group_id' => $group->id]),
                'count' => $group->services->count(),
                'count_label' => __(':count layanan', ['count' => $group->services->count()]),
                'palette' => ServicePalette::get($group->color),
                'icon' => $group->icon ?: 'folder',
                'search' => mb_strtolower($group->name.' '.($group->description ?? '')),
            ];
        });

        $services = $this->services->map(fn (RakacaService $service): array => [
            'key' => 'service-'.$service->id,
            'name' => $service->name,
            'description' => $service->description,
            'url' => route('rakaca.guest.submission.create', ['service_id' => $service->id]),
            'count' => $service->forms->count(),
            'count_label' => __(':count formulir', ['count' => $service->forms->count()]),
            'palette' => ServicePalette::get($service->color),
            'icon' => $service->icon ?: 'layers',
            'search' => mb_strtolower($service->name.' '.($service->description ?? '')),
        ]);

        return $groups->concat($services)->values();
    }
}
