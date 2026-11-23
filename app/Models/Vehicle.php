<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = ['plate_number', 'brand_model', 'location_id', 'photo'];

    /**
     * Cabang tempat kendaraan ditempatkan; null jika belum diatur.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return HasMany<DriverLog, $this>
     */
    public function driverLogs(): HasMany
    {
        return $this->hasMany(DriverLog::class);
    }

    public function activityModule(): string
    {
        return 'vehicle';
    }

    public function activityLabel(): string
    {
        return 'kendaraan';
    }

    public function activityIdentity(): string
    {
        return "dengan plat {$this->plate_number}";
    }

    /**
     * @return array<string, string>
     */
    public function activityFields(): array
    {
        return [
            'plate_number' => 'plat',
            'brand_model' => 'merk/model',
            'location_id' => 'lokasi',
            'photo' => 'foto',
        ];
    }

    public function activityValue(string $key, mixed $value): ?string
    {
        return match ($key) {
            'location_id' => $value ? (Location::whereKey($value)->value('name') ?? '-') : '-',
            'photo' => $value ? 'ada' : 'kosong',
            default => null,
        };
    }
}
