import { ActivityLogList } from '@/components/activity-log-list';
import { useActivityLogs } from '@/hooks/use-activity-logs';

/**
 * Kolom "Aktivitas saya": log aktivitas akun sendiri, terbaru di atas, 20 per halaman.
 * Halaman memasang ulang komponen ini (key) setelah nama/password disimpan agar entri barunya langsung tampil.
 */
export function ActivitySection() {
    const activity = useActivityLogs(route('settings.profile.activity-logs'));
    const firstLoad = activity.loading && activity.logs.length === 0;

    return (
        <section
            aria-labelledby="activity-title"
            className="flex flex-col overflow-hidden rounded-2xl border border-[#ECECEF] bg-white lg:sticky lg:top-20 lg:max-h-[calc(100svh-7rem)]"
        >
            <header className="border-b border-[#ECECEF] px-5 py-4">
                <h2 id="activity-title" className="font-heading font-medium">
                    Aktivitas saya
                </h2>
                <p className="text-muted-foreground text-sm">{firstLoad ? 'Memuat...' : `${activity.total} aktivitas tercatat`}</p>
            </header>

            {/* Daftar digulir di dalam kartu agar kartu tidak lebih tinggi dari layar */}
            <div className="max-h-[28rem] overflow-y-auto lg:max-h-none lg:flex-1">
                <ActivityLogList {...activity} />
            </div>
        </section>
    );
}
