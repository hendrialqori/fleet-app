<?php

namespace App\Http\Requests\Driver;

use App\Http\Requests\Concerns\ReadsListFilters;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Daftar pengemudi (Master Data > Pengemudi): filter & pagination di server.
 */
class DriverIndexRequest extends FormRequest
{
    use ReadsListFilters;

    /**
     * Tab status aktif; "all" = semua.
     *
     * @var list<string>
     */
    public const TABS = ['all', 'active', 'inactive'];

    /**
     * Filter dari query string tidak divalidasi ketat; nilai yang tidak dikenal diabaikan di filters().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Filter yang sudah dibersihkan dari ?tab=&q=
     *
     * @return array{tab: string, q: string}
     */
    public function filters(): array
    {
        return [
            'tab' => $this->choiceParam('tab', self::TABS, 'all'),
            'q' => $this->searchParam(),
        ];
    }
}
