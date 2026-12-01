<?php

namespace Paparee\Rakaca\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;

/**
 * Periksa nomor WhatsApp pemohon ke GOWA di latar belakang.
 *
 * Exception dibiarkan naik supaya job diulang; selama belum berhasil, baris
 * verifikasi tidak ditulis sehingga tombol chat tetap nonaktif.
 */
class VerifyApplicantWhatsApp implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $userUuid) {}

    public function handle(ApplicantWhatsAppService $service): void
    {
        $service->verify($this->userUuid);
    }
}
