import { useEffect, useState } from 'react';

/**
 * Nilai yang baru ikut berubah setelah `value` tidak berubah selama `delay` ms.
 *
 * @example const debouncedQuery = useDebouncedValue(query, 200);
 */
export function useDebouncedValue<T>(value: T, delay: number): T {
    const [debounced, setDebounced] = useState(value);

    useEffect(() => {
        const timer = setTimeout(() => setDebounced(value), delay);

        return () => clearTimeout(timer);
    }, [value, delay]);

    return debounced;
}
