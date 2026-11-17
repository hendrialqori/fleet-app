import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';

type PhotoPreviewDialogProps = {
    title: string;
    description?: string;
    src: string | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

// Pratinjau foto ukuran besar, dibuka dengan mengklik PhotoAvatar di tabel
export function PhotoPreviewDialog({ title, description, src, open, onOpenChange }: PhotoPreviewDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    {description && <DialogDescription>{description}</DialogDescription>}
                </DialogHeader>
                {src && <img src={src} alt={`Foto ${title}`} className="bg-muted max-h-[70vh] w-full rounded-md object-contain" />}
            </DialogContent>
        </Dialog>
    );
}
