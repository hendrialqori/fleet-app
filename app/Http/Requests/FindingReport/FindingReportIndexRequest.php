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
     * Rentang tanggal dibuat dari ?from=&to=; tanpa parameter = semua tanggal (from null).
     *
     * @return array{from: string|null, to: string|null}
     */
    public function filters(): array
    {
        return $this->dateRangeParams();
    }
}
