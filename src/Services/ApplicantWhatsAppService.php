<?php

namespace Paparee\Rakaca\Services;

use App\Models\User;
use Bale\Core\Models\UserProfile;
use Bale\Samvada\Services\ConversationService;
use Bale\Wara\Models\WaraClient;
use Bale\Wara\Models\WaraRoute;
use Bale\Wara\Models\WaraSession;
use Bale\Wara\WaraManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Paparee\Rakaca\Jobs\VerifyApplicantWhatsApp;
use Paparee\Rakaca\Models\ApplicantVerification;
use Paparee\Rakaca\Models\RakacaSubmission;

/**
 * Status WhatsApp pemohon: verifikasi sekali, pakai berulang.
 *
 * Verifikasi dikunci per user, bukan per pengajuan: nomor ada di profil, jadi
 * semua pengajuan user yang sama memakai hasil yang sama. Pemeriksaan ulang
 * hanya terjadi kalau nomornya berubah.
 */
class ApplicantWhatsAppService
{
    public function __construct(protected WaraManager $wara) {}

    public function phone(?User $user): ?string
    {
        return UserProfile::normalize($user?->profile?->phone);
    }

    public function verification(?string $userUuid): ?ApplicantVerification
    {
        if (blank($userUuid)) {
            return null;
        }

        return ApplicantVerification::query()->where('user_uuid', $userUuid)->first();
    }

    /**
     * Pemohon boleh dihubungi lewat chat hanya bila nomornya sudah terverifikasi
     * DAN masih sama dengan nomor profil saat ini.
     */
    public function isVerified(?User $user): bool
    {
        $phone = $this->phone($user);

        if ($phone === null) {
            return false;
        }

        $verification = $this->verification($user->uuid);

        return $verification !== null
            && $verification->is_on_whatsapp === true
            && $verification->phone === $phone;
    }

    public function needsVerification(?User $user): bool
    {
        $phone = $this->phone($user);

        if ($phone === null) {
            return false;
        }

        $verification = $this->verification($user->uuid);

        return $verification === null || $verification->phone !== $phone;
    }

    /**
     * Antrekan verifikasi bila memang perlu dan gateway siap dipakai.
     */
    public function queueVerification(?User $user): void
    {
        if ($user === null || ! $this->needsVerification($user) || ! $this->waraReady()) {
            return;
        }

        VerifyApplicantWhatsApp::dispatch((string) $user->uuid);
    }

    /**
     * Periksa nomor ke GOWA lalu simpan hasilnya.
     *
     * Kegagalan gateway dibiarkan terlempar: job akan mengulang, dan state
     * lama (termasuk NULL) tidak pernah ditimpa dengan `false`.
     */
    public function verify(string $userUuid): void
    {
        $user = User::query()->where('uuid', $userUuid)->first();
        $phone = $this->phone($user);

        if ($user === null || $phone === null) {
            return;
        }

        $client = $this->samvadaClient();
        $isOnWhatsApp = $this->wara->isOnWhatsApp($phone, 'samvada', null, $client);

        ApplicantVerification::query()->updateOrCreate(['user_uuid' => $userUuid], [
            'phone' => $phone,
            'is_on_whatsapp' => $isOnWhatsApp,
            'checked_at' => now(),
        ]);
    }

    /**
     * Periksa nomor yang baru diisi, simpan hasilnya, lalu jadikan nomor profil
     * bila terdaftar di WhatsApp.
     *
     * Hanya format Indonesia yang diterima: `0812…` dinormalisasi dulu menjadi
     * `62812…`, lalu wajib cocok `^628\d{7,12}$`. Nomor yang tidak terdaftar
     * tetap ditulis sebagai `false` supaya tidak diulang terus-menerus; nomor
     * yang formatnya salah tidak menyentuh database sama sekali.
     */
    public function checkAndStore(User $user, string $phone): bool
    {
        $normalized = UserProfile::normalize($phone);

        if ($normalized === null || preg_match('/^628\d{7,12}$/', $normalized) !== 1) {
            return false;
        }

        $client = $this->samvadaClient();
        $isOnWhatsApp = $this->wara->isOnWhatsApp($normalized, 'samvada', null, $client);

        ApplicantVerification::query()->updateOrCreate(['user_uuid' => $user->uuid], [
            'phone' => $normalized,
            'is_on_whatsapp' => $isOnWhatsApp,
            'checked_at' => now(),
        ]);

        if ($isOnWhatsApp) {
            UserProfile::query()->updateOrCreate(['user_uuid' => $user->uuid], ['phone' => $normalized]);
        }

        return $isOnWhatsApp;
    }

    /**
     * URL inbox Samvada untuk pemohon, atau NULL bila Samvada tidak tersedia.
     */
    public function chatUrl(RakacaSubmission $submission): ?string
    {
        if (! Route::has('samvada.inbox')
            || ! class_exists(ConversationService::class)
            || blank(config('samvada.index_key'))) {
            return null;
        }

        $phone = $this->phone($submission->user);

        if ($phone === null) {
            return null;
        }

        $conversations = app(ConversationService::class);
        $conversation = $conversations->forPhone($phone, $submission->user?->name);

        $conversation->contexts()->firstOrCreate([
            'context_type' => 'rakaca_submission',
            'context_id' => (string) $submission->getKey(),
        ]);

        return route('samvada.inbox', ['conversation' => $conversation->getKey()]);
    }

    /**
     * Gateway hanya dipakai kalau device login dan route purpose `samvada` ada.
     */
    public function waraReady(): bool
    {
        return class_exists(WaraSession::class)
            && Schema::hasTable('wara_sessions')
            && WaraSession::query()->where('is_logged_in', true)->exists()
            && $this->samvadaClient() !== null;
    }

    /**
     * Client pemilik route `samvada`, sama seperti jalur kirim Samvada.
     */
    protected function samvadaClient(): ?WaraClient
    {
        if (! class_exists(WaraRoute::class) || ! Schema::hasTable('wara_routes')) {
            return null;
        }

        return WaraRoute::query()
            ->where('purpose', 'samvada')
            ->where('outbound_enabled', true)
            ->whereHas('client', function ($query): void {
                $query->where('type', WaraClient::TYPE_SERVICE)
                    ->where('is_active', true);
            })
            ->first()
            ?->client;
    }
}
