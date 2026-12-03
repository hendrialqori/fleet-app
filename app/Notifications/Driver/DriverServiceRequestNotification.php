<?php

namespace App\Notifications\Driver;

use App\Models\Driver;
use App\Models\ServiceRequest;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi pengajuan service untuk driver di aplikasi PWA: masuk halaman Notifikasi PWA (database,
 * dibaca lewat GET /api/driver/notifications) dan push ke HP (Web Push).
 * PWA membuka detail pengajuan dari `service_request_id`; server tidak tahu alamat halaman PWA.
 * Lihat docs/api/driver-notifications.md.
 */
abstract class DriverServiceRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    // Tidak di-retry: kabar yang terlambat tidak berguna
    public int $tries = 1;

    public function __construct(public ServiceRequest $serviceRequest) {}

    /**
     * Jenis notifikasi untuk PWA (ikon & warna), contoh "service_request_submitted".
     */
    abstract protected function type(): string;

    abstract protected function title(): string;

    abstract protected function description(): string;

    /**
     * @return list<string>
     */
    public function via(Driver $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /**
     * Isi notifikasi yang disimpan; bentuknya dibaca Api\DriverNotificationController.
     *
     * @return array<string, mixed>
     */
    public function toArray(Driver $notifiable): array
    {
        return [
            'type' => $this->type(),
            'title' => $this->title(),
            'description' => $this->description(),
            'service_request_id' => $this->serviceRequest->id,
        ];
    }

    /**
     * Payload push yang dibaca service worker PWA.
     *
     * @return array{payload: array<string, mixed>, options: array<string, mixed>}
     */
    public function toWebPush(Driver $notifiable): array
    {
        return [
            'payload' => [
                'title' => $this->title(),
                'body' => $this->description(),
                'type' => $this->type(),
                'service_request_id' => $this->serviceRequest->id,
                'tag' => "{$this->type()}-{$this->serviceRequest->id}",
            ],
            'options' => ['TTL' => 24 * 3600],
        ];
    }

    /**
     * Contoh "KB 8082 CG tanggal 24/11/2026".
     */
    protected function requestLabel(): string
    {
        return "{$this->serviceRequest->plate_number} tanggal {$this->serviceRequest->service_date->format('d/m/Y')}";
    }
}
