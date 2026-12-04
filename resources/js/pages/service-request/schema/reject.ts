import { z } from 'zod';

// Aturan sama dengan App\Http\Requests\ServiceRequest\AdminRejectServiceRequestRequest (ServiceRequest::REJECTION_REASON_MAX)

export const MAX_REASON = 300;

export const rejectSchema = z.object({
    reason: z.string().trim().min(1, 'Alasan penolakan wajib diisi.').max(MAX_REASON, `Alasan penolakan maksimal ${MAX_REASON} karakter.`),
});

export type RejectFormValues = z.output<typeof rejectSchema>;

// service_request: pengajuan sudah diputuskan orang lain (dari server)
export type RejectFormField = 'reason' | 'service_request';
