<?php

namespace App\Models\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Filter tanggal (zona waktu aplikasi) yang tetap memakai index kolomnya.
 *
 * whereDate() membungkus kolom dengan DATE(...) sehingga MySQL tidak bisa memakai index dan memindai
 * seluruh tabel. Scope ini membandingkan kolom apa adanya dengan rentang setengah terbuka
 * [awal hari $from, awal hari setelah $to), sehingga cocok untuk kolom datetime maupun date, di MySQL dan SQLite.
 */
trait FiltersByDay
{
    /**
     * Baris dengan tanggal $column dari $from sampai $to (inklusif); $to null berarti satu hari $from.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWhereDayBetween(Builder $query, string $column, CarbonInterface|string $from, CarbonInterface|string|null $to = null): void
    {
        $query->where($column, '>=', self::startOfDay($from))
            ->where($column, '<', self::startOfDay($to ?? $from)->addDay());
    }

    /**
     * Baris dengan tanggal $column sejak $from (inklusif).
     *
     * @param  Builder<static>  $query
     */
    public function scopeWhereDayFrom(Builder $query, string $column, CarbonInterface|string $from): void
    {
        $query->where($column, '>=', self::startOfDay($from));
    }

    private static function startOfDay(CarbonInterface|string $date): Carbon
    {
        return Carbon::parse($date instanceof CarbonInterface ? $date->toDateString() : $date)->startOfDay();
    }
}
