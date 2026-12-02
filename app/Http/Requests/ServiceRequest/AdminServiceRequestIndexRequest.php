<?php

namespace App\Http\Requests\ServiceRequest;

use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * Daftar pengajuan service di admin app (Laporan > Pengajuan Service).
 */
class AdminServiceRequestIndexRequest extends FormRequest
{
    /**
     * Tab status yang dikenal; "all" = semua.
     *
     * @var list<string>
     */
    public const TABS = ['all', ServiceRequest::STATUS_PENDING, ServiceRequest::STATUS_APPROVED, ServiceRequest::STATUS_COMPLETED];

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
        $tab = $this->query('tab');
        $from = $this->dateParam('from');
        $to = $from ? $this->dateParam('to') : null;

        return [
            'tab' => in_array($tab, self::TABS, true) ? $tab : 'all',
            'from' => $from,
            // Rentang terbalik dianggap satu hari "from"
            'to' => $to !== null && $to >= $from ? $to : null,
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
