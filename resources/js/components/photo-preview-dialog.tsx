import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

type PhotoPreviewDialogProps = {
    title: string;
    description?: string;
    src: string | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    // Mis. "sm:max-w-2xl" untuk foto bukti yang lebih lebar; default sm:max-w-md
    className?: string;
};

// Pratinjau foto ukuran besar, dibuka dengan mengklik PhotoAvatar / thumbnail di tabel
export function PhotoPreviewDialog({ title, description, src, open, onOpenChange, className }: PhotoPreviewDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className={cn('sm:max-w-md', className)}>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    {description && <DialogDescription>{description}</DialogDescription>}
                </DialogHeader>
                {src && <img src={src} alt={`Foto ${title}`} className="bg-muted max-h-[70vh] w-full rounded-md object-contain" />}
            </DialogContent>
        </Dialog>
    );
}
