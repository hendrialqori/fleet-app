<?php

namespace App\Notifications;

use App\Models\DriverLog;
use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Driver membuat log hari ini dari PWA (upload pertama). Dikirim ke user yang boleh membuka log driver
 * (driver-logs:read): masuk menu lonceng (database) dan notifikasi browser (Web Push).
 */
class DriverLogCreated extends Notification implements ShouldQueue
{
    use Queueable;

    // Tidak di-retry: kabar log hari ini yang terlambat tidak berguna
    public int $tries = 1;

    public function __construct(public DriverLog $log) {}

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
            'type' => 'driver_log_created',
            'title' => 'Log driver baru',
            'description' => $this->description(),
            'url' => route('driver-logs.index', absolute: false),
            'driver_log_id' => $this->log->id,
        ];
    }

    /**
     * @return array{payload: array<string, mixed>, options: array<string, mixed>}
     */
    public function toWebPush(User $notifiable): array
    {
        return [
            'payload' => [
                'title' => 'Log driver baru',
                'body' => $this->description(),
                'url' => route('driver-logs.index'),
                'tag' => "driver-log-{$this->log->id}",
            ],
            'options' => ['TTL' => 6 * 3600],
        ];
    }

    private function description(): string
    {
        $this->log->loadMissing(['driver:id,fullname', 'vehicle:id,plate_number']);
        $driver = $this->log->driver?->fullname ?? 'Pengemudi';
        $plate = $this->log->vehicle?->plate_number;

        return $plate ? "{$driver} mengisi log hari ini ({$plate})." : "{$driver} mengisi log hari ini.";
    }
}
