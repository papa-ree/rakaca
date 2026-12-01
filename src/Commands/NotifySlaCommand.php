<?php

namespace Paparee\Rakaca\Commands;

use Illuminate\Console\Command;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Services\SubmissionNotifier;

class NotifySlaCommand extends Command
{
    protected $signature = 'rakaca:notify-sla';

    protected $description = 'Ingatkan pengajuan dengan tenggat SLA dalam 24 jam ke depan';

    public function handle(): int
    {
        $now = now();

        $submissions = RakacaSubmission::query()
            ->whereIn('status', array_map(
                fn (SubmissionStatus $status) => $status->value,
                [
                    SubmissionStatus::MenungguBerkas,
                    SubmissionStatus::SiapDireview,
                    SubmissionStatus::Diproses,
                ],
            ))
            ->whereNull('sla_reminded_at')
            ->whereBetween('sla_due_at', [$now, $now->copy()->addHours(24)])
            ->get();

        $count = 0;

        foreach ($submissions as $submission) {
            $claimed = RakacaSubmission::query()
                ->whereKey($submission->getKey())
                ->whereNull('sla_reminded_at')
                ->update(['sla_reminded_at' => $now]);

            if ($claimed === 0) {
                continue;
            }

            app(SubmissionNotifier::class)->notify($submission->fresh(), includeOfficers: true, slaReminder: true);
            $count++;
        }

        $this->info('Pengingat SLA dikirim untuk '.$count.' pengajuan.');

        return self::SUCCESS;
    }
}
