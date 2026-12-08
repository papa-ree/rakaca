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
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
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
     * Filter tabel submission: layanan induk, status, dan status SLA.
     * Urutan kondisi mengikuti {@see slaState()}.
     */
    public static function applyTableFilters(Builder $builder, array $filters): void
    {
        if (is_string($filters['status'] ?? null) && $filters['status'] !== '') {
            $builder->where('status', $filters['status']);
        }

        if (is_string($filters['service_id'] ?? null) && $filters['service_id'] !== '') {
            $builder->whereHas('form', fn (Builder $q) => $q->where('rakaca_service_id', $filters['service_id']));
        }

        $sla = $filters['sla'] ?? null;

        if (! in_array($sla, ['berjalan', 'tepat-waktu', 'terlambat', 'jeda'], true)) {
            return;
        }

        if ($sla === 'jeda') {
            $builder->whereNotNull('sla_due_at')->whereNotNull('sla_paused_at');

            return;
        }

        $builder->whereNull('sla_paused_at')->whereNotNull('sla_due_at');

        $closed = [
            SubmissionStatus::Selesai->value,
            SubmissionStatus::Ditolak->value,
            SubmissionStatus::Dibatalkan->value,
        ];

        if ($sla === 'tepat-waktu') {
            $builder->where('status', SubmissionStatus::Selesai->value)
                ->whereDoesntHave('response', fn (Builder $q) => $q->whereColumn('resolved_at', '>', 'rakaca_submissions.sla_due_at'));

            return;
        }

        if ($sla === 'terlambat') {
            $builder->where(function (Builder $q) use ($closed) {
                $q->where(function (Builder $late) {
                    $late->where('status', SubmissionStatus::Selesai->value)
                        ->whereHas('response', fn (Builder $r) => $r->whereColumn('resolved_at', '>', 'rakaca_submissions.sla_due_at'));
                })->orWhere(function (Builder $open) use ($closed) {
                    $open->whereNotIn('status', $closed)
                        ->where('sla_due_at', '<', now());
                });
            });

            return;
        }

        $builder->whereNotIn('status', $closed)->where('sla_due_at', '>=', now());
    }

    /**
     * Riwayat status dari activity log, urut lama ke baru.
     *
     * shortcut: sumbernya activity log yang dipangkas `activitylog.clean_after_days`,
     * pindah ke tabel khusus bila riwayat harus permanen.
     *
     * @return Collection<int, array{status: SubmissionStatus, at: ?Carbon, actor: ?string}>
     */
    public function statusHistory(): Collection
    {
        return $this->activities()
            ->with('causer')
            ->orderBy('created_at')
            ->get()
            ->map(function ($activity) {
                $status = $activity->attribute_changes?->get('attributes', [])['status'] ?? null;

                return is_string($status)
                    ? [
                        'status' => SubmissionStatus::fromLegacy($status),
                        'at' => $activity->created_at,
                        'actor' => $activity->causer?->name,
                    ]
                    : null;
            })
            ->filter(fn (?array $row) => ($row['status'] ?? null) instanceof SubmissionStatus)
            ->values();
    }

    /**
     * Hasil layanan yang diisi petugas, dipetakan ke label response schema.
     * Dipakai detail admin, halaman pemohon, dan pesan WhatsApp.
     *
     * @return array<int, array{label: string, value: string, type: string, items: array<int, string>|null, file: bool}>
     */
    public function resolutionRows(): array
    {
        $resolution = $this->response?->resolution_data ?? [];
        $schema = $this->form?->response_form_schema ?? [];

        if ($schema === []) {
            // Tiket lama tanpa response schema: pakai hasil manual, lalu key mentah.
            $resolution = filled($resolution['manual_result'] ?? null)
                ? ['manual_result' => $resolution['manual_result']]
                : $resolution;

            $schema = array_map(
                fn (string $key) => [
                    'key' => $key,
                    'label' => $key === 'manual_result' ? __('Hasil Layanan') : Str::headline($key),
                ],
                array_keys($resolution)
            );
        }

        $rows = [];

        foreach ($schema as $field) {
            $key = (string) ($field['key'] ?? '');
            $type = (string) ($field['type'] ?? 'string');

            if ($key === '' || $type === 'information') {
                continue;
            }

            $value = $resolution[$key] ?? null;
            $items = null;

            if (is_array($value)) {
                $items = array_map(
                    fn ($item) => is_bool($item) ? ($item ? __('Ya') : __('Tidak')) : (string) $item,
                    $value
                );
                $value = implode(', ', $items);
            }

            if (is_bool($value)) {
                $value = $value ? __('Ya') : __('Tidak');
            }

            $value = (string) $value;

            if ($value === '') {
                continue;
            }

            $rows[] = [
                'label' => (string) ($field['label'] ?? Str::headline($key)),
                'value' => $value,
                'type' => $type,
                'items' => $items,
                'file' => str_contains($value, 'rakaca-submissions/')
                    || str_contains($value, 'rakaca-submission-uploads/'),
            ];
        }

        return $rows;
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
