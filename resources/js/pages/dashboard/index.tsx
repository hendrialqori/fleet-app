import { LayoutDashboard } from 'lucide-react';

import { EmptyState } from '@/components/empty-state';
import AppMainLayout from '@/layouts/app/app-main-layout';
import type { DashboardList, IdleVehicle, LogSummary, PendingDriver, RecentActivity } from '@/types/dashboard';
import { DailyLogChart } from './components/daily-log-chart';
import { IdleVehicleList } from './components/idle-vehicle-list';
import { IncompleteLogList } from './components/incomplete-log-list';
import { PendingDriverList } from './components/pending-driver-list';
import { RecentActivityList } from './components/recent-activity-list';
import { SummaryCards } from './components/summary-cards';
import { WelcomeHeader } from './components/welcome-header';

// Setiap bagian null jika user tidak punya permission-nya (lihat App\Http\Controllers\DashboardController)
type PageProps = {
    today: string; // yyyy-mm-dd, zona waktu aplikasi
    logs: LogSummary | null;
    idle_vehicles: DashboardList<IdleVehicle> | null;
    pending_drivers: DashboardList<PendingDriver> | null;
    // Hanya untuk super admin
    recent_activity: DashboardList<RecentActivity> | null;
};

export default function Page({
    today,
    logs,
    idle_vehicles: idleVehicles,
    pending_drivers: pendingDrivers,
    recent_activity: recentActivity,
}: PageProps) {
    const hasBottomRow = idleVehicles || pendingDrivers;

    return (
        <AppMainLayout>
            {/* Latar abu-abu memenuhi area konten, sama dengan halaman daftar */}
            <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
                <div className="flex flex-col gap-6">
                    <WelcomeHeader today={today} />

                    {logs && (
                        <>
                            <SummaryCards summary={logs.summary} />
                            <div className="grid gap-6 lg:grid-cols-3">
                                <DailyLogChart daily={logs.daily} className="lg:col-span-2" />
                                <IncompleteLogList logs={logs.incomplete} />
                            </div>
                        </>
                    )}

                    {hasBottomRow && (
                        <div className="grid items-start gap-6 lg:grid-cols-2">
                            {idleVehicles && <IdleVehicleList vehicles={idleVehicles} />}
                            {pendingDrivers && <PendingDriverList drivers={pendingDrivers} />}
                        </div>
                    )}

                    {recentActivity && <RecentActivityList activities={recentActivity} />}

                    {!logs && !hasBottomRow && !recentActivity && (
                        <section className="rounded-2xl border border-[#ECECEF] bg-white">
                            <EmptyState
                                icon={LayoutDashboard}
                                title="Belum ada ringkasan untuk Anda"
                                description="Hubungi admin untuk mendapatkan akses ke log aktivitas, kendaraan, atau pengemudi."
                            />
                        </section>
                    )}
                </div>
            </div>
        </AppMainLayout>
    );
}
