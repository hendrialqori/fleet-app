import { usePage } from '@inertiajs/react';
import { format, parseISO } from 'date-fns';
import { id } from 'date-fns/locale';
import { Moon, Sun, Sunrise, Sunset, type LucideIcon } from 'lucide-react';

import type { SharedData } from '@/types';
import { IconChip, type DashboardTone } from './dashboard-panel';

type Greeting = { text: string; icon: LucideIcon; tone: DashboardTone };

// Salam mengikuti jam perangkat (pengguna berada di zona WIB), lengkap dengan ikon waktunya
function greeting(hour: number): Greeting {
    if (hour >= 4 && hour < 11) return { text: 'Selamat pagi', icon: Sunrise, tone: 'amber' };
    if (hour >= 11 && hour < 15) return { text: 'Selamat siang', icon: Sun, tone: 'amber' };
    if (hour >= 15 && hour < 18) return { text: 'Selamat sore', icon: Sunset, tone: 'orange' };
    return { text: 'Selamat malam', icon: Moon, tone: 'indigo' };
}

// Sambutan di atas dashboard: salam + nama user, lalu tanggal hari ini dari server (zona waktu aplikasi)
export function WelcomeHeader({ today }: { today: string }) {
    const { auth } = usePage<SharedData>().props;
    const { text, icon, tone } = greeting(new Date().getHours());

    return (
        <header className="flex items-center gap-4">
            <IconChip icon={icon} tone={tone} className="size-12" />
            <div>
                <h1 className="font-heading text-xl font-medium">
                    {text}, {auth.user?.name}
                </h1>
                <p className="text-muted-foreground text-sm">{format(parseISO(today), 'EEEE, d MMMM yyyy', { locale: id })}</p>
            </div>
        </header>
    );
}
