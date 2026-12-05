<?php

namespace Paparee\Rakaca\Models;

use App\Models\User;
use Bale\Core\Support\Sanitize;
use Bale\Core\Traits\LogsActivity;
use Bale\Samvada\Services\ConversationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Paparee\Rakaca\Casts\SubmissionStatusCast;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Jobs\FillApplicantNip;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;

class RakacaSubmission extends Model
{
    use HasUuids, LogsActivity, SoftDeletes;

    protected $table = 'rakaca_submissions';

    protected $fillable = [
        'user_uuid',
        'rakaca_form_id',
        'code',
        'status',
        'items',
        'status_changed_at',
        'files_finalized_at',
        'sla_target_days',
        'sla_started_at',
        'sla_due_at',
        'sla_paused_at',
        'sla_reminded_at',
    ];

    protected $casts = [
        'items' => 'array',
        'status' => SubmissionStatusCast::class,
        'status_changed_at' => 'datetime',
        'files_finalized_at' => 'datetime',
        'sla_target_days' => 'integer',
        'sla_started_at' => 'datetime',
        'sla_due_at' => 'datetime',
        'sla_paused_at' => 'datetime',
        'sla_reminded_at' => 'datetime',
        'created_at' => 'datetime:d M Y',
        'updated_at' => 'datetime:d M Y',
    ];

    protected static function booted(): void
    {
        static::created(function (RakacaSubmission $submission) {
            // Verifikasi nomor WhatsApp pemohon berjalan asinkron; hasilnya
            // dipakai tombol chat di halaman detail.
            app(ApplicantWhatsAppService::class)->queueVerification($submission->user);

            // Fallback NIP: kolom username dipakai saat NIP belum pernah diisi.
            if ($submission->user !== null && blank($submission->user->nip)) {
                FillApplicantNip::dispatch((string) $submission->user->uuid);
            }

            if (! class_exists(ConversationService::class) || blank(config('samvada.index_key'))) {
                return;
            }

            $phone = $submission->user?->profile?->phone;

            if (blank($phone)) {
                return;
            }

            $service = $submission->form?->service?->name;

            app(ConversationService::class)->seed(
                'rakaca_submission',
                (string) $submission->getKey(),
                $phone,
                'Pengajuan '.$submission->code.' dari '.$submission->applicant_name
                    .($service ? ' untuk layanan '.$service : '').' diterima.',
            );
        });

        static::updating(function (RakacaSubmission $model) {
            if ($model->isDirty('status') && ! $model->isDirty('status_changed_at')) {
                $model->status_changed_at = now();
            }
        });

        static::deleting(function (RakacaSubmission $model) {
            if ($model->isForceDeleting()) {
                return;
            }

            $status = $model->status ?? SubmissionStatus::fromLegacy((string) $model->getRawOriginal('status'));

            if (! in_array($status, [SubmissionStatus::MenungguBerkas, SubmissionStatus::Ditolak], true)) {
                abort(403, 'Tiket operasional tidak boleh dihapus.');
            }
        });
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'rakaca_form_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_uuid', 'uuid');
    }

    public function uploads(): HasMany
    {
        return $this->hasMany(RakacaSubmissionUpload::class, 'rakaca_submission_id');
    }

    public function response(): HasOne
    {
        return $this->hasOne(RakacaFormResponse::class, 'rakaca_submission_id');
    }

    public function getStatusColorAttribute(): string
    {
        return $this->status?->color() ?? 'gray';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return ($this->status ?? SubmissionStatus::Dibatalkan)->badgeClass();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status?->label() ?? 'Unknown';
    }

    /** Nama pemohon: akun user dulu, lalu isian formulir. */
    public function getApplicantNameAttribute(): string
    {
        $name = $this->user?->name
            ?? $this->items['data']['nama_lengkap']
            ?? $this->items['data']['nama']
            ?? $this->items['data']['name']
            ?? '-';

        return Sanitize::text((string) $name);
    }

    /** Isian formulir bisa terenkripsi; NIP akun (users.nip) dipakai bila isian kosong. */
    public function getApplicantNipAttribute(): string
    {
        $raw = $this->items['data']['nip']
            ?? $this->items['data']['NIP']
            ?? $this->items['data']['nip_lengkap']
            ?? null;
        $raw = blank($raw) ? $this->user?->nip : $raw;

        if (blank($raw)) {
            return '-';
        }

        try {
            $raw = Crypt::decryptString($raw);
        } catch (\Throwable) {
            // Bukan ciphertext: pakai nilai apa adanya.
        }

        return Sanitize::text((string) $raw);
    }

    /** Pencarian daftar: kode, status, dan nama pemohon. */
    public static function searchFor(Builder $builder, string $query, array $searchable = []): void
    {
        $builder->where(function (Builder $q) use ($query) {
            $q->where('code', 'like', "%{$query}%")
                ->orWhere('status', 'like', "%{$query}%")
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$query}%"));
        });
    }

    /**
     * Status SLA untuk badge petugas. Null bila pengajuan tanpa SLA atau
     * sudah berakhir tanpa penilaian (ditolak/dibatalkan).
     */
    public function slaState(): ?string
    {
        if ($this->sla_due_at === null) {
            return null;
        }

        if ($this->sla_paused_at !== null) {
            return 'jeda';
        }

        if ($this->status === SubmissionStatus::Selesai) {
            $resolved = $this->response?->resolved_at;

            return $resolved !== null && $resolved->gt($this->sla_due_at) ? 'terlambat' : 'tepat-waktu';
        }

        if (in_array($this->status, [SubmissionStatus::Ditolak, SubmissionStatus::Dibatalkan], true)) {
            return null;
        }

        return now()->gt($this->sla_due_at) ? 'terlambat' : 'berjalan';
    }

    public function slaLabel(): ?string
    {
        return match ($this->slaState()) {
            'berjalan' => __('Berjalan'),
            'jeda' => __('Jeda'),
            'tepat-waktu' => __('Tepat waktu'),
            'terlambat' => __('Terlambat'),
            default => null,
        };
    }
}
