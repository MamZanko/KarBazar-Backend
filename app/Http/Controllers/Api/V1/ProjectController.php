<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PlatformSetting;
use App\Models\Project;
use App\Models\ProjectMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProjectController extends ApiController
{
    /**
     * GET /projects — list own projects
     */
    public function index(Request $request): JsonResponse
    {
        $projects = $request->user()
            ->projects()
            ->with('media')
            ->orderBy('display_order')
            ->get()
            ->map(fn ($p) => $this->formatProject($p));

        return $this->success($projects, 'Projects retrieved');
    }

    /**
     * POST /projects — create project (business only)
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'business') {
            return $this->error('Only business accounts can add projects', 403);
        }

        // Check project limit
        $maxProjects = PlatformSetting::getInt('max_projects', 4);
        $currentCount = $user->projects()->count();
        if ($currentCount >= $maxProjects) {
            return $this->error("Project limit reached ({$maxProjects} max)", 422);
        }

        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'media_type'  => ['required', 'in:images,video'],
            'media'       => ['sometimes', 'array', 'max:10'],
            'media.*'     => ['file', 'max:51200', 'mimes:jpeg,jpg,png,gif,webp,mp4,mov,avi,wmv,pdf'], // 50MB, images/videos/PDF only
        ]);

        $project = Project::create([
            'user_id'       => $user->id,
            'title'         => $validated['title'],
            'description'   => $validated['description'] ?? null,
            'media_type'    => $validated['media_type'],
            'display_order' => $currentCount,
        ]);

        // Upload media
        if ($request->hasFile('media')) {
            $subfolder = $validated['media_type'] === 'images' ? 'project-media/images' : 'project-media/videos';
            foreach ($request->file('media') as $idx => $file) {
                $path = $file->store($subfolder, 'public');
                ProjectMedia::create([
                    'project_id' => $project->id,
                    'file_url'   => $path,
                    'file_type'  => $file->getMimeType(),
                    'file_size'  => $file->getSize(),
                    'sort_order' => $idx,
                ]);
            }
        }

        return $this->success($this->formatProject($project->load('media')), 'Project created', 201);
    }

    /**
     * PUT /projects/{id} — update project (owner only)
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $project = Project::where('user_id', $request->user()->id)->findOrFail($id);

        $validated = $request->validate([
            'title'         => ['sometimes', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:2000'],
            'display_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $project->update($validated);

        return $this->success($this->formatProject($project->load('media')), 'Project updated');
    }

    /**
     * POST /projects/{id}/media — add media to project
     */
    public function addMedia(Request $request, string $id): JsonResponse
    {
        $project = Project::where('user_id', $request->user()->id)->findOrFail($id);

        $request->validate([
            'media'   => ['required', 'array', 'min:1', 'max:10'],
            'media.*' => ['file', 'max:51200', 'mimes:jpeg,jpg,png,gif,webp,mp4,mov,avi,wmv,pdf'], // 50MB, images/videos/PDF only
        ]);

        $subfolder = $project->media_type === 'images' ? 'project-media/images' : 'project-media/videos';
        $lastOrder = $project->media()->max('sort_order') ?? -1;

        $uploaded = [];
        foreach ($request->file('media') as $file) {
            $lastOrder++;
            $path = $file->store($subfolder, 'public');
            $media = ProjectMedia::create([
                'project_id' => $project->id,
                'file_url'   => $path,
                'file_type'  => $file->getMimeType(),
                'file_size'  => $file->getSize(),
                'sort_order' => $lastOrder,
            ]);
            $uploaded[] = [
                'id'        => $media->id,
                'file_url'  => $media->file_full_url,
                'file_type' => $media->file_type,
            ];
        }

        return $this->success($uploaded, 'Media uploaded');
    }

    /**
     * DELETE /projects/{id}/media/{mediaId} — remove a single media
     */
    public function removeMedia(Request $request, string $id, int $mediaId): JsonResponse
    {
        $project = Project::where('user_id', $request->user()->id)->findOrFail($id);
        $media = ProjectMedia::where('project_id', $project->id)->findOrFail($mediaId);

        if (!str_starts_with($media->file_url, 'http')) {
            Storage::disk('public')->delete($media->file_url);
        }

        $media->delete();

        return $this->success(null, 'Media removed');
    }

    /**
     * DELETE /projects/{id}
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $project = Project::where('user_id', $request->user()->id)->findOrFail($id);

        // Delete media files
        foreach ($project->media as $media) {
            if (!str_starts_with($media->file_url, 'http')) {
                Storage::disk('public')->delete($media->file_url);
            }
        }

        $project->delete();

        return $this->success(null, 'Project deleted');
    }

    private function formatProject(Project $project): array
    {
        return [
            'id'            => $project->id,
            'title'         => $project->title,
            'description'   => $project->description,
            'media_type'    => $project->media_type,
            'display_order' => $project->display_order,
            'media'         => $project->relationLoaded('media')
                ? $project->media->map(fn ($m) => [
                    'id'        => $m->id,
                    'file_url'  => $m->file_full_url,
                    'file_type' => $m->file_type,
                    'file_size' => $m->file_size,
                ])
                : [],
            'created_at' => $project->created_at?->toISOString(),
        ];
    }
}
