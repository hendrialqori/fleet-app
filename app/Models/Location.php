<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Nama atau alamat mengandung kata kunci; kata kunci kosong = semua.
     *
     * @param  Builder<Location>  $query
     */
    public function scopeSearch(Builder $query, string $keyword): void
    {
        if ($keyword !== '') {
            $query->where(fn (Builder $q) => $q->where('name', 'like', "%{$keyword}%")->orWhere('address', 'like', "%{$keyword}%"));
        }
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
