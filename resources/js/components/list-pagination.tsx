import { ChevronLeft, ChevronRight } from 'lucide-react';

import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/pagination';

type ListPaginationProps = {
    page: Omit<Paginated<unknown>, 'data'>;
    // Kata benda untuk teks ringkasan, contoh "log" -> "Menampilkan 1-15 dari 40 log"
    noun: string;
    onPageChange: (page: number) => void;
    disabled?: boolean;
};

// Footer tabel list yang datanya dipaginasi di server: ringkasan jumlah + tombol halaman sebelumnya/berikutnya
export function ListPagination({ page, noun, onPageChange, disabled = false }: ListPaginationProps) {
    const summary =
        page.from && page.to ? `Menampilkan ${page.from}–${page.to} dari ${page.total} ${noun}` : `Menampilkan 0 dari ${page.total} ${noun}`;

    return (
        <footer className="text-muted-foreground flex flex-wrap items-center justify-between gap-3 border-t border-[#F0F0F2] px-5 py-3 text-sm">
            <span>{summary}</span>
            {page.last_page > 1 && (
                <nav aria-label="Halaman" className="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="text-foreground"
                        disabled={disabled || page.current_page <= 1}
                        onClick={() => onPageChange(page.current_page - 1)}
                    >
                        <ChevronLeft />
                        Sebelumnya
                    </Button>
                    <span aria-current="page">
                        Halaman {page.current_page} dari {page.last_page}
                    </span>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        className="text-foreground"
                        disabled={disabled || page.current_page >= page.last_page}
                        onClick={() => onPageChange(page.current_page + 1)}
                    >
                        Berikutnya
                        <ChevronRight />
                    </Button>
                </nav>
            )}
        </footer>
    );
}
