<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Carbon;

/**
 * Pembaca filter daftar dari query string. Nilainya tidak divalidasi ketat (halaman GET tidak
 * di-redirect karena error): nilai yang tidak dikenal dianggap tidak ada.
 */
trait ReadsListFilters
{
    /**
     * Kata kunci pencarian yang sudah di-trim; "" jika tidak ada.
     */
    protected function searchParam(string $key = 'q'): string
    {
        $value = $this->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    /**
     * Nilai salah satu dari $allowed, atau $default.
     *
     * @param  list<string>  $allowed
     */
    protected function choiceParam(string $key, array $allowed, string $default): string
    {
        $value = $this->query($key);

        return in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * Tanggal yyyy-mm-dd yang valid (mis. bukan 2026-02-31), atau null.
     */
    protected function dateParam(string $key): ?string
    {
        $value = $this->query($key);

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date !== null && $date->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * Rentang tanggal dari ?from=&to=; rentang terbalik atau tanpa "to" dianggap satu hari "from".
     *
     * @return array{from: string|null, to: string|null}
     */
    protected function dateRangeParams(): array
    {
        $from = $this->dateParam('from');
        $to = $from ? $this->dateParam('to') : null;

        return ['from' => $from, 'to' => $to !== null && $to >= $from ? $to : null];
    }
}
