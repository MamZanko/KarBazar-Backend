<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Experience;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExperienceController extends ApiController
{
    /**
     * GET /experience — list own experience entries
     */
    public function index(Request $request): JsonResponse
    {
        $experience = $request->user()
            ->experience()
            ->orderByDesc('start_date')
            ->get()
            ->map(fn ($e) => $this->formatExperience($e));

        return $this->success($experience, 'Experience retrieved');
    }

    /**
     * POST /experience — create experience entry (business only)
     */
    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'business') {
            return $this->error('Only business accounts can add experience', 403);
        }

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'company'     => ['required', 'string', 'max:255'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $experience = $request->user()->experience()->create($validated);

        return $this->success($this->formatExperience($experience), 'Experience added', 201);
    }

    /**
     * PUT /experience/{id} — update experience entry (owner only)
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $experience = Experience::where('user_id', $request->user()->id)->findOrFail($id);

        $validated = $request->validate([
            'title'       => ['sometimes', 'string', 'max:255'],
            'company'     => ['sometimes', 'string', 'max:255'],
            'start_date'  => ['sometimes', 'date'],
            'end_date'    => ['nullable', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $experience->update($validated);

        return $this->success($this->formatExperience($experience), 'Experience updated');
    }

    /**
     * DELETE /experience/{id}
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $experience = Experience::where('user_id', $request->user()->id)->findOrFail($id);
        $experience->delete();

        return $this->success(null, 'Experience deleted');
    }

    private function formatExperience(Experience $e): array
    {
        return [
            'id'          => $e->id,
            'title'       => $e->title,
            'company'     => $e->company,
            'start_date'  => $e->start_date,
            'end_date'    => $e->end_date,
            'description' => $e->description,
            'created_at'  => $e->created_at?->toISOString(),
        ];
    }
}
