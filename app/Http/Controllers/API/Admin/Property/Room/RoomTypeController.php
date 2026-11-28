<?php

namespace App\Http\Controllers\API\Admin\Property\Room;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Admin\Room\RoomTypeRequest;
use App\Models\Room;
use App\Models\RoomType;
use App\Repositories\Admin\RoomTypeRepository;
use App\Traits\MediaMan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;


class RoomTypeController extends BaseController
{
    use MediaMan;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, RoomTypeRepository $typeRepository): JsonResponse
    {

        $user = auth()->user();

        $query = array_merge(
            $request->only(['search', 'filters', 'order_by', 'order', 'per_page', 'page']),
            [
                'with'     => ['owner'],
                // an owner sees the shared types and their own; the admin sees all
                'where'    => [fn ($q) => $q->visibleTo($user)],
                'order_by' => 'id',
                'order'    => 'DESC',
            ]
        );

        $roomTypes = $typeRepository->paginate($query);
        $roomTypes->getCollection()->each(fn (RoomType $type) => $type->markFor($user));

        return $this->sendSuccess(['roomTypes' => $roomTypes]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoomTypeRequest $request, RoomTypeRepository $typeRepository): JsonResponse
    {

        try {
            // the admin's types are shared by every hotel; an owner's belong to the owner
            $roomTypes = $typeRepository->create(array_merge($request->only('name', 'notes'), [
                'owner_user_id' => auth()->user()->is_admin ? null : auth()->id(),
            ]));

            if ($request->hasFile('icon')) {
                $icon = $this->storeFile($request->file('icon'), 'room_types');
                $roomTypes->icon()->create([
                    ...$icon,
                    'media_role' => 'room_icon'
                ]);
            }

            return $this->sendSuccess($roomTypes->load('icon'), 'Room Type created successfully.');
        } catch (\Exception $e) {
            return $this->sendError(
                'Room Type creation failed.',
                (array)$e->getMessage()
            );
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoomTypeRequest $request, RoomTypeRepository $typeRepository, $roomType): JsonResponse
    {
        try {
            $roomType = $typeRepository->getModel($roomType);

            if (!$roomType->canBeChangedBy(auth()->user())) {
                return $this->sendError('This room type is shared by every hotel, so only the platform admin can change it.', [], 403);
            }

            $typeRepository->update($request->only(['name', 'notes']), $roomType);

            if (!$request->hasFile('icon') && $request->input('remove_icon')) {
                $this->deleteImage($roomType);
            }

            if ($request->hasFile('icon')) {

                if ($roomType->icon()->exists()) {
                    $this->deleteFile($roomType->icon->name, 'room_types');
                    $roomType->icon()->delete();
                }

                $icon = $this->storeFile($request->file('icon'), 'room_types');
                $roomType->icon()->create([
                    ...$icon,
                    'media_role' => 'room_icon'
                ]);
            }

            return $this->sendSuccess($roomType->load('icon'), 'Room Type updated successfully.');
        } catch (\Exception $e) {

            return $this->sendError('Room Type update failed.', (array)$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RoomTypeRepository $typeRepository, $roomTypes): JsonResponse
    {
        try {
            $roomTypes = $typeRepository->getModel($roomTypes);

            if (!$roomTypes->canBeChangedBy(auth()->user())) {
                return $this->sendError('This room type is shared by every hotel, so only the platform admin can delete it.', [], 403);
            }

            // a type that rooms still use stays: those rooms would lose their type
            $inUse = Room::where('room_type_id', $roomTypes->id)->count();

            if ($inUse > 0) {
                return $this->sendError("This room type is used by {$inUse} room" . ($inUse === 1 ? '' : 's') . ' and cannot be deleted. Change the type of those rooms first.', [], 422);
            }

            if ($roomTypes->icon()->exists()) {
                $this->deleteFile($roomTypes->icon->name, 'room_types');
                $roomTypes->icon()->delete();
            }

            $typeRepository->delete($roomTypes->id);

            return $this->sendSuccess(null, 'Room Type deleted successfully.');
        } catch (\Exception $e) {

            return $this->sendError('Room Type deletion failed.', (array)$e->getMessage());
        }
    }
    public function all(RoomTypeRepository $roomTypeRepository): JsonResponse
    {
        $roomTypes = $roomTypeRepository->get(['where' => [fn ($q) => $q->visibleTo(auth()->user())]]);

        $data = [
            'roomTypes' => $roomTypes
        ];

        return $this->sendSuccess($data);
    }
    private function deleteImage($roomTypes): void
    {
        if ($roomTypes->icon()->exists()) {
            $this->deleteFile($roomTypes->icon->name, 'room_types');
            $roomTypes->icon()->delete();
        }
    }
}
