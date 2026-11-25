<?php

namespace App\Models;

use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory;

    protected $fillable = ['name', 'is_monthly', 'price_cents', 'weekdays', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_monthly' => 'boolean',
            'price_cents' => 'integer',
            'weekdays' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<TimeSlot, $this> */
    public function timeSlots(): HasMany
    {
        return $this->hasMany(TimeSlot::class);
    }

    /**
     * Whether this package's group trains on the given ISO weekday (1 = Monday).
     */
    public function runsOn(int $isoWeekday): bool
    {
        return in_array($isoWeekday, $this->weekdays ?? [], true);
    }

    public function priceInEuros(): string
    {
        return number_format($this->price_cents / 100, 0).'€';
    }
}
