<?php

namespace Paparee\Rakaca\Tests\Feature;

use App\Models\User;
use Paparee\Rakaca\Jobs\FillApplicantNip;

it('mengisi NIP dari username saat NIP masih kosong', function () {
    $user = User::factory()->create(['username' => '1987654321', 'nip' => null]);

    (new FillApplicantNip($user->uuid))->handle();

    expect($user->fresh()->nip)->toBe('1987654321');
});

it('tidak menimpa NIP yang sudah terisi', function () {
    $user = User::factory()->create(['username' => '1987654321', 'nip' => '999']);

    (new FillApplicantNip($user->uuid))->handle();

    expect($user->fresh()->nip)->toBe('999');
});
