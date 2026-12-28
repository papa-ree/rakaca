<?php

// config for Paparee/Rakaca
//
// Catatan: blok config `whatsapp` dan `aduan` sudah dipindahkan ke
// bale/frasasti (config/frasasti.php) bersama fitur aduan.
return [
    // Nomor WhatsApp bantuan yang tampil di area guest (format 62…, tanpa "+").
    'support_whatsapp' => env('RAKACA_SUPPORT_WHATSAPP', '6285126061182'),

    // Disk privat untuk berkas pengajuan. Kosong = `s3` di production, `public` di lokal.
    'submission_disk' => env('RAKACA_SUBMISSION_DISK'),

    'ticket' => [
        'auto_cancel_hours' => (int) env('RAKACA_TICKET_AUTO_CANCEL_HOURS', 72),
        'rejection_min_chars' => (int) env('RAKACA_TICKET_REJECTION_MIN_CHARS', 10),
    ],

    // Kalender kerja untuk hitung tenggat SLA. Mengikuti APP_TIMEZONE.
    'sla' => [
        'work_start' => env('RAKACA_SLA_WORK_START', '07:30'),
        'work_end' => env('RAKACA_SLA_WORK_END', '15:45'),
        'work_days' => array_map('intval', explode(',', (string) env('RAKACA_SLA_WORK_DAYS', '1,2,3,4,5'))),
    ],

    // Ringkasan trafik gateway + pemblokiran di dashboard overview.
    // Kosong = kartu menampilkan "belum dikonfigurasi", bukan error.
    'prometheus' => [
        'url' => env('PROMETHEUS_URL'),
        'cache_ttl' => (int) env('PROMETHEUS_CACHE_TTL', 60),
        'timeout' => (int) env('PROMETHEUS_TIMEOUT', 5),
    ],

    // Notifikasi WhatsApp status pengajuan lewat client Wara milik Rakaca.
    'notify' => [
        'enabled' => (bool) env('RAKACA_WA_NOTIFY', false),
        'purpose' => env('RAKACA_WA_PURPOSE', 'rakaca'),
        'client_name' => env('RAKACA_WA_CLIENT_NAME', 'Rakaca (Package)'),
    ],
];
