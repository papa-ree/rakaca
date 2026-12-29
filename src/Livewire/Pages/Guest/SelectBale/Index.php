<?php

namespace Paparee\Rakaca\Livewire\Pages\Guest\SelectBale;

use Bale\Cms\Models\BaleList;
use Bale\Cms\Models\BaleUser;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('rakaca::layouts.app')]
#[Title('Rakaca | Select Bale')]
class Index extends Component
{
    public function selectBale(string $id)
    {
        $user_role = BaleUser::whereUserUuid(Auth::user()?->uuid)->whereBaleId($id)->first();

        // Sebelum sesi ditulis: kode tenant lain mempercayai bale_active_uuid tanpa cek ulang.
        abort_if($user_role === null, 403);

        session(['bale_active_uuid' => $id]);

        $selected_bale = BaleList::find($id);
        session(['bale_active_slug' => $selected_bale->slug]);

        session(['bale_active_user_role' => $user_role->role]);
        session(['bale_active_user_uuid' => $user_role->user_uuid]);

        return redirect()->route('bale.cms.overview');
    }

    public function render()
    {
        $baleIds = BaleUser::where('user_uuid', Auth::user()?->uuid)
            ->pluck('bale_id');

        $bales = BaleList::whereIn('id', $baleIds)->get();

        return view('rakaca::livewire.pages.guest.select-bale.index', [
            'bales' => $bales,
        ]);
    }
}
