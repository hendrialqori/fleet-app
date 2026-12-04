<?php

namespace App\Models;

use App\Models\Concerns\FiltersByDay;
use App\Support\ActivityLogger;
use App\Support\ImageThumbnail;
use App\Support\ServiceRequestPdf;
use App\Support\WebpPhoto;
use App\Traits\LogsActivity;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Pengajuan service kendaraan dari aplikasi PWA driver.
 *
 * Alur: belum di-approve (pengaju bisa edit/hapus dan mengubah foto dokumentasi) → disetujui oleh
 * supervisor-driver atau user admin (pengaju mengupload foto bukti service) → selesai (pengaju mengisi jam
 * pulang, minimal 1 foto bukti, semua terkunci). Selama belum di-approve, pengajuan juga bisa ditolak
 * dengan alasan; penolakan final (pengajuan terkunci, pengaju hanya bisa menghapusnya dan mengajukan baru).
 * Pekerjaan tambahan setelah service diajukan sebagai pengajuan baru.
 */
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use FiltersByDay, HasFactory, LogsActivity;

    /**
     * Path foto yang dihapus bersama pengajuan (barisnya terhapus lewat cascade database, filenya dihapus setelahnya).
     *
     * @var list<string>
     */
    private array $photoPathsToDelete = [];

    protected static function booted(): void
    {
        static::deleting(function (self $serviceRequest) {
            $serviceRequest->photoPathsToDelete = $serviceRequest->photos()->pluck('path')->all();
        });

        static::deleted(fn (self $serviceRequest) => ImageThumbnail::deleteWithOriginals($serviceRequest->photoPathsToDelete));
    }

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
    ];

    /**
     * Jenis service yang tidak bisa dipilih lagi tetapi masih ada di data lama; hanya untuk label tampilan.
     *
     * @var array<string, string>
     */
    private const LEGACY_SERVICE_TYPES = [
        'lainnya' => 'Lainnya',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    /**
     * Asal keputusan (kolom approver_role / rejector_role): supervisor driver dari PWA, atau user dari admin app.
     */
    public const APPROVER_SUPERVISOR = 'supervisor';

    public const APPROVER_ADMIN = 'admin';

    /**
     * Panjang maksimal alasan penolakan.
     */
    public const REJECTION_REASON_MAX = 300;

    /**
     * Kolom persetujuan, penolakan & penyelesaian sengaja tidak ada di sini; hanya diubah lewat approve(), reject() dan complete().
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
            'rejected_at' => 'datetime',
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
     * Foto dokumentasi & bukti service, urut upload.
     *
     * @return HasMany<ServiceRequestPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ServiceRequestPhoto::class)->orderBy('id');
    }

    /**
     * Simpan foto (WebP terkompres + thumbnail) di folder bulan pengajuan, lalu catat barisnya.
     * Batas jumlah per jenis dicek pemanggil (Form Request).
     */
    public function addPhoto(string $type, UploadedFile $file): ServiceRequestPhoto
    {
        $folder = ServiceRequestPhoto::DIRECTORY.'/'.($this->created_at ?? now())->format('Y-m');
        $path = WebpPhoto::store($file, $folder);
        // Thumbnail untuk daftar foto; jika gagal, foto aslinya yang dipakai
        ImageThumbnail::create($path);

        try {
            return $this->photos()->create(['type' => $type, 'path' => $path]);
        } catch (Throwable $e) {
            ImageThumbnail::deleteWithOriginals([$path]);

            throw $e;
        }
    }

    /**
     * Foto pengajuan ini dikelompokkan per jenis untuk respons API & props admin (relasi photos harus dimuat).
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function photosByType(): array
    {
        return collect(array_keys(ServiceRequestPhoto::TYPES))
            ->mapWithKeys(fn (string $type) => [$type => $this->photos
                ->where('type', $type)
                ->map(fn (ServiceRequestPhoto $photo) => $photo->toData())
                ->values()
                ->all()])
            ->all();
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
     * Pengajuan yang diputuskan supervisor driver: milik driver biasa (atau driver yang sudah dihapus).
     * Pengajuan supervisor driver, termasuk milik supervisor itu sendiri, hanya diputuskan admin.
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeForSupervisorApproval(Builder $query): void
    {
        $query->whereDoesntHave('driver', fn (Builder $driver) => $driver->where('position', 'supervisor-driver'));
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
        $query->whereNull('approved_at')->whereNull('rejected_at');
    }

    /**
     * Sudah diputuskan: di-approve (termasuk yang sudah selesai) atau ditolak.
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeDecided(Builder $query): void
    {
        $query->where(fn (Builder $decided) => $decided->whereNotNull('approved_at')->orWhereNotNull('rejected_at'));
    }

    /**
     * Urut keputusan terbaru dulu (waktu approve atau tolak).
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeLatestDecision(Builder $query): void
    {
        $query->orderByRaw('coalesce(approved_at, rejected_at) desc')->orderByDesc('id');
    }

    /**
     * Filter per status (STATUS_*); null = semua.
     *
     * @param  Builder<ServiceRequest>  $query
     */
    public function scopeWithStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            self::STATUS_PENDING => $query->pending(),
            self::STATUS_APPROVED => $query->whereNotNull('approved_at')->whereNull('completed_at'),
            self::STATUS_COMPLETED => $query->whereNotNull('completed_at'),
            self::STATUS_REJECTED => $query->whereNotNull('rejected_at'),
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
            $this->rejected_at !== null => self::STATUS_REJECTED,
            default => self::STATUS_PENDING,
        };
    }

    /**
     * Belum di-approve dan belum ditolak.
     */
    public function isPending(): bool
    {
        return $this->approved_at === null && $this->rejected_at === null;
    }

    public function isRejected(): bool
    {
        return $this->rejected_at !== null;
    }

    /**
     * Diajukan supervisor driver (jabatan pengaju saat ini); hanya admin yang bisa memutuskannya.
     */
    public function isFromSupervisor(): bool
    {
        return $this->driver?->isSupervisor() ?? false;
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Pesan saat pengajuan yang sudah diputuskan akan di-approve/ditolak lagi, contoh
     * "Pengajuan ini sudah di-approve oleh HENDRA."
     */
    public function alreadyDecidedMessage(): string
    {
        return $this->isRejected()
            ? "Pengajuan ini sudah ditolak oleh {$this->rejector_name}."
            : "Pengajuan ini sudah di-approve oleh {$this->approver_name}.";
    }

    /**
     * Alasan driver tidak boleh melakukan aksi ini, atau null jika boleh.
     * Dipakai Form Request (403 dengan pesan). PWA menyembunyikan tombol dengan aturan yang sama,
     * dari driver.permissions (/me) + status & pemilik pengajuan; lihat docs/api/driver-service-requests.md.
     *
     * Tambah & hapus foto: 'photo:documentation' / 'photo:proof' (ServiceRequestPhoto::TYPES).
     *
     * Pengajuan yang ditolak terkunci: pengaju hanya bisa melihat dan menghapusnya.
     *
     * @param  'update'|'delete'|'approve'|'reject'|'complete'|'download'|'photo:documentation'|'photo:proof'  $action
     */
    public function denialFor(string $action, Driver $driver): ?string
    {
        $isOwner = $this->driver_id === $driver->id;
        $rejected = 'Pengajuan ini sudah ditolak dan tidak bisa diubah.';

        return match ($action) {
            'update' => match (true) {
                ! $isOwner => 'Hanya pengaju yang bisa mengubah atau menghapus pengajuan ini.',
                $this->isRejected() => $rejected,
                ! $this->isPending() => 'Pengajuan yang sudah di-approve tidak bisa diubah atau dihapus.',
                default => null,
            },
            // Pengajuan yang ditolak boleh dihapus pengajunya
            'delete' => match (true) {
                ! $isOwner => 'Hanya pengaju yang bisa mengubah atau menghapus pengajuan ini.',
                ! $this->isPending() && ! $this->isRejected() => 'Pengajuan yang sudah di-approve tidak bisa diubah atau dihapus.',
                default => null,
            },
            // Foto dokumentasi ikut dikunci saat di-approve, karena approval berdasarkan foto itu
            'photo:'.ServiceRequestPhoto::TYPE_DOCUMENTATION => match (true) {
                ! $isOwner => 'Hanya pengaju yang bisa mengubah foto pengajuan ini.',
                $this->isRejected() => $rejected,
                ! $this->isPending() => 'Foto dokumentasi tidak bisa diubah setelah pengajuan di-approve.',
                default => null,
            },
            'photo:'.ServiceRequestPhoto::TYPE_PROOF => match (true) {
                ! $isOwner => 'Hanya pengaju yang bisa mengubah foto pengajuan ini.',
                $this->isRejected() => $rejected,
                $this->isPending() => 'Foto bukti service bisa diupload setelah pengajuan di-approve.',
                $this->isCompleted() => 'Pengajuan sudah selesai, foto bukti service tidak bisa diubah.',
                default => null,
            },
            // Pengajuan supervisor driver hanya diputuskan admin (service-requests:approve di admin app)
            'approve' => match (true) {
                ! $driver->isSupervisor() => 'Hanya supervisor driver yang bisa meng-approve pengajuan.',
                $isOwner => 'Pengajuan sendiri tidak bisa di-approve sendiri.',
                $this->isFromSupervisor() => 'Pengajuan supervisor driver hanya bisa di-approve admin.',
                ! $this->isPending() => $this->alreadyDecidedMessage(),
                default => null,
            },
            'reject' => match (true) {
                ! $driver->isSupervisor() => 'Hanya supervisor driver yang bisa menolak pengajuan.',
                $isOwner => 'Pengajuan sendiri tidak bisa ditolak sendiri.',
                $this->isFromSupervisor() => 'Pengajuan supervisor driver hanya bisa ditolak admin.',
                ! $this->isPending() => $this->alreadyDecidedMessage(),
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
                $this->isRejected() => $rejected,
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
     * Tolak pengajuan (final) oleh user admin atau supervisor-driver dengan alasan, lalu catat di log aktivitas.
     */
    public function reject(User|Driver $rejector, string $reason): void
    {
        $this->forceFill([
            'rejected_at' => now(),
            'rejection_reason' => $reason,
            'rejected_by_user_id' => $rejector instanceof User ? $rejector->id : null,
            'rejected_by_driver_id' => $rejector instanceof Driver ? $rejector->id : null,
            'rejector_name' => $rejector instanceof Driver ? $rejector->fullname : $rejector->name,
            'rejector_role' => $rejector instanceof Driver ? self::APPROVER_SUPERVISOR : self::APPROVER_ADMIN,
        ])->save();

        ActivityLogger::log('reject', $this->activityModule(), 'menolak pengajuan service '.$this->activityIdentity(), $rejector);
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
        return array_map(self::serviceTypeLabel(...), $this->service_types ?? []);
    }

    /**
     * Label satu jenis service, termasuk jenis lama yang sudah tidak bisa dipilih (mis. "lainnya").
     */
    public static function serviceTypeLabel(string $type): string
    {
        return self::SERVICE_TYPES[$type] ?? self::LEGACY_SERVICE_TYPES[$type] ?? $type;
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
            'service_types' => $list ? implode(', ', array_map(fn ($type) => self::serviceTypeLabel((string) $type), $list)) : '-',
            default => null,
        };
    }
}
