<?php

namespace Paparee\Rakaca\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Isi kolom NIP dari username saat pengajuan dikirim dan NIP masih kosong.
 *
 * Berjalan di antrean supaya submit tidak menunggu; nilai NIP yang sudah ada
 * tidak pernah ditimpa.
 */
class FillApplicantNip implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $userUuid) {}

    public function handle(): void
    {
        $user = User::query()->where('uuid', $this->userUuid)->first();

        if ($user === null || filled($user->nip) || blank($user->username)) {
            return;
        }

        $user->forceFill(['nip' => $user->username])->saveQuietly();
    }
}
