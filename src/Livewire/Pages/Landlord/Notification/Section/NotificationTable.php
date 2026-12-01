<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Notification\Section;

use Bale\Core\Traits\HasDeleteOption;
use Livewire\Component;
use Paparee\Rakaca\Models\NotificationDestination;

class NotificationTable extends Component
{
    use HasDeleteOption;

    protected string $modelClass = NotificationDestination::class;

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.notification.section.notification-table');
    }
}
