<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Bentuk prop daftar berhalaman untuk Inertia (tipe Paginated<T> di resources/js/types/pagination.ts).
 */
final class Pagination
{
    /**
     * @template TItem
     *
     * @param  LengthAwarePaginator<int, TItem>  $page
     * @param  callable(TItem): array<string, mixed>  $map  bentuk satu baris
     * @return array{data: list<array<string, mixed>>, current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}
     */
    public static function props(LengthAwarePaginator $page, callable $map): array
    {
        return [
            'data' => array_map($map, $page->items()),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
        ];
    }

    /**
     * Halaman yang diminta melewati halaman terakhir (mis. setelah menghapus baris terakhir di halaman terakhir);
     * controller lalu me-redirect ke halaman terakhir.
     *
     * @param  LengthAwarePaginator<int, mixed>  $page
     */
    public static function isOutOfRange(LengthAwarePaginator $page): bool
    {
        return $page->isEmpty() && $page->currentPage() > 1 && $page->total() > 0;
    }
}
