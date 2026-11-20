<?php

namespace App\Http\Requests\ActivityLog;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ActivityLogIndexRequest extends FormRequest
{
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
        $tab = $this->query('tab');
        $from = $this->dateParam('from');
        $to = $from ? $this->dateParam('to') : null;
        $plates = $this->query('plates');

        return [
            'tab' => in_array($tab, self::TABS, true) ? $tab : 'all',
            'from' => $from,
            // Rentang terbalik dianggap satu hari "from"
            'to' => $to !== null && $to >= $from ? $to : null,
            'plates' => is_array($plates)
                ? array_values(array_filter($plates, fn ($plate) => is_string($plate) && $plate !== ''))
                : [],
        ];
    }

    /**
     * Tanggal yyyy-mm-dd yang valid (mis. bukan 2026-02-31), atau null.
     */
    private function dateParam(string $key): ?string
    {
        $value = $this->query($key);

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date !== null && $date->format('Y-m-d') === $value ? $value : null;
    }
}
