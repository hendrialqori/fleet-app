<?php

namespace App\Models;

use App\Models\Concerns\FiltersByDay;
use App\Support\ImageThumbnail;
use App\Traits\LogsActivity;
use Carbon\CarbonInterface;
use Database\Factories\DriverLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Log harian pengemudi: satu log per pengemudi per hari (dicek di aplikasi), berisi kendaraan dan 4 foto bukti.
 * created_at = waktu kegiatan (upload pertama), updated_at = perubahan terakhir.
 */
class DriverLog extends Model
{
    /** @use HasFactory<DriverLogFactory> */
    use FiltersByDay, HasFactory, LogsActivity;

    protected $table = 'log_drivers';

    /**
     * Folder foto di disk "public".
     */
    public const DIRECTORY = 'driver-logs';

    /**
     * Kolom path foto bukti, urut sesuai kolom tabel di halaman.
     *
     * @var list<string>
     */
    public const PHOTO_COLUMNS = ['fuel_from_zero_photo', 'odometer_start_photo', 'odometer_end_photo', 'fuel_receipt_photo'];

    /**
     * Nama field foto di API/props (4 kotak foto di aplikasi PWA) => kolom path di tabel.
     *
     * @var array<string, string>
     */
    public const PHOTO_FIELDS = [
        'fuel_from_zero' => 'fuel_from_zero_photo',
        'odometer_start' => 'odometer_start_photo',
        'odometer_end' => 'odometer_end_photo',
        'fuel_receipt' => 'fuel_receipt_photo',
    ];

