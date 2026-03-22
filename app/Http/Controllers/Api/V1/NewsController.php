<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\News;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NewsController extends ApiController
{
    /**
     * GET /news — list published news (cached per page)
     */
    public function index(Request $request): JsonResponse
    {
        $page = (int) $request->query('page', 1);
        $cacheKey = "news:published:page:{$page}";

        $news = Cache::remember($cacheKey, 600, function () {
            return News::published()
                ->with('author:id,name,username')
                ->latest('published_at')
                ->paginate(12);
        });

        $items = collect($news->items())->map(fn ($n) => [
            'id'           => $n->id,
            'title'        => $n->title,
            'slug'         => $n->slug,
            'excerpt'      => $n->excerpt,
            'image_url'    => $n->image_full_url,
            'published_at' => $n->published_at?->toISOString(),
            'author'       => $n->author ? ['name' => $n->author->name] : null,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $items,
            'message' => 'News retrieved',
            'errors'  => null,
            'meta'    => [
                'current_page' => $news->currentPage(),
                'last_page'    => $news->lastPage(),
                'per_page'     => $news->perPage(),
                'total'        => $news->total(),
            ],
        ]);
    }

    /**
     * GET /news/{slug} — single news article (cached)
     */
    public function show(string $slug): JsonResponse
    {
        $newsData = Cache::remember("news:article:{$slug}", 600, function () use ($slug) {
            $news = News::published()
                ->where('slug', $slug)
                ->with('author:id,name,username')
                ->firstOrFail();

            return [
                'id'           => $news->id,
                'title'        => $news->title,
                'slug'         => $news->slug,
                'content'      => $news->content,
                'excerpt'      => $news->excerpt,
                'image_url'    => $news->image_full_url,
                'published_at' => $news->published_at?->toISOString(),
                'author'       => $news->author ? [
                    'id'       => $news->author->id,
                    'name'     => $news->author->name,
                    'username' => $news->author->username,
                ] : null,
            ];
        });

        return $this->success($newsData, 'News article retrieved');
    }
}
