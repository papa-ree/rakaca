<?php

namespace Paparee\Rakaca\Samvada;

use Bale\Samvada\Contracts\ContextProvider;
use Bale\Samvada\Support\ContactContext;
use Bale\Samvada\Support\Waktu;
use Illuminate\Support\Facades\Route;
use Paparee\Rakaca\Models\RakacaSubmission;

final class SubmissionContextProvider implements ContextProvider
{
    public function type(): string
    {
        return 'rakaca_submission';
    }

    public function source(): string
    {
        return __('Pengajuan Rakaca');
    }

    public function resolve(string $id): ?ContactContext
    {
        $submission = RakacaSubmission::query()->find($id);

        if ($submission === null) {
            return null;
        }

        return new ContactContext(
            source: $this->source(),
            name: (string) $submission->code,
            caption: $submission->status?->label(),
            captionTone: match ($submission->status?->color()) {
                'green' => 'teal',
                'amber', 'orange', 'blue', 'fuchsia' => 'amber',
                'red' => 'rose',
                default => 'gray',
            },
            fields: [
                __('Layanan') => $submission->form?->name ?: '—',
                __('Diterima') => Waktu::stamp($submission->created_at),
            ],
            actions: $this->actions($submission),
        );
    }

    /** @return array<int, array{label: string, url: string}> */
    private function actions(RakacaSubmission $submission): array
    {
        if (! Route::has('rakaca.landlord.submission.detail') || ! auth()->user()?->can('submission.read')) {
            return [];
        }

        return [[
            'label' => __('Buka pengajuan'),
            'url' => route('rakaca.landlord.submission.detail', $submission),
        ]];
    }

    /** @return iterable<string, string> */
    public function phoneLinks(): iterable
    {
        foreach (RakacaSubmission::query()->with('user.profile')->lazy(200) as $submission) {
            $phone = $submission->user?->profile?->phone;

            if (filled($phone)) {
                yield (string) $submission->getKey() => (string) $phone;
            }
        }
    }
}
