<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Concerns;

/**
 * Gate setiap komponen dashboard, termasuk section yang dimuat lazy.
 *
 * Mount ikut dijalankan ulang saat lazy-load resume, jadi section tidak
 * bisa dirender oleh pengguna tanpa permission `dashboard`.
 */
trait AuthorizesDashboard
{
    public function mount(): void
    {
        if (! auth()->user()?->can('dashboard')) {
            abort(403);
        }
    }
}
