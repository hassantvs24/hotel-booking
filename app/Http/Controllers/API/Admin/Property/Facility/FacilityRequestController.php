<?php

namespace App\Http\Controllers\API\Admin\Property\Facility;

use App\Http\Controllers\BaseController;
use App\Models\Facility;
use App\Models\FacilityRequest;
use App\Services\Property\FacilityRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Facilities an owner asks for. An owner asks, sees their own requests and can take one back; the platform admin answers.
 */
class FacilityRequestController extends BaseController
{
    public function __construct(private readonly FacilityRequestService $requests) {}

    // ── Owner ───────────────────────────────────────────────

    /** POST facility-requests */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:200'],
            'facility_for' => ['nullable', 'in:Property,Room'],
            'group_hint'   => ['nullable', 'string', 'max:200'],
            'why'          => ['nullable', 'string', 'max:1000'],
            'property_id'  => ['nullable', 'integer'],
        ]);

        $row = $this->requests->submit($request->user(), $data);

        return $this->sendSuccess($this->row($row), 'Sent. The team will add it to the list or tell you why not.');
    }

    /** GET facility-requests/mine: the owner's own requests, newest first */
    public function mine(Request $request): JsonResponse
    {
        $rows = FacilityRequest::with(['subFacility:id,name,facility_id', 'group:id,name'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return $this->sendSuccess([
            'requests'    => $rows->map(fn ($r) => $this->row($r))->values(),
            'max_pending' => FacilityRequestService::MAX_PENDING,
        ]);
    }

    /** DELETE facility-requests/{id}: the owner takes a waiting request back */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $this->requests->cancel(FacilityRequest::findOrFail($id), $request->user());

        return $this->sendSuccess(null, 'The request is taken back.');
    }

    // ── Platform admin ──────────────────────────────────────

    /** GET facility-requests?status=pending|approved|rejected|cancelled|all */
    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status', 'pending');

        $rows = FacilityRequest::with(['user:id,name,email', 'property:id,name', 'decider:id,name', 'subFacility:id,name,facility_id', 'group:id,name'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(min(max((int) $request->input('per_page', 20), 5), 100));

        return $this->sendSuccess([
            'requests'      => $rows->through(fn ($r) => $this->row($r, true)),
            'pending_count' => FacilityRequest::where('status', 'pending')->count(),
            // the groups an answer can put the facility in (the dialog lists those of the right kind)
            'groups'        => Facility::orderBy('name')->get(['id', 'name', 'facility_for']),
        ]);
    }

    /** POST facility-requests/{id}/approve  { facility_id, name? } */
    public function approve(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'facility_id' => ['required', 'integer'],
            'name'        => ['nullable', 'string', 'max:200'],
        ], ['facility_id.required' => 'Choose the group it belongs to.']);

        $this->requests->approve(FacilityRequest::findOrFail($id), $request->user(), (int) $data['facility_id'], $data['name'] ?? null);

        return $this->sendSuccess(null, 'Added to the list. The owner has been told.');
    }

    /** POST facility-requests/{id}/reject  { reason } */
    public function reject(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => 'Write why it is not added: the owner will read it.']);

        $this->requests->reject(FacilityRequest::findOrFail($id), $request->user(), $data['reason']);

        return $this->sendSuccess(null, 'The owner has been told.');
    }

    /** One request the way the pages want it (the admin also gets who asked) */
    private function row(FacilityRequest $r, bool $forAdmin = false): array
    {
        $row = [
            'id'              => $r->id,
            'name'            => $r->name,
            'facility_for'    => $r->facility_for,
            'group_hint'      => $r->group_hint,
            'why'             => $r->why,
            'status'          => $r->status,
            'reason'          => $r->reason,
            'group'           => $r->relationLoaded('group') ? $r->group?->name : null,
            'added_as'        => $r->relationLoaded('subFacility') ? $r->subFacility?->name : null,
            'requested_at'    => $r->created_at?->toIso8601String(),
            'decided_at'      => $r->decided_at?->toIso8601String(),
        ];

        if ($forAdmin) {
            $row += [
                'requested_by'       => $r->user?->name,
                'requested_by_email' => $r->user?->email,
                'property'           => $r->property?->name,
                'property_id'        => $r->property_id,
                'decided_by'         => $r->decider?->name,
            ];
        }

        return $row;
    }
}
