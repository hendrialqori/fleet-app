import { ImageOff } from 'lucide-react';

import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import type { DriverLog } from '@/types/driver-log';
import { PHOTO_GROUPS, photoLabel, photoState, type PhotoState } from '../lib/photos';
import type { DriverLogPhotoField } from '../schema/driver-log';

type LogPhotoStripProps = {
    log: DriverLog;
    // Buka galeri pratinjau log ini, mulai dari foto yang diklik
    onPreview: (preview: { log: DriverLog; key: DriverLogPhotoField }) => void;
};

const SLOT = 'size-9 shrink-0 overflow-hidden rounded-md';

// Isi tooltip & label pembaca layar, contoh "Odometer akhir belum diunggah"
const slotTitle = (key: DriverLogPhotoField, state: PhotoState) =>
    state === 'present' ? photoLabel(key) : state === 'missing' ? `${photoLabel(key)} belum diunggah` : `${photoLabel(key)}: tidak mengisi BBM`;

/**
 * Foto bukti satu log dalam satu kolom: pasangan odometer lalu pasangan BBM, dipisah garis tipis.
 * Foto wajib yang belum ada ditandai kotak putus-putus kuning; pasangan BBM yang tidak perlu ditandai "–".
 * Setiap kotak punya tooltip nama foto (TooltipProvider dipasang SidebarProvider di AppMainLayout;
 * isi tooltip baru dirender saat terbuka, jadi ringan walau ada puluhan di tabel).
 */
export function LogPhotoStrip({ log, onPreview }: LogPhotoStripProps) {
    return (
        <div className="flex items-center gap-2.5">
            {PHOTO_GROUPS.map((group, index) => (
                <div key={group.label} className={cn('flex gap-1', index > 0 && 'border-l pl-2.5')}>
                    {group.keys.map((key) => {
                        const state = photoState(log, key);
                        const title = slotTitle(key, state);

                        return (
                            <Tooltip key={key}>
                                <TooltipTrigger asChild>
                                    {state === 'present' ? (
                                        <button
                                            type="button"
                                            aria-label={`Lihat foto ${title}`}
                                            onClick={() => onPreview({ log, key })}
                                            className={cn(
                                                SLOT,
                                                'bg-muted focus-visible:ring-ring/50 cursor-zoom-in border outline-none hover:opacity-80 focus-visible:ring-2',
                                            )}
                                        >
                                            {/* lazy + async: foto di luar layar tidak dimuat dulu dan decoding tidak menahan render */}
                                            <img
                                                src={log.thumbnails[key] ?? log.photos[key] ?? undefined}
                                                alt=""
                                                loading="lazy"
                                                decoding="async"
                                                className="h-full w-full object-cover"
                                            />
                                        </button>
                                    ) : state === 'missing' ? (
                                        <span
                                            aria-label={title}
                                            className={cn(
                                                SLOT,
                                                'flex items-center justify-center border border-dashed border-amber-400 bg-amber-50 text-amber-600',
                                            )}
                                        >
                                            <ImageOff className="size-3.5" />
                                        </span>
                                    ) : (
                                        <span
                                            aria-label={title}
                                            className={cn(SLOT, 'text-muted-foreground flex items-center justify-center bg-[#F4F4F5] text-xs')}
                                        >
                                            –
                                        </span>
                                    )}
                                </TooltipTrigger>
                                <TooltipContent side="top" sideOffset={4}>
                                    {title}
                                </TooltipContent>
                            </Tooltip>
                        );
                    })}
                </div>
            ))}
        </div>
    );
}
