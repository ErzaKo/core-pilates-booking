<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Exceptions\BookingException;
use App\Models\Concerns\HasPublicToken;
use Carbon\CarbonInterface;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory, HasPublicToken;

    protected $fillable = [
        'client_id',
        'time_slot_id',
        'starts_on',
        'ends_on',
        'status',
        'price_cents',
        'paid_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => MembershipStatus::class,
            'price_cents' => 'integer',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Last day (inclusive) of a one-month period starting on the given date:
     * 10 Dec → 9 Jan, 31 Jan → 27/28 Feb (no overflow into March).
     */
    public static function periodEndFor(CarbonInterface $startsOn): Carbon
    {
        return Carbon::parse($startsOn)->addMonthNoOverflow()->subDay()->startOfDay();
    }

    /**
     * Cancel the monthly package and free the spot for everyone else.
     *
     * @throws BookingException
     */
    public function cancel(?CarbonInterface $now = null): void
    {
        if (! in_array($this->status, MembershipStatus::holdingSpot(), true)) {
            throw BookingException::alreadyCancelled();
        }

        $this->update([
            'status' => MembershipStatus::Cancelled,
            'cancelled_at' => $now ?? Carbon::now(),
        ]);
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<TimeSlot, $this> */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /**
     * Memberships that take up a spot in the class on the given date.
     *
     * @param  Builder<Membership>  $query
     */
    public function scopeHoldingSpotOn(Builder $query, CarbonInterface $date): void
    {
        $query->whereIn('status', MembershipStatus::holdingSpot())
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date);
    }
}
