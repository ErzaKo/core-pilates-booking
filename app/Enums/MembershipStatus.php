<?php

namespace App\Enums;

enum MembershipStatus: string
{
    /** Reserved online, waiting for the client to pay at the studio. */
    case Pending = 'pending';

    /** Paid; the client holds the spot for the whole period. */
    case Active = 'active';

    case Cancelled = 'cancelled';

    /** The period ended and was not renewed. */
    case Expired = 'expired';

    /**
     * Statuses that occupy a spot in the class.
     *
     * @return list<self>
     */
    public static function holdingSpot(): array
    {
        return [self::Pending, self::Active];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Në pritje',
            self::Active => 'Aktive',
            self::Cancelled => 'Anuluar',
            self::Expired => 'Skaduar',
        };
    }
}
