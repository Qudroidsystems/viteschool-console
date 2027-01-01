<?php

namespace App\Support;

/** A download that Excel opens correctly. */
class Csv
{
    public static function download(string $name, iterable $lines)
    {
        return response()->streamDownload(function () use ($lines) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the letters correctly
            foreach ($lines as $line) {
                // A name that starts like a formula must not run in a spreadsheet.
                fputcsv($out, array_map(fn ($v) => is_string($v) && ! is_numeric($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $line), ',', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
