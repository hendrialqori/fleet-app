<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Jumlah per tab status aktif (semua / aktif / belum aktif) untuk halaman daftar user & driver,
 * dihitung dalam satu query (bukan satu query per tab).
 */
final class ActiveCounts
{
    /**
     * @param  Builder<*>  $query  daftar yang sudah difilter (pencarian, role, dst.)
     * @param  string  $column  kolom penanda aktif; terisi = aktif (sama dengan scopeVerified() modelnya)
     * @return array{all: int, active: int, inactive: int}
     */
    public static function of(Builder $query, string $column): array
    {
        $row = $query->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when {$query->getQuery()->getGrammar()->wrap($column)} is not null then 1 else 0 end) as active")
            ->first();

        $total = (int) $row->total;
        $active = (int) $row->active;

        return ['all' => $total, 'active' => $active, 'inactive' => $total - $active];
    }
}
