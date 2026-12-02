<?php

namespace App\Notifications;

/**
 * Supervisor driver meng-approve pengajuan service dari PWA. Approval dari admin app tidak memakai ini
 * (admin yang meng-approve sudah tahu).
 */
class ServiceRequestApproved extends ServiceRequestNotification
{
    protected function type(): string
    {
        return 'service_request_approved';
    }

    protected function title(): string
    {
        return 'Pengajuan service disetujui';
    }

    protected function description(): string
    {
        $request = $this->serviceRequest;

        return "{$request->approver_name} meng-approve pengajuan service {$request->plate_number} dari {$this->driverName()}.";
    }

    protected function tab(): string
    {
        return 'approved';
    }
}
