<?php

namespace App\Notifications\Driver;

/**
 * Pengajuan service ditolak (oleh supervisor driver di PWA atau admin di admin app), beserta alasannya.
 * Penolakan final: pengaju membuat pengajuan baru jika perlu.
 */
class ServiceRequestRejectedForDriver extends DriverServiceRequestNotification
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
        $rejector = $this->serviceRequest->rejector_name ?? 'admin';

        return "Pengajuan service {$this->requestLabel()} ditolak oleh {$rejector}: {$this->serviceRequest->rejection_reason}";
    }
}
