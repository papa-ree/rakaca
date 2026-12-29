<?php

namespace Paparee\Rakaca\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Paparee\Rakaca\Support\SubmissionStorage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SubmissionFileController
{
    /** Tipe yang aman ditampilkan di browser; selain ini diunduh. */
    private const INLINE = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];

    public function __invoke(Request $request): StreamedResponse
    {
        abort_unless($request->user()->uuid === $request->query('user'), 403);

        $path = (string) $request->query('path');

        // Path berasal dari isian pengajuan, jadi jangan sampai membaca berkas lain di disk.
        abort_unless(str_contains($path, 'rakaca-submission') && ! str_contains($path, '..'), 404);

        try {
            $stream = Storage::disk(SubmissionStorage::disk())->readStream($path);
        } catch (Throwable $e) {
            report($e);
            abort(404);
        }

        abort_unless(is_resource($stream), 404);

        $mime = self::INLINE[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        return response()->stream(fn () => fpassthru($stream), 200, [
            'Content-Type' => $mime ?? 'application/octet-stream',
            'Content-Disposition' => $mime ? 'inline' : 'attachment',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
