<?php

namespace SaasCore\Reporting;

/**
 * Hasil laporan terstruktur + ekspor CSV aman formula injection.
 * Satu sumber data yang sama untuk HTML/PDF/XLSX/CSV/print.
 */
final class ReportResult
{
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly array $columns,
        public readonly array $rows,
        public readonly array $numericColumns = [],
        public readonly array $totals = [],
        public readonly array $meta = [],
    ) {}

    public function rowCount(): int
    {
        return count($this->rows);
    }

    public function toCsv(): string
    {
        $safe = static function ($value) {
            if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
                return "'".$value;
            }

            return $value;
        };
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_map($safe, $this->columns));
        foreach ($this->rows as $row) {
            fputcsv($fh, array_map($safe, $row));
        }
        if ($this->totals !== []) {
            fputcsv($fh, []);
            fputcsv($fh, ['TOTAL']);
            foreach ($this->totals as $key => $value) {
                fputcsv($fh, [$key, $value]);
            }
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return (string) $csv;
    }
}
