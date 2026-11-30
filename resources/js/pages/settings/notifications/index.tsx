import { PageHeader } from '@/components/page-header';
import AppMainLayout from '@/layouts/app/app-main-layout';
import type { PushDevice } from '@/types/push';
import { BrowserNotificationSection } from './components/browser-notification-section';

type PageProps = {
    devices: PushDevice[];
};

export default function Page({ devices }: PageProps) {
    return (
        <AppMainLayout>
            {/* Latar abu-abu memenuhi area konten: selebar (layout memberi margin mx-5) dan setinggi sisa layar (flex-1) */}
            <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex max-w-3xl flex-col gap-6">
                    <PageHeader
                        breadcrumb={['Pengaturan', 'Notifikasi']}
                        title="Notifikasi"
                        description="Atur notifikasi yang Anda terima dari aplikasi ini"
                    />

                    <BrowserNotificationSection devices={devices} />
                </div>
            </div>
        </AppMainLayout>
    );
}
