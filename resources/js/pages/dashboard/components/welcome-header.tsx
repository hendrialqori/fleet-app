import { usePage } from '@inertiajs/react';
import { format, parseISO } from 'date-fns';
import { id } from 'date-fns/locale';

import type { SharedData } from '@/types';

// Salam mengikuti jam perangkat (pengguna berada di zona WIB)
function greeting(hour: number): string {
    if (hour >= 4 && hour < 11) return 'Selamat pagi';
    if (hour >= 11 && hour < 15) return 'Selamat siang';
    if (hour >= 15 && hour < 18) return 'Selamat sore';
    return 'Selamat malam';
}

// Sambutan di atas dashboard: salam + nama user, lalu tanggal hari ini dari server (zona waktu aplikasi)
export function WelcomeHeader({ today }: { today: string }) {
    const { auth } = usePage<SharedData>().props;

    return (
        <header>
            <h1 className="font-heading text-xl font-medium">
                {greeting(new Date().getHours())}, {auth.user?.name}
            </h1>
            <p className="text-muted-foreground text-sm">{format(parseISO(today), 'EEEE, d MMMM yyyy', { locale: id })}</p>
        </header>
    );
}
