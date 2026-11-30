import { router } from '@inertiajs/react';
import { BellOff, BellRing, ClipboardList, Laptop, Loader2, Send, Trash2 } from 'lucide-react';
import { useCallback, useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/hooks/use-permission';
import { usePushSubscription, type PushStatus } from '@/hooks/use-push-subscription';
import { formatDateTime, formatRelative } from '@/lib/format';
import { sendTestPush, type PushTestResult } from '@/lib/push';
import type { PushDevice } from '@/types/push';
import { SoundPicker } from './sound-picker';

const STATUS_TEXT: Record<PushStatus, string> = {
    unsupported: 'Browser ini tidak mendukung notifikasi, atau notifikasi belum diatur di server.',
    loading: 'Memeriksa status notifikasi…',
    denied: 'Notifikasi diblokir browser. Izinkan lewat ikon gembok di address bar, lalu muat ulang halaman.',
    on: 'Aktif. Notifikasi tetap muncul walau tab aplikasi ditutup, selama browser berjalan.',
    off: 'Belum aktif di browser ini.',
};

/**
 * Pengaturan notifikasi browser (Web Push): aktif/nonaktif untuk browser ini, kirim uji, dan daftar perangkat.
 */
export function BrowserNotificationSection({ devices }: { devices: PushDevice[] }) {
    const { can } = usePermission();
    const reloadDevices = useCallback(() => router.reload({ only: ['devices'] }), []);
    const { status, endpoint, error, enable, disable } = usePushSubscription(reloadDevices);

    // Notifikasi yang ada saat ini hanya untuk log driver baru
    const canReceive = can('driver-logs:read');
    const on = status === 'on';

    return (
        <section aria-labelledby="browser-notification-title" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
            <header className="border-b border-[#ECECEF] px-5 py-4">
                <h2 id="browser-notification-title" className="font-heading font-medium">
                    Notifikasi browser
                </h2>
                <p className="text-muted-foreground text-sm">Kabar penting muncul sebagai notifikasi di komputer atau HP Anda.</p>
            </header>

            {!canReceive ? (
                <p className="text-muted-foreground px-5 py-6 text-sm">Belum ada notifikasi browser untuk akses akun Anda.</p>
            ) : (
                <>
                    <div className="flex flex-wrap items-center gap-4 px-5 py-4">
                        <span aria-hidden className="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded-xl">
                            {on ? <BellRing className="text-primary size-5" /> : <BellOff className="size-5" />}
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-medium">Browser ini</p>
                            <p className="text-muted-foreground text-sm">{STATUS_TEXT[status]}</p>
                            {error && <p className="text-destructive mt-1 text-sm">{error}</p>}
                        </div>
                        {(on || status === 'off' || status === 'loading') && (
                            <Button
                                type="button"
                                variant={on ? 'outline' : 'default'}
                                disabled={status === 'loading'}
                                onClick={on ? disable : enable}
                            >
                                {status === 'loading' && <Loader2 className="animate-spin" />}
                                {on ? 'Matikan' : 'Aktifkan'}
                            </Button>
                        )}
                    </div>

                    <SoundPicker />

                    <div className="border-t border-[#F0F0F2] px-5 py-4">
                        <p className="text-muted-foreground mb-3 text-xs font-medium tracking-wide uppercase">Yang dikirim</p>
                        <div className="flex items-start gap-3">
                            <span aria-hidden className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <ClipboardList className="size-4" />
                            </span>
                            <div>
                                <p className="text-sm font-medium">Log driver baru</p>
                                <p className="text-muted-foreground text-sm">Saat pengemudi mengisi log hari ini dari aplikasi pengemudi.</p>
                            </div>
                        </div>
                    </div>

                    <DeviceList devices={devices} currentEndpoint={endpoint} />
                </>
            )}
        </section>
    );
}

function DeviceList({ devices, currentEndpoint }: { devices: PushDevice[]; currentEndpoint: string | null }) {
    const [testing, setTesting] = useState(false);
    const [testResult, setTestResult] = useState<PushTestResult | 'error' | null>(null);

    const runTest = async () => {
        setTesting(true);
        setTestResult(null);
        try {
            setTestResult(await sendTestPush());
            // Perangkat yang langganannya mati sudah dihapus server
            router.reload({ only: ['devices'] });
        } catch {
            setTestResult('error');
        } finally {
            setTesting(false);
        }
    };

    const removeDevice = (device: PushDevice) =>
        router.delete(route('push-subscriptions.devices.destroy', device.id), { preserveScroll: true, only: ['devices'] });

    return (
        <div className="border-t border-[#F0F0F2]">
            <div className="flex flex-wrap items-center justify-between gap-3 px-5 pt-4">
                <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">Perangkat terdaftar ({devices.length})</p>
                <Button type="button" variant="outline" size="sm" disabled={testing || devices.length === 0} onClick={runTest}>
                    {testing ? <Loader2 className="animate-spin" /> : <Send />}
                    Kirim notifikasi uji
                </Button>
            </div>

            {testResult && <TestResultMessage result={testResult} />}

            {devices.length === 0 ? (
                <p className="text-muted-foreground px-5 py-4 text-sm">Belum ada perangkat. Aktifkan notifikasi di browser yang Anda pakai.</p>
            ) : (
                <ul className="divide-y divide-[#F0F0F2] px-5 pb-2">
                    {devices.map((device) => {
                        const isCurrent = device.endpoint === currentEndpoint;

                        return (
                            <li key={device.id} className="flex items-center gap-3 py-3">
                                <Laptop className="text-muted-foreground size-4 shrink-0" aria-hidden />
                                <div className="min-w-0 flex-1">
                                    <p className="flex items-center gap-2 text-sm font-medium">
                                        {device.label}
                                        {isCurrent && <Badge variant="secondary">Browser ini</Badge>}
                                    </p>
                                    <p className="text-muted-foreground text-xs" title={formatDateTime(device.created_at)}>
                                        Terdaftar {formatRelative(device.created_at).toLowerCase()}
                                    </p>
                                </div>
                                {/* Browser ini dimatikan lewat tombol Matikan di atas agar langganan di browser ikut dilepas */}
                                {!isCurrent && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Hapus ${device.label}`}
                                        onClick={() => removeDevice(device)}
                                    >
                                        <Trash2 />
                                    </Button>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}

function TestResultMessage({ result }: { result: PushTestResult | 'error' }) {
    if (result === 'error') {
        return <p className="text-destructive px-5 pt-3 text-sm">Gagal mengirim notifikasi uji. Coba lagi.</p>;
    }

    if (result.sent === 0) {
        return (
            <p className="text-destructive px-5 pt-3 text-sm">
                Tidak ada perangkat yang berhasil dikirimi. Aktifkan ulang notifikasi di browser ini.
            </p>
        );
    }

    return (
        <p className="text-muted-foreground px-5 pt-3 text-sm">
            Terkirim ke {result.sent} perangkat{result.expired > 0 && `, ${result.expired} perangkat kedaluwarsa dihapus`}. Jika tidak muncul, periksa
            pengaturan notifikasi Windows/HP (mis. mode Jangan Ganggu) dan izin notifikasi browser.
        </p>
    );
}
