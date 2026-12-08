<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class ExcelExport
{
    /**
     * Unduh data sebagai .xlsx (OpenSpout). Kalau tidak tersedia/gagal, otomatis jadi CSV yang bisa dibuka di Excel.
     *
     * @param  array<int, string>  $headings
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $baseName, array $headings, iterable $rows)
    {
        // Cegah rumus Excel dari isi sel (diawali = + - @)
        $clean = fn (array $row) => array_map(
            fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v,
            $row
        );

        if (class_exists(\OpenSpout\Writer\XLSX\Writer::class)) {
            try {
                File::ensureDirectoryExists(storage_path('app/tmp'));
                $path = storage_path('app/tmp/' . uniqid('export_', true) . '.xlsx');

                $writer = new \OpenSpout\Writer\XLSX\Writer();
                $writer->openToFile($path);
                $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(
                    $headings,
                    (new \OpenSpout\Common\Entity\Style\Style())->setFontBold()
                ));

                foreach ($rows as $row) {
                    $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues($clean($row)));
                }

                $writer->close();

                return response()->download($path, $baseName . '.xlsx')->deleteFileAfterSend(true);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->streamDownload(function () use ($headings, $rows, $clean) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headings);

            foreach ($rows as $row) {
                fputcsv($out, $clean($row));
            }

            fclose($out);
        }, $baseName . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}