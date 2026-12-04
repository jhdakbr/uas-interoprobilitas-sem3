<?php

namespace App\Policies;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    /**
     * Determine whether the user can view all reservations.
     */
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    /**
     * Determine whether the user can view the reservation.
     */
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isStaff() || $user->id === $reservation->user_id;
    }

    /**
     * Determine whether the user can create a reservation.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the reservation.
     */
    public function update(User $user, Reservation $reservation): bool
    {
        return $user->id === $reservation->user_id
            && $reservation->status === ReservationStatus::Pending;
    }

    /**
     * Determine whether the user can cancel the reservation.
     */
    public function cancel(User $user, Reservation $reservation): bool
    {
        $canAccess = $user->isStaff() || $user->id === $reservation->user_id;

        return $canAccess && $reservation->status->isCancellable();
    }

    /**
     * Determine whether the user can approve or reject the reservation.
     */
    public function updateStatus(User $user, Reservation $reservation): bool
    {
        return $user->isStaff();
    }
}