    /**
     * Awal nama file saat foto diunduh dari admin (key sesuai PHOTO_FIELDS), lihat photoDownloadName().
     *
     * @var array<string, string>
     */
    public const PHOTO_DOWNLOAD_NAMES = [
        'fuel_from_zero' => 'bbm-dari-0',
        'odometer_start' => 'odometer-awal',
        'odometer_end' => 'odometer-akhir',
        'fuel_receipt' => 'nota-bbm',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = ['driver_id', 'vehicle_id', 'fuel_from_zero_photo', 'odometer_start_photo', 'odometer_end_photo', 'fuel_receipt_photo', 'fuel_receipt_uploaded_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fuel_receipt_uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function activityModule(): string
    {
        return 'driver-log';
    }

    public function activityLabel(): string
    {
        return 'log driver';
    }

    public function activityIdentity(): string
    {
        $driver = $this->driver?->fullname ?? 'driver terhapus';

        return "milik {$driver} tanggal {$this->created_at?->format('d/m/Y')}";
    }

    /**
     * @return array<string, string>
     */
    public function activityFields(): array
    {
        return [
            'vehicle_id' => 'kendaraan',
            'odometer_start_photo' => 'foto odometer awal',
            'odometer_end_photo' => 'foto odometer akhir',
            'fuel_from_zero_photo' => 'foto BBM dari 0',
            'fuel_receipt_photo' => 'foto nota BBM',
        ];
    }

    public function activityValue(string $key, mixed $value): ?string
    {
        if ($key === 'vehicle_id') {
            return $value ? (Vehicle::whereKey($value)->value('plate_number') ?? '-') : '-';
        }

        return in_array($key, self::PHOTO_COLUMNS, true) ? ($value ? 'ada' : 'kosong') : null;
    }

    /**
     * Pengemudi mengisi BBM jika foto nota BBM diunggah.
     */
    public function isRefueled(): bool
    {
        return $this->fuel_receipt_photo !== null;
    }

    /**
     * Foto wajib yang belum diunggah (key sesuai PHOTO_FIELDS). Pengemudi yang jalan wajib mengunggah
     * odometer awal & akhir; jika mengisi BBM, foto BBM dari 0 & nota BBM wajib keduanya.
     *
     * @return list<string>
     */
    public function missingPhotos(): array
    {
        $missing = [];

        if (! $this->odometer_start_photo) {
            $missing[] = 'odometer_start';
        }
        if (! $this->odometer_end_photo) {
            $missing[] = 'odometer_end';
        }

        // Foto BBM berpasangan: salah satu ada berarti yang lain juga wajib
        $hasFuelFromZero = (bool) $this->fuel_from_zero_photo;
        $hasFuelReceipt = (bool) $this->fuel_receipt_photo;
        if ($hasFuelReceipt && ! $hasFuelFromZero) {
            $missing[] = 'fuel_from_zero';
        }
        if ($hasFuelFromZero && ! $hasFuelReceipt) {
            $missing[] = 'fuel_receipt';
        }

        return $missing;
    }

    public function isComplete(): bool
    {
        return $this->missingPhotos() === [];
    }

    /**
     * Isi kendaraan & foto yang dikirim lalu simpan; foto yang dikirim mengisi atau mengganti kotaknya,
     * kotak yang tidak dikirim tetap. Dipakai upload PWA dan form tambah log di admin.
     * Foto lama yang diganti dihapus setelah data tersimpan agar tidak hilang jika penyimpanan gagal.
     * Setiap nota BBM yang diunggah (pertama kali atau pengganti) mencatat waktunya di fuel_receipt_uploaded_at.
     *
     * @param  array<string, UploadedFile>  $photos  key sesuai PHOTO_FIELDS
     * @param  CarbonInterface|null  $uploadedAt  waktu upload; default sekarang (log tambahan admin memakai waktu kegiatannya)
     * @param  CarbonInterface|null  $fuelReceiptUploadedAt  waktu nota dari HP (PWA); default $uploadedAt
     */
    public function saveUpload(?int $vehicleId, array $photos, ?CarbonInterface $uploadedAt = null, ?CarbonInterface $fuelReceiptUploadedAt = null): void
    {
        if ($vehicleId !== null) {
            $this->vehicle_id = $vehicleId;
        }

        $uploadedAt ??= now();
        // Folder per bulan kegiatan; log baru belum punya created_at sampai disimpan
        $folder = self::DIRECTORY.'/'.($this->created_at ?? $uploadedAt)->format('Y-m');

        $replaced = [];
        foreach (self::PHOTO_FIELDS as $field => $column) {
            if (! isset($photos[$field])) {
                continue;
            }

            if ($this->{$column}) {
                $replaced[] = $this->{$column};
            }

            $this->{$column} = $photos[$field]->store($folder, 'public');
            // Thumbnail untuk tabel admin; jika gagal, tabel memakai foto aslinya
            ImageThumbnail::create($this->{$column});
        }

        // Waktu nota dari HP (upload tertunda saat tidak ada sinyal) dipakai bila dikirim, juga untuk
        // mengoreksi waktu nota yang sudah ada tanpa mengganti fotonya
        if (isset($photos['fuel_receipt']) || ($fuelReceiptUploadedAt && $this->fuel_receipt_photo)) {
            $this->fuel_receipt_uploaded_at = $fuelReceiptUploadedAt ?? $uploadedAt;
        }

        $this->save();

        ImageThumbnail::deleteWithOriginals($replaced);
    }

    /**
     * Hapus semua file foto log ini beserta thumbnail-nya (dipanggil setelah log dihapus).
     */
    public function deletePhotoFiles(): void
    {
        ImageThumbnail::deleteWithOriginals(array_values($this->only(self::PHOTO_COLUMNS)));
    }

    /**
     * Log milik pengemudi pada tanggal tertentu (satu log per pengemudi per hari, menurut tanggal created_at).
     *
     * @param  Builder<DriverLog>  $query
     */
    public function scopeForDriverOn(Builder $query, int $driverId, CarbonInterface|string $date): void
    {
        $query->where('driver_id', $driverId)->whereDayBetween('created_at', $date);
    }

    /**
     * URL publik setiap foto (key sesuai PHOTO_FIELDS); null jika foto belum diunggah.
     *
     * @return array<string, string|null>
     */
    public function photoUrls(): array
    {
        return array_map(
            fn (string $column) => $this->{$column} ? Storage::disk('public')->url($this->{$column}) : null,
            self::PHOTO_FIELDS,
        );
    }

    /**
     * Nama file foto yang diunduh, contoh "odometer-awal_KB-8082-CG_2026-12-03.jpg" (ekstensi dari file aslinya).
     *
     * @param  string  $field  key PHOTO_FIELDS
     */
    public function photoDownloadName(string $field): string
    {
        // Kendaraan yang sudah dihapus tidak punya no polisi
        $plate = $this->vehicle?->plate_number ? strtoupper(Str::slug($this->vehicle->plate_number)) : 'tanpa-plat';
        $extension = pathinfo((string) $this->{self::PHOTO_FIELDS[$field]}, PATHINFO_EXTENSION) ?: 'jpg';

        return self::PHOTO_DOWNLOAD_NAMES[$field]."_{$plate}_{$this->created_at->toDateString()}.{$extension}";
    }

    /**
     * URL thumbnail setiap foto untuk tabel (key sesuai PHOTO_FIELDS); foto asli jika thumbnail-nya belum ada,
     * null jika foto belum diunggah.
     *
     * @return array<string, string|null>
     */
    public function thumbnailUrls(): array
    {
        return array_map(fn (string $column) => ImageThumbnail::url($this->{$column}), self::PHOTO_FIELDS);
    }

    /**
     * Log yang mengisi (true) atau tidak mengisi (false) BBM, berdasarkan foto nota BBM.
     *
     * @param  Builder<DriverLog>  $query
     */
    public function scopeRefueled(Builder $query, bool $refueled = true): void
    {
        $refueled ? $query->whereNotNull('fuel_receipt_photo') : $query->whereNull('fuel_receipt_photo');
    }

    /**
     * Log pada rentang tanggal (yyyy-mm-dd, menurut tanggal created_at); `to` kosong berarti satu hari `from`.
     *
     * @param  Builder<DriverLog>  $query
     */
    public function scopeCreatedBetween(Builder $query, ?string $from, ?string $to): void
    {
        if ($from === null) {
            return;
        }

        $query->whereDayBetween('created_at', $from, $to);
    }

    /**
     * Log untuk kendaraan dengan no polisi tertentu; daftar kosong berarti semua kendaraan.
     *
     * @param  Builder<DriverLog>  $query
     * @param  list<string>  $plates
     */
    public function scopeForPlates(Builder $query, array $plates): void
    {
        if ($plates === []) {
            return;
        }

        $query->whereHas('vehicle', fn (Builder $vehicle) => $vehicle->whereIn('plate_number', $plates));
    }
}
