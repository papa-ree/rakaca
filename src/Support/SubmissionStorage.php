<?php

namespace Paparee\Rakaca\Support;

use Illuminate\Support\Facades\URL;

/**
 * Satu-satunya tempat yang memutuskan di mana berkas pengajuan disimpan.
 *
 * View wajib memakai `url()` di sini, bukan `Storage::url()` atau CDN, supaya
 * berkas warga tidak punya tautan publik.
 */
final class SubmissionStorage
{
    public static function disk(): string
    {
        return config('rakaca.submission_disk') ?: (app()->isProduction() ? 's3' : 'public');
    }

    /**
     * Tautan sementara yang hanya berlaku untuk user yang sedang login.
     *
     * Panggil hanya dari halaman yang sudah memeriksa hak atas pengajuannya.
     */
    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return URL::temporarySignedRoute('rakaca.submission-file', now()->addHours(2), [
            'path' => $path,
            'user' => auth()->user()?->uuid,
        ], absolute: false);
    }
}
