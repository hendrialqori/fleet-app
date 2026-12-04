<?php

namespace App\Http\Requests\ServiceRequest;

use App\Http\Requests\Concerns\ReadsListFilters;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar pengajuan service di admin app (Laporan > Pengajuan Service).
 */
class AdminServiceRequestIndexRequest extends FormRequest
{
    use ReadsListFilters;

    /**
     * Tab status yang dikenal; "all" = semua.
     *
     * @var list<string>
     */
    public const TABS = ['all', ServiceRequest::STATUS_PENDING, ServiceRequest::STATUS_APPROVED, ServiceRequest::STATUS_COMPLETED, ServiceRequest::STATUS_REJECTED];

    /**
     * Filter dari query string tidak divalidasi ketat (halaman GET tidak di-redirect karena error);
     * nilai yang tidak dikenal diabaikan di filters().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Filter yang sudah dibersihkan dari ?tab=&from=&to= (rentang tanggal service).
     *
     * @return array{tab: string, from: string|null, to: string|null}
     */
    public function filters(): array
    {
        return [
            'tab' => $this->choiceParam('tab', self::TABS, 'all'),
            ...$this->dateRangeParams(),
        ];
    }
}
