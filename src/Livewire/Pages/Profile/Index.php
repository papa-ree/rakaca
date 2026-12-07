<?php

namespace Paparee\Rakaca\Livewire\Pages\Profile;

use Bale\Core\Support\Sanitize;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;
use Throwable;

#[Layout('rakaca::layouts.app')]
#[Title('Bale | Profil')]
class Index extends Component
{
    public string $wa_phone = '';

    public function mount(): void
    {
        $this->wa_phone = (string) app(ApplicantWhatsAppService::class)->phone(auth()->user());
    }

    /**
     * Nomor hanya disimpan setelah lolos verifikasi gateway; nomor lama tetap
     * dipakai bila pemeriksaan gagal, sama seperti alur pengajuan.
     */
    public function updateWhatsapp(): void
    {
        $this->resetErrorBag('wa_phone');
        $this->wa_phone = Sanitize::phone($this->wa_phone);

        $user = auth()->user();
        $service = app(ApplicantWhatsAppService::class);

        if (! $service->waraReady()) {
            $this->addError('wa_phone', __('Gateway WhatsApp belum siap. Coba lagi nanti.'));

            return;
        }

        try {
            $verified = $service->checkAndStore($user, $this->wa_phone);
        } catch (Throwable) {
            $this->addError('wa_phone', __('Gagal memeriksa nomor WhatsApp. Coba lagi.'));

            return;
        }

        if (! $verified) {
            $this->addError('wa_phone', __('Nomor tidak terdaftar di WhatsApp. Gunakan nomor Indonesia aktif, contoh 0812xxxx.'));

            return;
        }

        $this->wa_phone = (string) $service->phone($user->fresh());
        $this->dispatch('toast', message: __('Nomor WhatsApp terverifikasi.'), type: 'success');
    }

    public function render()
    {
        $user = auth()->user();
        $service = app(ApplicantWhatsAppService::class);

        return view('rakaca::livewire.pages.profile.index', [
            'user' => $user,
            'profile' => $user->profile,
            'waVerified' => $service->isVerified($user),
            'gatewayReady' => $service->waraReady(),
        ]);
    }
}
