<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\RoleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleRequestController extends ApiController
{
    /**
     * POST /role-requests — submit a role change request
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        // Check for pending request
        if (RoleRequest::where('user_id', $user->id)->pending()->exists()) {
            return $this->error('You already have a pending role request', 422);
        }

        $validated = $request->validate([
            'requested_role' => ['required', 'in:client,business'],
            'reason'         => ['required', 'string', 'max:1000'],
        ]);

        if ($validated['requested_role'] === $user->role) {
            return $this->error('You already have this role', 422);
        }

        $roleRequest = RoleRequest::create([
            'user_id'        => $user->id,
            'requested_role' => $validated['requested_role'],
            'reason'         => $validated['reason'],
            'status'         => 'pending',
        ]);

        return $this->success([
            'id'             => $roleRequest->id,
            'requested_role' => $roleRequest->requested_role,
            'reason'         => $roleRequest->reason,
            'status'         => $roleRequest->status,
            'created_at'     => $roleRequest->created_at?->toISOString(),
        ], 'Role request submitted', 201);
    }

    /**
     * GET /role-requests/mine — get own role request status
     */
    public function mine(Request $request): JsonResponse
    {
        $requests = RoleRequest::where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn ($r) => [
                'id'             => $r->id,
                'requested_role' => $r->requested_role,
                'reason'         => $r->reason,
                'status'         => $r->status,
                'reviewed_at'    => $r->reviewed_at?->toISOString(),
                'created_at'     => $r->created_at?->toISOString(),
            ]);

        return $this->success($requests, 'Your role requests');
    }
}
