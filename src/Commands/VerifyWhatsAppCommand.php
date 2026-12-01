<?php

namespace Paparee\Rakaca\Commands;

use Illuminate\Console\Command;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Jobs\VerifyApplicantWhatsApp;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;

class VerifyWhatsAppCommand extends Command
{
    protected $signature = 'rakaca:verify-whatsapp';

    protected $description = 'Verifikasi nomor WhatsApp pemohon pada pengajuan yang belum selesai';

    public function handle(ApplicantWhatsAppService $service): int
    {
        $statuses = array_map(
            fn (SubmissionStatus $status) => $status->value,
            [
                SubmissionStatus::MenungguBerkas,
                SubmissionStatus::SiapDireview,
                SubmissionStatus::Diproses,
                SubmissionStatus::MenungguRevisi,
            ],
        );

        $userUuids = RakacaSubmission::query()
            ->whereIn('status', $statuses)
            ->distinct()
            ->pluck('user_uuid');

        $queued = 0;

        foreach ($userUuids as $userUuid) {
            if (! $service->waraReady()) {
                $this->warn('Gateway WhatsApp belum siap; verifikasi tidak diantrekan.');

                return self::FAILURE;
            }

            VerifyApplicantWhatsApp::dispatch((string) $userUuid);
            $queued++;
        }

        $this->info('Verifikasi WhatsApp diantrekan untuk '.$queued.' pemohon.');

        return self::SUCCESS;
    }
}
