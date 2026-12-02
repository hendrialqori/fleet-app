import { Play, Volume2 } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DEFAULT_PUSH_SOUND, getPushSound, playPushSound, PUSH_SOUNDS, setPushSound, type PushSound } from '@/lib/push-sound';

/**
 * Pilihan suara notifikasi untuk browser ini (disimpan di browser, bukan di server).
 */
export function SoundPicker() {
    const [sound, setSound] = useState<PushSound>(DEFAULT_PUSH_SOUND);

    useEffect(() => {
        getPushSound().then(setSound);
    }, []);

    const change = (value: string) => {
        const next = value as PushSound;
        setSound(next);
        setPushSound(next);
        playPushSound(next);
    };

    return (
        <div className="border-t border-[#F0F0F2] px-5 py-4">
            <div className="flex flex-wrap items-center gap-4">
                <span aria-hidden className="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded-xl">
                    <Volume2 className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <label htmlFor="push-sound" className="text-sm font-medium">
                        Suara notifikasi
                    </label>
                    <p className="text-muted-foreground text-sm">
                        Diputar saat ada tab aplikasi yang terbuka. Jika semua tab ditutup, yang terdengar suara bawaan sistem.
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <Select value={sound} onValueChange={change}>
                        <SelectTrigger id="push-sound" className="w-40">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {PUSH_SOUNDS.map((option) => (
                                <SelectItem key={option.value} value={option.value}>
                                    {option.label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label="Putar suara"
                        disabled={sound === 'system'}
                        onClick={() => playPushSound(sound)}
                    >
                        <Play />
                    </Button>
                </div>
            </div>
        </div>
    );
}
