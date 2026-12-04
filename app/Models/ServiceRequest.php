<?php

namespace App\Models;

use App\Models\Concerns\FiltersByDay;
use App\Support\ActivityLogger;
use App\Support\ServiceRequestPdf;
use App\Traits\LogsActivity;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pengajuan service kendaraan dari aplikasi PWA driver.
 *
 * Alur: belum di-approve (pengaju bisa edit/hapus) → disetujui oleh supervisor-driver atau user admin
 * → selesai (pengaju mengisi jam pulang, semua terkunci). Tidak ada penolakan. Pekerjaan tambahan setelah
 * service diajukan sebagai pengajuan baru.
 */
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use FiltersByDay, HasFactory, LogsActivity;

    /**
     * Pilihan jenis service (key disimpan di kolom JSON service_types => label).
     * Urutan di sini juga urutan simpan dan tampil.
     *
     * @var array<string, string>
     */
    public const SERVICE_TYPES = [
        'service-berkala' => 'Service Berkala',
        'ganti-oli' => 'Ganti Oli',
        'perbaikan-mesin' => 'Perbaikan Mesin',
        'perbaikan-kelistrikan' => 'Perbaikan Kelistrikan',
        'service-ac' => 'Service AC',
        'perbaikan-kaki-kaki' => 'Perbaikan Kaki-kaki',
        'body-repair' => 'Body Repair',
        'penggantian-sparepart' => 'Penggantian Sparepart',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_COMPLETED = 'completed';

    /**
     * Asal approval (kolom approver_role): supervisor driver dari PWA, atau user dari admin app.
     */
    public const APPROVER_SUPERVISOR = 'supervisor';

    public const APPROVER_ADMIN = 'admin';

    /**
     * Kolom persetujuan & penyelesaian sengaja tidak ada di sini; hanya diubah lewat approve() dan complete().
     *
     * @var list<string>
     */
    protected $fillable = [
        'vehicle_id',
        'plate_number',
        'driver_id',
        'service_date',
        'departed_at',
        'workshop_name',
        'complaint',
        'service_types',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'departed_at' => 'datetime',
            'returned_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
            'service_types' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function approvedByDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'approved_by_driver_id');
    }

    /**
     * Pengajuan milik driver tertentu.
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeOwnedBy(Builder $query, Driver $driver): void
    {
        $query->where('driver_id', $driver->id);
    }

    /**
     * Pengajuan yang boleh dilihat driver: miliknya sendiri, atau semua jika supervisor.
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeVisibleTo(Builder $query, Driver $driver): void
    {
        if (! $driver->isSupervisor()) {
            $query->where('driver_id', $driver->id);
        }
    }

    /**
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('approved_at');
    }

    /**
     * Filter per status (STATUS_*); null = semua.
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeWithStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            self::STATUS_PENDING => $query->whereNull('approved_at'),
            self::STATUS_APPROVED => $query->whereNotNull('approved_at')->whereNull('completed_at'),
            self::STATUS_COMPLETED => $query->whereNotNull('completed_at'),
            default => null,
        };
    }

    /**
     * Tanggal service dalam rentang (yyyy-mm-dd); $to null = satu hari $from, $from null = semua.
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeServiceDateBetween(Builder $query, ?string $from, ?string $to): void
    {
        if ($from !== null) {
            $query->whereDayBetween('service_date', $from, $to);
        }
    }

    public function status(): string
    {
        return match (true) {
            $this->completed_at !== null => self::STATUS_COMPLETED,
            $this->approved_at !== null => self::STATUS_APPROVED,
            default => self::STATUS_PENDING,
        };
    }

    public function isPending(): bool
    {
        return $this->approved_at === null;
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Alasan driver tidak boleh melakukan aksi ini, atau null jika boleh.
     * Dipakai Form Request (403 dengan pesan). PWA menyembunyikan tombol dengan aturan yang sama,
     * dari driver.permissions (/me) + status & pemilik pengajuan; lihat docs/api/driver-service-requests.md.
     *
     * @param  'update'|'delete'|'approve'|'complete'|'download'  $action
     */
    public function denialFor(string $action, Driver $driver): ?string
    {
        $isOwner = $this->driver_id === $driver->id;

        return match ($action) {
            'update', 'delete' => match (true) {
                ! $isOwner => 'Hanya pengaju yang bisa mengubah atau menghapus pengajuan ini.',
                ! $this->isPending() => 'Pengajuan yang sudah di-approve tidak bisa diubah atau dihapus.',
                default => null,
            },
            'approve' => match (true) {
                ! $driver->isSupervisor() => 'Hanya supervisor driver yang bisa meng-approve pengajuan.',
                $isOwner => 'Pengajuan sendiri tidak bisa di-approve sendiri.',
                ! $this->isPending() => 'Pengajuan ini sudah di-approve.',
                default => null,
            },
            // Unduh PDF formulir: yang boleh melihat pengajuan (pengaju atau supervisor), setelah selesai
            'download' => match (true) {
                ! $isOwner && ! $driver->isSupervisor() => 'Hanya pengaju atau supervisor driver yang bisa mengunduh pengajuan ini.',
                ! $this->isCompleted() => ServiceRequestPdf::NOT_COMPLETED_MESSAGE,
                default => null,
            },
            'complete' => match (true) {
                ! $isOwner => 'Hanya pengaju yang bisa menyelesaikan pengajuan ini.',
                $this->isPending() => 'Pengajuan belum di-approve.',
                $this->isCompleted() => 'Pengajuan sudah selesai.',
                default => null,
            },
        };
    }

    /**
     * Setujui pengajuan oleh user admin atau supervisor-driver, lalu catat di log aktivitas.
     */
    public function approve(User|Driver $approver): void
    {
        $this->forceFill([
            'approved_at' => now(),
            'approved_by_user_id' => $approver instanceof User ? $approver->id : null,
            'approved_by_driver_id' => $approver instanceof Driver ? $approver->id : null,
            'approver_name' => $approver instanceof Driver ? $approver->fullname : $approver->name,
            'approver_role' => $approver instanceof Driver ? self::APPROVER_SUPERVISOR : self::APPROVER_ADMIN,
        ])->save();

        ActivityLogger::log('approve', $this->activityModule(), 'meng-approve pengajuan service '.$this->activityIdentity(), $approver);
    }

    /**
     * Selesaikan pengajuan dengan jam pulang dari bengkel, lalu catat di log aktivitas.
     */
    public function complete(Carbon $returnedAt): void
    {
        $this->forceFill([
            'returned_at' => $returnedAt,
            'completed_at' => now(),
        ])->save();

        ActivityLogger::log('complete', $this->activityModule(), 'menyelesaikan pengajuan service '.$this->activityIdentity());
    }

    /**
     * Jenis service diurutkan sesuai SERVICE_TYPES; daftar kosong disimpan null.
     *
     * @param  array<int, string>|null  $types
     * @return list<string>|null
     */
    public static function orderServiceTypes(?array $types): ?array
    {
        $ordered = array_values(array_intersect(array_keys(self::SERVICE_TYPES), $types ?? []));

        return $ordered === [] ? null : $ordered;
    }

    /**
     * Label jenis service, contoh ["Ganti Oli", "Service AC"].
     *
     * @return list<string>
     */
    public function serviceTypeLabels(): array
    {
        return array_map(fn (string $type) => self::SERVICE_TYPES[$type] ?? $type, $this->service_types ?? []);
    }

    public function activityModule(): string
    {
        return 'service-request';
    }

    public function activityLabel(): string
    {
        return 'pengajuan service';
    }

    public function activityIdentity(): string
    {
        return "kendaraan {$this->plate_number} tanggal {$this->service_date?->format('d/m/Y')}";
    }

    /**
     * Persetujuan dan penyelesaian dicatat manual (approve/complete), jadi tidak ada di sini.
     *
     * @return array<string, string>
     */
    public function activityFields(): array
    {
        return [
            'plate_number' => 'kendaraan',
            'service_date' => 'tanggal',
            'departed_at' => 'jam pergi',
            'workshop_name' => 'bengkel',
            'complaint' => 'keluhan',
            'service_types' => 'jenis service',
        ];
    }

    public function activityValue(string $key, mixed $value): ?string
    {
        // Nilai asli kolom JSON masih berupa string; nilai baru sudah berupa array
        $list = is_string($value) ? json_decode($value, true) : $value;

        return match ($key) {
            'service_date' => $value ? Carbon::parse($value)->format('d/m/Y') : '-',
            'service_types' => $list ? implode(', ', array_map(fn ($type) => self::SERVICE_TYPES[$type] ?? $type, $list)) : '-',
            default => null,
        };
    }
}
