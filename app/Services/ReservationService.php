<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Exceptions\ConflictException;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    /**
     * Determine whether a room already has an active reservation in the period.
     */
    public function hasScheduleConflict(
        int $roomId,
        CarbonInterface $startTime,
        CarbonInterface $endTime,
        ?int $ignoreReservationId = null,
    ): bool {
        return Reservation::query()
            ->where('room_id', $roomId)
            ->occupyingSchedule()
            ->when(
                $ignoreReservationId !== null,
                fn ($query) => $query->whereKeyNot($ignoreReservationId),
            )
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }

    /**
     * Create a new reservation after checking the room and its schedule.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Reservation
    {
        return DB::transaction(function () use ($user, $data) {
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);
            $startTime = Carbon::parse($data['start_time']);
            $endTime = Carbon::parse($data['end_time']);

            $this->ensureRoomCanBeReserved($room);
            $this->ensureValidPeriod($startTime, $endTime);
            $this->ensureNoScheduleConflict($room->id, $startTime, $endTime);

            return $user->reservations()->create([
                'room_id' => $room->id,
                'purpose' => $data['purpose'],
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => ReservationStatus::Pending,
            ])->load(['user', 'room']);
        });
    }

    /**
     * Update a pending reservation.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Reservation $reservation, array $data): Reservation
    {
        return DB::transaction(function () use ($reservation, $data) {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            if ($reservation->status !== ReservationStatus::Pending) {
                throw new ConflictException('Hanya reservasi berstatus PENDING yang dapat diubah.');
            }

            $room = Room::query()
                ->lockForUpdate()
                ->findOrFail($data['room_id'] ?? $reservation->room_id);

            $startTime = Carbon::parse($data['start_time'] ?? $reservation->start_time);
            $endTime = Carbon::parse($data['end_time'] ?? $reservation->end_time);

            $this->ensureRoomCanBeReserved($room);
            $this->ensureValidPeriod($startTime, $endTime);
            $this->ensureNoScheduleConflict(
                $room->id,
                $startTime,
                $endTime,
                $reservation->id,
            );

            $reservation->update([
                ...Arr::only($data, ['purpose']),
                'room_id' => $room->id,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]);

            return $reservation->refresh()->load(['user', 'room']);
        });
    }

    /**
     * Approve or reject a pending reservation.
     */
    public function updateStatus(
        Reservation $reservation,
        ReservationStatus $status,
        ?string $rejectionReason = null,
    ): Reservation {
        if (! in_array($status, [ReservationStatus::Approved, ReservationStatus::Rejected], true)) {
            throw new ConflictException('Status reservasi hanya dapat diubah menjadi APPROVED atau REJECTED.');
        }

        return DB::transaction(function () use ($reservation, $status, $rejectionReason) {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            if ($reservation->status !== ReservationStatus::Pending) {
                throw new ConflictException('Hanya reservasi berstatus PENDING yang dapat diproses.');
            }

            if ($status === ReservationStatus::Rejected && blank($rejectionReason)) {
                throw ValidationException::withMessages([
                    'rejection_reason' => 'Alasan penolakan wajib diisi ketika status REJECTED.',
                ]);
            }

            $reservation->update([
                'status' => $status,
                'rejection_reason' => $status === ReservationStatus::Rejected
                    ? $rejectionReason
                    : null,
            ]);

            return $reservation->refresh()->load(['user', 'room']);
        });
    }

    /**
     * Cancel a reservation that is still pending or approved.
     */
    public function cancel(Reservation $reservation): Reservation
    {
        return DB::transaction(function () use ($reservation) {
            $reservation = Reservation::query()
                ->lockForUpdate()
                ->findOrFail($reservation->getKey());

            if (! $reservation->status->isCancellable()) {
                throw new ConflictException('Reservasi ini tidak dapat dibatalkan.');
            }

            $reservation->update([
                'status' => ReservationStatus::Cancelled,
                'rejection_reason' => null,
            ]);

            return $reservation->refresh()->load(['user', 'room']);
        });
    }

    /**
     * Ensure the room is available for reservation.
     */
    private function ensureRoomCanBeReserved(Room $room): void
    {
        if (! $room->is_available) {
            throw ValidationException::withMessages([
                'room_id' => 'Ruangan sedang tidak tersedia untuk reservasi.',
            ]);
        }
    }

    /**
     * Ensure the end time is after the start time.
     */
    private function ensureValidPeriod(CarbonInterface $startTime, CarbonInterface $endTime): void
    {
        if ($startTime->greaterThanOrEqualTo($endTime)) {
            throw ValidationException::withMessages([
                'end_time' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            ]);
        }
    }

    /**
     * Ensure no active reservation overlaps the requested schedule.
     */
    private function ensureNoScheduleConflict(
        int $roomId,
        CarbonInterface $startTime,
        CarbonInterface $endTime,
        ?int $ignoreReservationId = null,
    ): void {
        if ($this->hasScheduleConflict($roomId, $startTime, $endTime, $ignoreReservationId)) {
            throw new ConflictException(
                'Ruangan sudah memiliki reservasi pada rentang waktu tersebut.',
            );
        }
    }
}
