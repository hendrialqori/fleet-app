<?php

namespace App\Http\Requests\DriverLog;

use App\Http\Requests\Concerns\ReadsListFilters;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DriverLogIndexRequest extends FormRequest
{
    use ReadsListFilters;

    /**
     * Tab status pengisian BBM yang dikenal.
     *
     * @var list<string>
     */
    public const TABS = ['all', 'refueled', 'not-refueled'];

    /**
     * Filter daftar log berasal dari query string yang bisa diketik/dibagikan, jadi tidak divalidasi ketat
     * (halaman GET tidak di-redirect karena error); nilai yang tidak dikenal diabaikan di filters().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Filter yang sudah dibersihkan dari ?tab=&from=&to=&plates[]=
     *
     * @return array{tab: string, from: string|null, to: string|null, plates: list<string>}
     */
    public function filters(): array
    {
        $plates = $this->query('plates');

        return [
            'tab' => $this->choiceParam('tab', self::TABS, 'all'),
            ...$this->dateRangeParams(),
            'plates' => is_array($plates)
                ? array_values(array_filter($plates, fn ($plate) => is_string($plate) && $plate !== ''))
                : [],
        ];
    }
}
