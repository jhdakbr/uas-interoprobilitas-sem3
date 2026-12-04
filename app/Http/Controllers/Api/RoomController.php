<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Http\Responses\ApiResponse;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    /**
     * Display all rooms.
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Room::class);

        $rooms = Room::query()->orderBy('name')->get();

        return ApiResponse::success(
            RoomResource::collection($rooms),
            'Daftar ruangan berhasil diambil.',
        );
    }

    /**
     * Create a new room.
     */
    public function store(StoreRoomRequest $request): JsonResponse
    {
        $this->authorize('create', Room::class);

        $room = Room::query()->create($request->validated());

        return ApiResponse::success(
            new RoomResource($room),
            'Ruangan berhasil dibuat.',
            201,
        );
    }

    /**
     * Display the specified room.
     */
    public function show(Room $room): JsonResponse
    {
        $this->authorize('view', $room);

        return ApiResponse::success(
            new RoomResource($room),
            'Detail ruangan berhasil diambil.',
        );
    }

    /**
     * Update the specified room.
     */
    public function update(UpdateRoomRequest $request, Room $room): JsonResponse
    {
        $this->authorize('update', $room);

        $room->update($request->validated());

        return ApiResponse::success(
            new RoomResource($room->refresh()),
            'Ruangan berhasil diperbarui.',
        );
    }

    /**
     * Delete the specified room.
     */
    public function destroy(Room $room): JsonResponse
    {
        $this->authorize('delete', $room);

        if ($room->reservations()->exists()) {
            throw new ConflictException(
                'Ruangan tidak dapat dihapus karena masih memiliki reservasi.',
            );
        }

        $room->delete();

        return ApiResponse::success(null, 'Ruangan berhasil dihapus.');
    }
}
