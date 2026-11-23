<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lokasi cabang tempat kendaraan ditempatkan.
 */
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory, LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'address'];

    /**
     * @return HasMany<Vehicle, $this>
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function activityModule(): string
    {
        return 'location';
    }

    public function activityLabel(): string
    {
        return 'lokasi';
    }

    public function activityIdentity(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, string>
     */
    public function activityFields(): array
    {
        return [
            'name' => 'nama',
            'address' => 'alamat',
        ];
    }
}
