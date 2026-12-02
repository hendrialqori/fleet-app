<?php

namespace App\Http\Requests\FindingReport;

use App\Http\Requests\Concerns\ReadsListFilters;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar laporan temuan: filter rentang tanggal dibuat & pagination di server.
 */
class FindingReportIndexRequest extends FormRequest
{
    use ReadsListFilters;

    /**
     * Filter dari query string tidak divalidasi ketat.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Rentang tanggal dibuat: tanpa parameter = bulan berjalan, ?range=all = semua tanggal (from null),
     * ?from=&to= = rentang tertentu.
     *
     * @return array{from: string|null, to: string|null}
     */
    public function filters(): array
    {
        if ($this->query('range') === 'all') {
            return ['from' => null, 'to' => null];
        }

        $range = $this->dateRangeParams();

        return $range['from'] !== null
            ? $range
            : ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString()];
    }
}
