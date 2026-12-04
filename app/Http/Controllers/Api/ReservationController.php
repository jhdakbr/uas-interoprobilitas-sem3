<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Http\Requests\UpdateReservationStatusRequest;
use App\Http\Resources\ReservationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(
        private ReservationService $reservationService,
    ) {
        //
    }

    /**
     * Display all reservations for staff.
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Reservation::class);

        $reservations = Reservation::query()
            ->with(['user', 'room'])
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            ReservationResource::collection($reservations),
            'Daftar reservasi berhasil diambil.',
        );
    }

    /**
     * Display reservations owned by the authenticated user.
     */
    public function my(Request $request): JsonResponse
    {
        $reservations = $request->user()
            ->reservations()
            ->with(['user', 'room'])
            ->orderByDesc('start_time')
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            ReservationResource::collection($reservations),
            'Daftar reservasi milik Anda berhasil diambil.',
        );
    }

    /**
     * Store a new reservation.
     */
    public function store(StoreReservationRequest $request): JsonResponse
    {
        $this->authorize('create', Reservation::class);

        $reservation = $this->reservationService->create(
            $request->user(),
            $request->validated(),
        );

        return ApiResponse::success(
            new ReservationResource($reservation),
            'Reservasi berhasil diajukan.',
            201,
        );
    }

    /**
     * Display the specified reservation.
     */
    public function show(Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);

        $reservation->load(['user', 'room']);

        return ApiResponse::success(
            new ReservationResource($reservation),
            'Detail reservasi berhasil diambil.',
        );
    }

    /**
     * Update a pending reservation owned by the authenticated user.
     */
    public function update(
        UpdateReservationRequest $request,
        Reservation $reservation,
    ): JsonResponse {
        $this->authorize('update', $reservation);

        $reservation = $this->reservationService->update(
            $reservation,
            $request->validated(),
        );

        return ApiResponse::success(
            new ReservationResource($reservation),
            'Reservasi berhasil diperbarui.',
        );
    }

    /**
     * Cancel the specified reservation.
     */
    public function cancel(Reservation $reservation): JsonResponse
    {
        $this->authorize('cancel', $reservation);

        $reservation = $this->reservationService->cancel($reservation);

        return ApiResponse::success(
            new ReservationResource($reservation),
            'Reservasi berhasil dibatalkan.',
        );
    }

    /**
     * Approve or reject the specified reservation.
     */
    public function updateStatus(
        UpdateReservationStatusRequest $request,
        Reservation $reservation,
    ): JsonResponse {
        $this->authorize('updateStatus', $reservation);

        $reservation = $this->reservationService->updateStatus(
            $reservation,
            ReservationStatus::from($request->validated('status')),
            $request->validated('rejection_reason'),
        );

        return ApiResponse::success(
            new ReservationResource($reservation),
            'Status reservasi berhasil diperbarui.',
        );
    }
}
