<?php

namespace Paparee\Rakaca\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Hasil pemeriksaan WhatsApp pemohon, satu baris per user.
 *
 * Dipisah dari `rakaca_submissions` karena satu verifikasi berlaku untuk
 * semua pengajuan milik user yang sama, dan nomor yang berubah cukup
 * memicu satu pemeriksaan ulang.
 */
class ApplicantVerification extends Model
{
    use HasUuids;

    protected $table = 'rakaca_applicant_verifications';

    protected $fillable = [
        'user_uuid',
        'phone',
        'is_on_whatsapp',
        'checked_at',
    ];

    protected $casts = [
        'phone' => 'encrypted',
        'is_on_whatsapp' => 'boolean',
        'checked_at' => 'datetime',
    ];
}
