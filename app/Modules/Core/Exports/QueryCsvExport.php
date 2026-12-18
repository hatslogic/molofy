<?php

namespace App\Modules\Core\Exports;

use App\Modules\Core\Exports\Concerns\NeutralizesSpreadsheetFormulas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Chunked UTF-8 CSV export base for Eloquent queries.
 *
 * @implements WithMapping<Model>
 */
abstract class QueryCsvExport implements FromQuery, WithCustomChunkSize, WithCustomCsvSettings, WithHeadings, WithMapping
{
    use Exportable;
    use NeutralizesSpreadsheetFormulas;

    /**
     * @param  Builder<covariant Model>  $query
     */
    public function __construct(protected readonly Builder $query) {}

    /**
     * @return Builder<covariant Model>
     */
    public function query(): Builder
    {
        return $this->query;
    }

    /**
     * Resource/attribute key => English header label.
     *
     * @return array<string, string>
     */
    abstract protected function columns(): array;

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(__(...), array_values($this->columns()));
    }

    /**
     * @return array{use_bom: bool}
     */
    public function getCsvSettings(): array
    {
        return ['use_bom' => true];
    }

    /**
     * Number of rows loaded per query chunk.
     */
    public function chunkSize(): int
    {
        return 500;
    }

    /**
     * Download this export as a timestamped CSV file.
     */
    public function downloadCsv(string $basename): BinaryFileResponse
    {
        return $this->download(
            $basename.'-'.now()->format('Y-m-d-His').'.csv',
            Excel::CSV,
        );
    }

    /**
     * Map column keys from a row array through a resolver and formula-safe cells.
     *
     * @param  array<string, mixed>  $row
     * @param  callable(string, mixed): mixed  $resolve
     * @return list<string|int|float>
     */
    protected function cells(array $row, callable $resolve): array
    {
        return array_map(
            fn (string $key): string|int|float => $this->safeCell($resolve($key, $row[$key] ?? null)),
            array_keys($this->columns()),
        );
    }
}
