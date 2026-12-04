type SettingsCardProps = {
    id: string;
    title: string;
    description: string;
    children: React.ReactNode;
};

// Kartu putih satu bagian pengaturan, sama dengan bagian di Pengaturan > Notifikasi
export function SettingsCard({ id, title, description, children }: SettingsCardProps) {
    return (
        <section aria-labelledby={id} className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
            <header className="border-b border-[#ECECEF] px-5 py-4">
                <h2 id={id} className="font-heading font-medium">
                    {title}
                </h2>
                <p className="text-muted-foreground text-sm">{description}</p>
            </header>
            {children}
        </section>
    );
}
