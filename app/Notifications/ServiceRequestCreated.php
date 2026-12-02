<?php

namespace App\Notifications;

/**
 * Driver mengirim pengajuan service dari PWA; admin tahu ada pengajuan yang menunggu approve.
 */
class ServiceRequestCreated extends ServiceRequestNotification
{
    protected function type(): string
    {
        return 'service_request_created';
    }

    protected function title(): string
    {
        return 'Pengajuan service baru';
    }

    protected function description(): string
    {
        $request = $this->serviceRequest;

        return "{$this->driverName()} mengajukan service {$request->plate_number} untuk tanggal {$request->service_date->format('d/m/Y')}.";
    }

    protected function tab(): string
    {
        return 'pending';
    }
}
