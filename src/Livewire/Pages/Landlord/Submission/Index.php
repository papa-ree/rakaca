<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Submission;

use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;

#[Layout('rakaca::layouts.app')]
#[Title('Submission Management')]
class Index extends Component
{
    public function mount()
    {
        if (! auth()->user()->can('submission.read')) {
            abort(403);
        }
    }

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.submission.index', [
            'serviceOptions' => RakacaService::query()->orderBy('name')->pluck('name', 'id')->all(),
            'statusOptions' => collect(SubmissionStatus::cases())
                ->mapWithKeys(fn (SubmissionStatus $status) => [$status->value => $status->label()])
                ->all(),
        ]);
    }

    #[On('deleteItem')]
    public function deleteSubmission($id)
    {
        if (! auth()->user()->can('submission.delete')) {
            abort(403);
        }

        $submission = RakacaSubmission::findOrFail($id);
        $submission->delete();

        $this->dispatch('toast', message: 'Submission deleted successfully.', type: 'success');
        $this->dispatch('paginated');
    }
}
