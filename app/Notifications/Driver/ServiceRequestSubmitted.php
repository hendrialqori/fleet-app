<?php

namespace App\Notifications\Driver;

/**
 * Driver mengirim pengajuan service; supervisor driver tahu ada pengajuan yang menunggu approve.
 */
class ServiceRequestSubmitted extends DriverServiceRequestNotification
{
    protected function type(): string
    {
        return 'service_request_submitted';
    }

    protected function title(): string
    {
        return 'Pengajuan service masuk';
    }

    protected function description(): string
    {
        $this->serviceRequest->loadMissing('driver:id,fullname');
        $driver = $this->serviceRequest->driver?->fullname ?? 'Pengemudi';

        return "{$driver} mengajukan service {$this->requestLabel()}. Menunggu approve.";
    }
}
