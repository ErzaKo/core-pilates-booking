<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A booking that can't go through for a reason the client should see
 * (class full, already booked...). The message is shown to them in Albanian.
 */
class BookingException extends RuntimeException
{
    public static function classFull(): self
    {
        return new self('Na vjen keq, kjo klasë sapo u mbush. Ju lutem zgjidhni një orar tjetër.');
    }

    public static function notAvailable(): self
    {
        return new self('Kjo klasë nuk është më e disponueshme për rezervim.');
    }

    public static function alreadyBooked(): self
    {
        return new self('Keni rezervuar tashmë këtë klasë me këtë numër telefoni.');
    }

    public static function coveredByMembership(): self
    {
        return new self('Kjo klasë është tashmë pjesë e pakos suaj mujore.');
    }

    public static function alreadyMember(): self
    {
        return new self('Jeni regjistruar tashmë në këtë orar mujor me këtë numër telefoni.');
    }

    public static function alreadyCancelled(): self
    {
        return new self('Ky rezervim është anuluar tashmë.');
    }

    public static function notPending(): self
    {
        return new self('Kjo pako nuk është në pritje të pagesës.');
    }

    public static function cannotRenew(): self
    {
        return new self('Vetëm pakot aktive ose në pritje mund të vazhdohen.');
    }

    public static function classAlreadyStarted(): self
    {
        return new self('Kjo klasë ka filluar tashmë, nuk mund të anulohet.');
    }
}
