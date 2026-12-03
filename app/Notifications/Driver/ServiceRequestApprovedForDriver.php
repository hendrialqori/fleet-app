<?php

namespace App\Notifications\Driver;

/**
 * Pengajuan service di-approve (oleh supervisor driver di PWA atau admin di admin app); pengaju tahu
 * kendaraannya boleh dibawa ke bengkel.
 */
class ServiceRequestApprovedForDriver extends DriverServiceRequestNotification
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
        $approver = $this->serviceRequest->approver_name ?? 'admin';

        return "Pengajuan service {$this->requestLabel()} di-approve oleh {$approver}.";
    }
}
