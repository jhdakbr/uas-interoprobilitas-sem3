<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Cancelled = 'CANCELLED';

    /**
     * Determine whether the status still occupies the room schedule.
     */
    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Approved], true);
    }

    /**
     * Determine whether the status can still be cancelled.
     */
    public function isCancellable(): bool
    {
        return in_array($this, [self::Pending, self::Approved], true);
    }
}
