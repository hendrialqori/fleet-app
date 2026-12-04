<?php

namespace App\Models;

use App\Support\ImageThumbnail;
use Database\Factories\ServiceRequestPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto pengajuan service. Dokumentasi diupload pengaju selama belum di-approve, bukti service setelah
 * di-approve sampai selesai (aturan di ServiceRequest::denialFor()). Upload & hapus foto tidak dicatat
 * di log aktivitas. File disimpan sebagai WebP terkompres (App\Support\WebpPhoto) dan dihapus bersama barisnya.
 */
class ServiceRequestPhoto extends Model
{
    /** @use HasFactory<ServiceRequestPhotoFactory> */
    use HasFactory;

    public const DIRECTORY = 'service-requests';

    public const TYPE_DOCUMENTATION = 'documentation';

    public const TYPE_PROOF = 'proof';

    /**
     * Jenis foto => label.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        self::TYPE_DOCUMENTATION => 'Foto dokumentasi',
        self::TYPE_PROOF => 'Bukti service',
    ];

    /**
     * Awalan nama file unduhan per jenis, contoh "bukti-service_KB-8082-CG_2026-12-01_1.webp".
     *
     * @var array<string, string>
     */
    private const DOWNLOAD_NAMES = [
        self::TYPE_DOCUMENTATION => 'dokumentasi',
        self::TYPE_PROOF => 'bukti-service',
    ];

    /**
     * Batas jumlah foto per jenis dalam satu pengajuan.
     */
    public const MAX_PER_TYPE = 4;

    /**
     * Ukuran maksimal file yang diupload dalam kilobyte (5 MB, foto kamera HP; disimpan jauh lebih kecil).
     */
    public const MAX_KB = 5120;

    /**
     * @var list<string>
     */
    protected $fillable = ['type', 'path'];

    protected static function booted(): void
    {
        // Hapus file (dan thumbnail) setelah barisnya terhapus. Hapus pengajuan menghapus barisnya lewat
        // cascade database tanpa event ini; filenya dihapus oleh ServiceRequest.
        static::deleted(fn (self $photo) => ImageThumbnail::deleteWithOriginals([$photo->path]));
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /**
     * URL thumbnail kecil; foto aslinya jika thumbnail belum ada.
     */
    public function thumbnailUrl(): string
    {
        return (string) ImageThumbnail::url($this->path);
    }

    /**
     * Nama file unduhan, contoh "bukti-service_KB-8082-CG_2026-12-01_2.webp" ($number = urutan dalam jenisnya).
     */
    public function downloadName(ServiceRequest $serviceRequest, int $number): string
    {
        $plate = strtoupper(Str::slug($serviceRequest->plate_number));
        $extension = pathinfo($this->path, PATHINFO_EXTENSION) ?: 'webp';

        return self::DOWNLOAD_NAMES[$this->type]."_{$plate}_{$serviceRequest->service_date->toDateString()}_{$number}.{$extension}";
    }

    /**
     * Data foto untuk respons API & props admin.
     *
     * @return array<string, mixed>
     */
    public function toData(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'thumbnail_url' => $this->thumbnailUrl(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
