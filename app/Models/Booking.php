<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Exceptions\BookingException;
use App\Models\Concerns\HasPublicToken;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, HasPublicToken;

    protected $fillable = [
        'client_id',
        'time_slot_id',
        'date',
        'status',
        'price_cents',
        'cancelled_at',
        'cancelled_late',
        'created_by',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => BookingStatus::class,
            'price_cents' => 'integer',
            'cancelled_at' => 'datetime',
            'cancelled_late' => 'boolean',
        ];
    }

    public function startsAt(): Carbon
    {
        return $this->date->copy()->setTimeFromTimeString($this->timeSlot->starts_at);
    }

    /**
     * The last moment the client may cancel (e.g. 07:00 for a 10:00 class).
     */
    public function cancellationDeadline(): Carbon
    {
        return $this->startsAt()->subHours(config('booking.cancel_hours_before'));
    }

    public function isCancelled(): bool
    {
        return $this->status === BookingStatus::Cancelled;
    }

    /**
     * Cancel the booking and free the spot. The studio can cancel even after
     * the deadline (e.g. the client called late); it's then marked as late.
     *
     * @param  User|null  $by  the admin who cancelled it
     *
     * @throws BookingException
     */
    public function cancel(?CarbonInterface $now = null, ?User $by = null): void
    {
        $now = Carbon::parse($now ?? Carbon::now());

        if ($this->isCancelled()) {
            throw BookingException::alreadyCancelled();
        }

        if ($this->startsAt()->lte($now)) {
            throw BookingException::classAlreadyStarted();
        }

        $this->update([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => $now,
            'cancelled_late' => $now->gt($this->cancellationDeadline()),
            'cancelled_by' => $by?->id,
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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
     * @param  Builder<Booking>  $query
     */
    public function scopeConfirmed(Builder $query): void
    {
        $query->where('status', BookingStatus::Confirmed);
    }
}
