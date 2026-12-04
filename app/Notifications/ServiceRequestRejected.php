<?php

namespace App\Notifications;

/**
 * Supervisor driver menolak pengajuan service dari PWA. Penolakan dari admin app tidak memakai ini
 * (admin yang menolak sudah tahu).
 */
class ServiceRequestRejected extends ServiceRequestNotification
{
    protected function type(): string
    {
        return 'service_request_rejected';
    }

    protected function title(): string
    {
        return 'Pengajuan service ditolak';
    }

    protected function description(): string
    {
        $request = $this->serviceRequest;

        return "{$request->rejector_name} menolak pengajuan service {$request->plate_number} dari {$this->driverName()}.";
    }

    protected function tab(): string
    {
        return 'rejected';
    }
}
