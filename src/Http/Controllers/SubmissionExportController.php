<?php

namespace Paparee\Rakaca\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\LazyCollection;
use Paparee\Rakaca\Models\RakacaSubmission;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionExportController
{
    /** @var array<int, string> */
    private const HEADERS = [
        'Kode',
        'Layanan',
        'Form',
        'Pemohon',
        'Status',
        'Dibuat',
        'Berkas Final',
        'Target SLA (hari kerja)',
        'Tenggat SLA',
        'Selesai',
        'Status SLA',
    ];

    public function download(string $format): Response|StreamedResponse
    {
        $rows = RakacaSubmission::query()
            ->with(['form.service', 'user', 'response'])
            ->latest('created_at')
            ->orderBy('id')
            ->lazy(500)
            // Teks berawalan = + - @ dibaca sebagai rumus oleh aplikasi spreadsheet.
            ->map(fn (RakacaSubmission $submission): array => array_map(fn ($value) => is_string($value) ? preg_replace('/^[=+\-@\t\r](?=.)/s', "'$0", $value) : $value, [
                $submission->code,
                $submission->form?->service?->name ?? '-',
                $submission->form?->name ?? '-',
                $submission->user?->name ?? '-',
                $submission->statusLabel,
                $submission->created_at?->format('Y-m-d H:i'),
                $submission->files_finalized_at?->format('Y-m-d H:i'),
                $submission->sla_target_days,
                $submission->sla_due_at?->format('Y-m-d H:i'),
                $submission->response?->resolved_at?->format('Y-m-d H:i'),
                $submission->slaLabel() ?? '-',
            ]));

        return $format === 'xlsx'
            ? $this->xlsx($rows)
            : $this->csv($rows);
    }

    /**
     * @param  LazyCollection<int, array<int, mixed>>  $rows
     */
    private function csv(LazyCollection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADERS);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 'rakaca-submissions-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  LazyCollection<int, array<int, mixed>>  $rows
     */
    private function xlsx(LazyCollection $rows): Response
    {
        // shortcut: PhpSpreadsheet menahan semua sel di memori, ganti ke penulis streaming bila datanya puluhan ribu.
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([self::HEADERS, ...$rows]);

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();

        $spreadsheet->disconnectWorksheets();

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="rakaca-submissions-'.now()->format('Ymd-His').'.xlsx"',
        ]);
    }
}
