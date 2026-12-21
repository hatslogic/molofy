<?php

namespace App\Modules\Core\Exports\Concerns;

/**
 * Helpers for spreadsheet-safe cell values shared by CSV/Excel exports.
 */
trait NeutralizesSpreadsheetFormulas
{
    /**
     * Return a spreadsheet-safe cell value.
     */
    protected function safeCell(mixed $value): string|int|float
    {
        return match (true) {
            is_int($value), is_float($value) => $value,
            ! is_string($value) => '',
            $value !== '' && str_contains("=+-@\t\r", $value[0]) => "'".$value,
            default => $value,
        };
    }

    /**
     * Format a boolean as a translated Yes/No label.
     */
    protected function yesNo(mixed $value): string
    {
        return $value ? __('Yes') : __('No');
    }
}
