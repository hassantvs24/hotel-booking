<?php

namespace App\Http\Controllers\API\Admin\Property\Room;

use App\Http\Controllers\BaseController;
use App\Http\Requests\Admin\Room\BedTypeRequest;
use App\Models\BedType;
use App\Models\Room;
use App\Repositories\Admin\BedTypeRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BedTypeController extends BaseController
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, BedTypeRepository $bedTypeRepository): JsonResponse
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

        $bedTypes = $bedTypeRepository->paginate($query);
        $bedTypes->getCollection()->each(fn (BedType $type) => $type->markFor($user));


        return $this->sendSuccess(['bedTypes' => $bedTypes]);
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
    public function store(BedTypeRequest $request, BedTypeRepository $bedTypeRepository): JsonResponse
    {
        try {
            // the admin's types are shared by every hotel; an owner's belong to the owner
            $bedTypeRepository->create(array_merge($request->validated(), [
                'owner_user_id' => auth()->user()->is_admin ? null : auth()->id(),
            ]));

            return $this->sendSuccess($bedTypeRepository, 'Bed Type created successfully.');
        } catch (\Exception $e) {

            return $this->sendError('Bed Type creation failed.', (array)$e->getMessage());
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
    public function update(BedTypeRequest $request, BedTypeRepository $bedTypeRepository, $bedType): JsonResponse
    {
        try {
            $bedType = $bedTypeRepository->getModel($bedType);

            if (!$bedType->canBeChangedBy(auth()->user())) {
                return $this->sendError('This bed type is shared by every hotel, so only the platform admin can change it.', [], 403);
            }

            $bedTypeRepository->update($request->validated(), $bedType);

            return $this->sendSuccess($bedType, 'Bed Type update successfully.');
        } catch (\Exception $e) {

            return $this->sendError('Bed Type update failed.', (array)$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BedTypeRepository $bedTypeRepository, $bedType): JsonResponse
    {
        try {
            $bedType = $bedTypeRepository->getModel($bedType);

            if (!$bedType->canBeChangedBy(auth()->user())) {
                return $this->sendError('This bed type is shared by every hotel, so only the platform admin can delete it.', [], 403);
            }

            // a type that rooms still use stays: those rooms would lose their bed type
            $inUse = Room::where('bed_type_id', $bedType->id)->count();

            if ($inUse > 0) {
                return $this->sendError("This bed type is used by {$inUse} room" . ($inUse === 1 ? '' : 's') . ' and cannot be deleted. Change the bed type of those rooms first.', [], 422);
            }

            $bedTypeRepository->delete($bedType->id);

            return $this->sendSuccess($bedTypeRepository, 'Bed Type deletion successfully.');
        } catch (\Exception $e) {

            return $this->sendError('Bed Types deletion failed.', (array)$e->getMessage());
        }
    }
    public function all(BedTypeRepository $bedTypeRepository): JsonResponse
    {
        $bedTypes = $bedTypeRepository->get(['where' => [fn ($q) => $q->visibleTo(auth()->user())]]);

        $data = [
            'bedTypes' => $bedTypes
        ];

        return $this->sendSuccess($data);
    }
}
