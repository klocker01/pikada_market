<?php

namespace App\Http\Controllers\Api;

use App\Home\HomeBlockRegistry;
use App\Http\Controllers\Controller;
use App\Models\HomeSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The homepage is built from blocks, all decided by the backend:
 *
 * 1. GET /api/home gives the layout: which blocks, in which order, and the
 *    URL each block loads its data from:
 *      [{"type": "product_carousel", "title": "Best sellers",
 *        "source": "/api/home/blocks/bestsellers?limit=12"}, ...]
 * 2. The frontend draws each block with the component for its `type`, and
 *    that component fetches its own `source`. A slow or failing block doesn't
 *    break the rest of the page.
 */
class HomeController extends Controller
{
    public function __construct(private readonly HomeBlockRegistry $blocks) {}

    /** GET /api/home */
    public function layout(): JsonResponse
    {
        $sections = HomeSection::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->get()
            ->filter(fn (HomeSection $section) => $this->blocks->has($section->source))   // skip unknown sources
            ->map(fn (HomeSection $section) => [
                'id' => $section->id,
                'type' => $section->type,     // which React component draws it
                'title' => $section->title,
                'source' => $this->sourceUrl($section),
            ])
            ->values();

        return response()->json(['data' => $sections]);
    }

    /** GET /api/home/blocks/{key}: the data of one block. */
    public function block(Request $request, string $key): JsonResponse
    {
        $block = $this->blocks->find($key) ?? abort(404);

        // Each block declares which query parameters it accepts. Bad values -> 422.
        $params = $request->validate($block->rules());

        return response()->json(['data' => $block->data($params)]);
    }

    /** "bestsellers" + {"limit": 12} -> "/api/home/blocks/bestsellers?limit=12" */
    private function sourceUrl(HomeSection $section): string
    {
        $query = $section->settings ? '?'.http_build_query($section->settings) : '';

        return "/api/home/blocks/{$section->source}{$query}";
    }
}
