import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { useFormErrors } from '@/hooks/use-form-errors';
import { formatDate } from '@/lib/format';
import type { SubmitHelpers } from '@/types/rbac';
import type { ServiceRequest } from '@/types/service-request';
import { MAX_REASON, rejectSchema, type RejectFormField, type RejectFormValues } from '../schema/reject';

type RejectDialogProps = {
    request: ServiceRequest;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSubmit: (request: ServiceRequest, values: RejectFormValues, helpers: SubmitHelpers) => void;
};

/**
 * Tolak pengajuan dengan alasan (final; pengemudi bisa mengajukan baru). Alasan dikirim ke pengemudi.
 * Halaman memasang ulang komponen ini (key) setiap dibuka, jadi isian selalu kosong.
 */
export function RejectDialog({ request, open, onOpenChange, onSubmit }: RejectDialogProps) {
    const [reason, setReason] = useState('');
    const form = useFormErrors<RejectFormField>();

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const parsed = form.validate(rejectSchema, { reason });
        if (!parsed) return;
        onSubmit(
            request,
            parsed,
            form.helpers(() => onOpenChange(false)),
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Tolak pengajuan service?</DialogTitle>
                    <DialogDescription>
                        Pengajuan {request.plate_number} dari {request.driver_name ?? '-'} untuk tanggal {formatDate(request.service_date)}
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} noValidate>
                    <FieldGroup>
                        <Field data-invalid={!!form.errors.reason}>
                            <FieldLabel htmlFor="reject-reason">Alasan</FieldLabel>
                            <Textarea
                                id="reject-reason"
                                placeholder="Contoh: Mohon ajukan ke bengkel rekanan."
                                rows={4}
                                maxLength={MAX_REASON}
                                value={reason}
                                aria-invalid={!!form.errors.reason}
                                onChange={(event) => {
                                    setReason(event.target.value);
                                    form.clearError('reason');
                                }}
                                autoFocus
                            />
                            <div className="flex justify-between gap-2">
                                {form.errors.reason ? <FieldError>{form.errors.reason}</FieldError> : <span />}
                                <span className="text-muted-foreground text-xs tabular-nums">
                                    {reason.length}/{MAX_REASON}
                                </span>
                            </div>
                        </Field>
                        {form.errors.service_request && <FieldError>{form.errors.service_request}</FieldError>}
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" variant="destructive" disabled={form.processing}>
                                {form.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                <span>Tolak pengajuan</span>
                            </Button>
                        </DialogFooter>
                    </FieldGroup>
                </form>
            </DialogContent>
        </Dialog>
    );
}
