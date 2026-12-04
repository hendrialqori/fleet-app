import { CheckCircle2 } from 'lucide-react';

// Tanda berhasil di samping tombol simpan; hilang lagi saat isian diubah
export function SavedMessage({ children }: { children: React.ReactNode }) {
    return (
        <p role="status" className="flex items-center gap-1.5 text-sm text-green-600">
            <CheckCircle2 aria-hidden className="size-4" />
            {children}
        </p>
    );
}
