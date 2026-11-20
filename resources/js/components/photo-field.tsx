import { ImageUp, X } from 'lucide-react';
import { useEffect, useMemo, useRef } from 'react';

import { PhotoAvatar } from '@/components/photo-avatar';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldLabel } from '@/components/ui/field';
import { MAX_PHOTO_MB, PHOTO_TYPES } from '@/lib/photo';

type PhotoFieldProps = {
    id: string;
    // File baru yang dipilih (belum diunggah)
    file: File | null;
    // Foto yang sudah tersimpan; null jika tidak ada atau ditandai untuk dihapus
    currentUrl: string | null;
    alt: string;
    fallback: React.ReactNode;
    // Default "Foto (opsional)"
    label?: string;
    // Batas ukuran yang ditampilkan di keterangan; default MAX_PHOTO_MB (2 MB)
    maxMb?: number;
    // Tombol hapus ditampilkan jika ada pratinjau dan removable true (default);
    // false misalnya saat foto tersimpan hanya boleh diganti, bukan dihapus
    removable?: boolean;
    // Default "Hapus foto"; contoh "Batalkan" untuk membatalkan foto baru yang dipilih
    removeLabel?: string;
    error?: string;
    onSelect: (file: File) => void;
    onRemove: () => void;
};

// Pilih foto (opsional) dengan pratinjau, untuk form yang mengunggah foto
export function PhotoField({
    id,
    file,
    currentUrl,
    alt,
    fallback,
    label = 'Foto (opsional)',
    maxMb = MAX_PHOTO_MB,
    removable = true,
    removeLabel = 'Hapus foto',
    error,
    onSelect,
    onRemove,
}: PhotoFieldProps) {
    const inputRef = useRef<HTMLInputElement>(null);

    // URL pratinjau file lokal dilepas lagi saat file berganti / komponen dilepas
    const fileUrl = useMemo(() => (file ? URL.createObjectURL(file) : null), [file]);
    useEffect(() => () => void (fileUrl && URL.revokeObjectURL(fileUrl)), [fileUrl]);

    const preview = fileUrl ?? currentUrl;

    const handleChange = (event: React.ChangeEvent<HTMLInputElement>) => {
        const selected = event.target.files?.[0];
        if (selected) onSelect(selected);
        // Kosongkan agar file yang sama bisa dipilih lagi setelah dihapus
        event.target.value = '';
    };

    return (
        <Field data-invalid={!!error}>
            <FieldLabel htmlFor={id}>{label}</FieldLabel>
            <div className="flex items-center gap-4">
                <PhotoAvatar src={preview} alt={alt} fallback={fallback} className="size-16" />
                <div className="flex flex-wrap gap-2">
                    <Button type="button" variant="outline" size="sm" onClick={() => inputRef.current?.click()}>
                        <ImageUp />
                        {preview ? 'Ganti foto' : 'Pilih foto'}
                    </Button>
                    {preview && removable && (
                        <Button type="button" variant="ghost" size="sm" onClick={onRemove}>
                            <X />
                            {removeLabel}
                        </Button>
                    )}
                </div>
                <input ref={inputRef} id={id} type="file" accept={PHOTO_TYPES.join(',')} className="hidden" onChange={handleChange} />
            </div>
            <FieldDescription>JPG, PNG, atau WEBP, maksimal {maxMb} MB</FieldDescription>
            {error && <FieldError>{error}</FieldError>}
        </Field>
    );
}
