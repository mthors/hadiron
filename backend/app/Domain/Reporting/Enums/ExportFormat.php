<?php

namespace App\Domain\Reporting\Enums;

enum ExportFormat: string
{
    case XLSX = 'XLSX';
    case CSV = 'CSV';
    case PDF = 'PDF';

    public static function options(): array
    {
        return [
            self::XLSX->value => 'Excel (XLSX)',
            self::CSV->value => 'CSV',
            self::PDF->value => 'PDF',
        ];
    }
}
