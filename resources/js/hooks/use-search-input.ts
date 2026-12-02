import { useEffect, useRef, useState } from 'react';

import { useDebouncedValue } from '@/hooks/use-debounced-value';

// Jeda setelah berhenti mengetik sebelum pencarian dikirim ke server
const SEARCH_DEBOUNCE_MS = 300;

/**
 * Input pencarian untuk daftar yang difilter di server: nilai input berubah langsung,
 * sedangkan `onSearch` baru dipanggil setelah pengguna berhenti mengetik dan kata kuncinya berubah.
 *
 * @param applied kata kunci yang sedang diterapkan server (prop `filters.q`)
 * @param onSearch kirim kata kunci baru (sudah di-trim), biasanya visit({ ...filters, q })
 * @example
 * const search = useSearchInput(filters.q, (q) => visit({ ...filters, q }));
 * <SearchInput value={search.value} onChange={search.setValue} />
 */
export function useSearchInput(applied: string, onSearch: (q: string) => void) {
    const [value, setValue] = useState(applied);
    const debounced = useDebouncedValue(value, SEARCH_DEBOUNCE_MS);
    // Kata kunci terakhir yang dikirim, agar nilai yang sama (mis. hanya beda spasi) tidak dikirim ulang
    const lastSent = useRef(applied);
    // Selalu memanggil onSearch terbaru, yang membawa filter lain yang sedang aktif
    const onSearchRef = useRef(onSearch);
    onSearchRef.current = onSearch;

    useEffect(() => {
        const q = debounced.trim();

        if (q === lastSent.current) return;

        lastSent.current = q;
        onSearchRef.current(q);
    }, [debounced]);

    return {
        value,
        setValue,
        // Kosongkan input tanpa memicu pencarian; dipakai saat filter di-reset lewat visit lain
        clear: () => {
            setValue('');
            lastSent.current = '';
        },
    };
}
