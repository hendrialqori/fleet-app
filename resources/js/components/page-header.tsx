import { ChevronRight } from 'lucide-react';
import { Fragment } from 'react';

type PageHeaderProps = {
    // Jejak menu, contoh ["Hak Akses", "User"]; item terakhir adalah halaman saat ini
    breadcrumb: string[];
    title: string;
    description?: string;
    // Tombol di kanan judul, contoh "Tambah User"
    actions?: React.ReactNode;
};

// Header halaman: breadcrumb, judul & deskripsi (gaya sama dengan CardTitle / CardDescription), dan tombol aksi
export function PageHeader({ breadcrumb, title, description, actions }: PageHeaderProps) {
    return (
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div>
                <nav className="mb-4" aria-label="Breadcrumb">
                    <ol className="text-muted-foreground flex items-center gap-1.5 text-xs">
                        {breadcrumb.map((item, index) => {
                            const isCurrent = index === breadcrumb.length - 1;

                            return (
                                <Fragment key={item}>
                                    {index > 0 && (
                                        <li aria-hidden>
                                            <ChevronRight className="size-3.5" />
                                        </li>
                                    )}
                                    <li aria-current={isCurrent ? 'page' : undefined} className={isCurrent ? 'text-foreground' : undefined}>
                                        {item}
                                    </li>
                                </Fragment>
                            );
                        })}
                    </ol>
                </nav>
                <h1 className="font-heading mt-2 text-base font-medium">{title}</h1>
                {description && <p className="text-muted-foreground text-sm">{description}</p>}
            </div>
            {actions}
        </header>
    );
}
