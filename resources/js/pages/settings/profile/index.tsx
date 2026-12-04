import { useCallback, useState } from 'react';

import { PageHeader } from '@/components/page-header';
import AppMainLayout from '@/layouts/app/app-main-layout';
import type { Profile } from '@/types/profile';
import { AccountSection } from './components/account-section';
import { ActivitySection } from './components/activity-section';
import { PasswordSection } from './components/password-section';

type PageProps = {
    profile: Profile;
};

export default function Page({ profile }: PageProps) {
    // Naik setiap nama/password tersimpan, untuk memuat ulang kolom aktivitas
    const [activityVersion, setActivityVersion] = useState(0);
    const reloadActivity = useCallback(() => setActivityVersion((version) => version + 1), []);

    return (
        <AppMainLayout>
            {/* Latar abu-abu memenuhi area konten: selebar (layout memberi margin mx-5) dan setinggi sisa layar (flex-1) */}
            <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex max-w-6xl flex-col gap-6">
                    <PageHeader breadcrumb={['Pengaturan', 'Profil']} title="Profil" description="Data akun, password, dan aktivitas Anda" />

                    {/* Layar lebar: pengaturan di kiri, aktivitas di kanan; layar kecil: aktivitas di bawah */}
                    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)]">
                        <div className="flex min-w-0 flex-col gap-6">
                            <AccountSection profile={profile} onSaved={reloadActivity} />
                            <PasswordSection onSaved={reloadActivity} />
                        </div>
                        <ActivitySection key={activityVersion} />
                    </div>
                </div>
            </div>
        </AppMainLayout>
    );
}
