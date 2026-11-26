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
        'created_by',
        'paid_by',
        'cancelled_by',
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

    public function holdsSpot(): bool
    {
        return in_array($this->status, MembershipStatus::holdingSpot(), true);
    }

    /**
     * The period is over (last day was before today).
     */
    public function hasEnded(?CarbonInterface $today = null): bool
    {
        return $this->ends_on->lt(Carbon::parse($today ?? Carbon::today())->startOfDay());
    }

    /**
     * Status to show: a pending/active package whose period is over shows as expired.
     */
    public function displayStatus(?CarbonInterface $today = null): MembershipStatus
    {
        return $this->holdsSpot() && $this->hasEnded($today) ? MembershipStatus::Expired : $this->status;
    }

    /**
     * The client paid at the studio: pending → active.
     *
     * @throws BookingException
     */
    public function markPaid(?User $by = null, ?CarbonInterface $now = null): void
    {
        if ($this->status !== MembershipStatus::Pending) {
            throw BookingException::notPending();
        }

        $this->update([
            'status' => MembershipStatus::Active,
            'paid_at' => $now ?? Carbon::now(),
            'paid_by' => $by?->id,
        ]);
    }

    /**
     * Cancel the monthly package and free the spot for everyone else.
     *
     * @param  User|null  $by  the admin who cancelled it
     *
     * @throws BookingException
     */
    public function cancel(?CarbonInterface $now = null, ?User $by = null): void
    {
        if (! $this->holdsSpot()) {
            throw BookingException::alreadyCancelled();
        }

        $this->update([
            'status' => MembershipStatus::Cancelled,
            'cancelled_at' => $now ?? Carbon::now(),
            'cancelled_by' => $by?->id,
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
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
