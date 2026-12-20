<?php

namespace App\Filament\Support;

use DateTimeImmutable;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;

final class ReportWorkbook
{
    public static function create(array $report): string
    {
        $file = tempnam(sys_get_temp_dir(), 'samudera-xlsx-');
        if ($file === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara Excel.');
        }

        $writer = new Writer;
        try {
            $writer->openToFile($file);
            try {
                self::heading($writer, $report, 'Ringkasan', 'Ringkasan Laporan & Statistik', [42, 29, 17, 100]);
                self::row($writer, ['Jenis laporan', 'Jumlah', 'Satuan', 'Cakupan data'], self::header());
                foreach ($report['groups'] as $group) {
                    self::row($writer, [$group['title'], $group['total'], $group['unit'], $group['note']]);
                }
                foreach ($report['groups'] as $group) {
                    $writer->addNewSheetAndMakeItCurrent();
                    self::heading($writer, $report, $group['sheet'] ?? $group['title'], $group['title'], [42, 37, 17, 100]);
                    self::row($writer, ['Rincian', 'Jumlah', 'Satuan', 'Cakupan data'], self::header());
                    foreach ($group['rows'] as [$label, $value]) {
                        self::row($writer, [$label, $value, $group['unit'], $group['note']]);
                    }
                    self::row($writer, ['Total', $group['total'], $group['unit']], (new Style)->setFontBold());
                }
            } finally {
                $writer->close();
            }
        } catch (Throwable $error) {
            unlink($file);
            throw $error;
        }

        return $file;
    }

    private static function heading(Writer $writer, array $report, string $sheet, string $title, array $widths): void
    {
        $writer->getCurrentSheet()->setName($sheet);
        foreach ($widths as $index => $width) {
            $writer->getCurrentSheet()->setColumnWidth($width, $index + 1);
        }
        self::row($writer, ['SAMUDERA', $title], self::header());
        self::row($writer, ['Periode laporan', $report['period']]);
        self::row($writer, ['Dibuat (WIB)', new DateTimeImmutable($report['generated'], new \DateTimeZone(ReportPeriod::TZ))]);
    }

    private static function header(): Style
    {
        return (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('075985')->setShouldWrapText();
    }

    private static function row(Writer $writer, array $values, ?Style $style = null): void
    {
        $writer->addRow(new Row(array_map(static fn ($value) => match (true) {
            // Do not let OpenSpout infer a FormulaCell from any text prefix.
            is_string($value) => new StringCell($value, null),
            $value instanceof DateTimeImmutable => Cell::fromValue($value, (new Style)->setFormat('dd/mm/yyyy hh:mm:ss')),
            default => Cell::fromValue($value, (clone ($style ?? new Style))->setFormat('#,##0')),
        }, $values), $style ?? (new Style)->setShouldWrapText()));
    }
}