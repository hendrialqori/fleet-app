<?php

namespace App\Notifications;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi pengajuan service untuk user yang boleh membuka halaman Pengajuan Service
 * (service-requests:read): masuk menu lonceng (database) dan notifikasi browser (Web Push).
 * Turunannya menentukan jenis, judul, isi, dan tab tujuan.
 */
abstract class ServiceRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    // Tidak di-retry: kabar yang terlambat tidak berguna
    public int $tries = 1;

    public function __construct(public ServiceRequest $serviceRequest) {}

    /**
     * Jenis notifikasi di menu lonceng (NotificationType di frontend).
     */
    abstract protected function type(): string;

    abstract protected function title(): string;

    abstract protected function description(): string;

    /**
     * Tab halaman Pengajuan Service yang dibuka saat notifikasi diklik.
     */
    abstract protected function tab(): string;

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /**
     * Isi notifikasi lonceng; bentuknya dibaca HandleInertiaRequests::notifications().
     *
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'type' => $this->type(),
            'title' => $this->title(),
            'description' => $this->description(),
            'url' => route('service-requests.index', ['tab' => $this->tab()], absolute: false),
            'service_request_id' => $this->serviceRequest->id,
        ];
    }

    /**
     * @return array{payload: array<string, mixed>, options: array<string, mixed>}
     */
    public function toWebPush(User $notifiable): array
    {
        return [
            'payload' => [
                'title' => $this->title(),
                'body' => $this->description(),
                'url' => route('service-requests.index', ['tab' => $this->tab()]),
                'tag' => "{$this->type()}-{$this->serviceRequest->id}",
            ],
            'options' => ['TTL' => 24 * 3600],
        ];
    }

    /**
     * Nama pengaju, contoh "AMIRUDIN"; "Pengemudi" jika akunnya sudah dihapus.
     */
    protected function driverName(): string
    {
        $this->serviceRequest->loadMissing('driver:id,fullname');

        return $this->serviceRequest->driver?->fullname ?? 'Pengemudi';
    }
}
