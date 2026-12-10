<?php

namespace Paparee\Rakaca\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Paparee\Rakaca\Models\RakacaSubmission;

class NewSubmissionWebPush extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public RakacaSubmission $submission) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        $submission = $this->submission;

        return (new WebPushMessage)
            ->title(__('Pengajuan baru').' · '.($submission->form?->name ?? $submission->code))
            ->body($submission->user?->name ?? $submission->code)
            ->icon(asset('favicon.ico'))
            ->tag('submission-'.$submission->getKey())
            ->data([
                'url' => route('rakaca.landlord.submission.detail', $submission->getKey()),
            ]);
    }
}
