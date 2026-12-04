<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Service;

use Bale\Core\Support\Sanitize;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaServiceGroup;
use Paparee\Rakaca\Support\ServicePalette;

#[Layout('rakaca::layouts.app')]
#[Title('Service Management')]
class Index extends Component
{
    public bool $showGroupForm = false;

    public ?string $editingGroupId = null;

    public string $groupName = '';

    public string $groupSlug = '';

    public string $groupIcon = '';

    public string $groupColor = ServicePalette::DEFAULT;

    public string $groupDescription = '';

    public bool $groupActived = true;

    public function mount()
    {
        if (! auth()->user()->can('service.read')) {
            abort(403);
        }
    }

    #[Computed]
    public function groups()
    {
        return RakacaServiceGroup::withCount('services')
            ->orderBy('name')
            ->get();
    }

    public function updatedGroupName(string $value): void
    {
        $this->groupName = Sanitize::text($value);
    }

    public function updatedGroupSlug(string $value): void
    {
        $this->groupSlug = Str::slug($value);
    }

    public function updatedGroupIcon(string $value): void
    {
        $this->groupIcon = Sanitize::text($value);
    }

    public function updatedGroupDescription(string $value): void
    {
        $this->groupDescription = Sanitize::text($value);
    }

    public function createGroup(): void
    {
        if (! auth()->user()->can('service.create')) {
            abort(403);
        }

        $this->resetGroupForm();
        $this->showGroupForm = true;
    }

    public function editGroup(string $id): void
    {
        if (! auth()->user()->can('service.update')) {
            abort(403);
        }

        $group = RakacaServiceGroup::findOrFail($id);
        $this->editingGroupId = $group->id;
        $this->groupName = $group->name;
        $this->groupSlug = $group->slug;
        $this->groupIcon = $group->icon ?? '';
        $this->groupColor = $group->color ?? ServicePalette::DEFAULT;
        $this->groupDescription = $group->description ?? '';
        $this->groupActived = $group->actived;
        $this->showGroupForm = true;
    }

    public function cancelGroup(): void
    {
        $this->resetGroupForm();
    }

    public function saveGroup(): void
    {
        $creating = $this->editingGroupId === null;

        if (! auth()->user()->can($creating ? 'service.create' : 'service.update')) {
            abort(403);
        }

        $this->groupName = Sanitize::text($this->groupName);
        $this->groupSlug = Str::slug($this->groupSlug);
        $this->groupIcon = Sanitize::text($this->groupIcon);
        $this->groupDescription = Sanitize::text($this->groupDescription);

        $slugRule = $creating
            ? 'required|unique:rakaca_service_groups,slug'
            : 'required|unique:rakaca_service_groups,slug,'.$this->editingGroupId;

        $this->validate([
            'groupName' => 'required|min:3|max:255',
            'groupSlug' => $slugRule,
            'groupIcon' => 'nullable|string|max:255',
            'groupColor' => ['nullable', Rule::in(ServicePalette::keys())],
            'groupDescription' => 'nullable|string|max:1000',
            'groupActived' => 'boolean',
        ], [], [
            'groupName' => __('Nama Group'),
            'groupSlug' => __('Slug'),
            'groupIcon' => __('Icon'),
            'groupColor' => __('Warna'),
            'groupDescription' => __('Deskripsi'),
        ]);

        $data = [
            'name' => $this->groupName,
            'slug' => $this->groupSlug,
            'icon' => $this->groupIcon,
            'color' => $this->groupColor,
            'description' => $this->groupDescription,
            'actived' => $this->groupActived,
        ];

        if ($creating) {
            RakacaServiceGroup::create($data);
        } else {
            RakacaServiceGroup::findOrFail($this->editingGroupId)->update($data);
        }

        $this->resetGroupForm();
        $this->dispatch('toast', message: $creating ? __('Group berhasil dibuat.') : __('Group berhasil diperbarui.'), type: 'success');
    }

    public function deleteGroup(string $id): void
    {
        if (! auth()->user()->can('service.delete')) {
            abort(403);
        }

        $group = RakacaServiceGroup::findOrFail($id);

        if ($group->services()->exists()) {
            $this->dispatch('toast', message: __('Group masih memiliki layanan. Pindahkan layanan terlebih dahulu.'), type: 'error');

            return;
        }

        $group->delete();
        $this->dispatch('toast', message: __('Group berhasil dihapus.'), type: 'success');
    }

    private function resetGroupForm(): void
    {
        $this->reset([
            'showGroupForm',
            'editingGroupId',
            'groupName',
            'groupSlug',
            'groupIcon',
            'groupDescription',
        ]);
        $this->groupColor = ServicePalette::DEFAULT;
        $this->groupActived = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.service.index', [
            'palette' => ServicePalette::TONES,
        ]);
    }

    #[On('deleteItem')]
    public function deleteService($id)
    {
        if (! auth()->user()->can('service.delete')) {
            abort(403);
        }

        $service = RakacaService::findOrFail($id);
        $service->delete();

        $this->dispatch('toast', message: 'Service deleted successfully.', type: 'success');
        $this->dispatch('paginated');
    }
}
