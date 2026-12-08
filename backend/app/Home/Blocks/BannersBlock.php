<?php

namespace App\Home\Blocks;

use App\Home\HomeBlock;
use App\Models\Banner;
use Illuminate\Support\Collection;

/**
 * GET /api/home/blocks/banners: the hero area. "main" banners rotate in the
 * big slider; "side" banners are the small tiles next to it.
 */
class BannersBlock implements HomeBlock
{
    public function rules(): array
    {
        return [];
    }

    public function data(array $params): array
    {
        $banners = Banner::query()
            ->with('product')
            ->where('is_active', true)
            ->orderBy('position')
            ->get();

        return [
            'main' => $this->format($banners->where('slot', 'main')),
            'side' => $this->format($banners->where('slot', 'side')),
        ];
    }

    /** @param  Collection<int, Banner>  $banners */
    private function format(Collection $banners): array
    {
        return $banners->map(fn (Banner $banner) => [
            'id' => $banner->id,
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'cta_text' => $banner->cta_text,
            'link_url' => $banner->link_url,
            'background_color' => $banner->background_color,
            'image_url' => $banner->product?->coverUrl(),   // featured product's cover, if any
        ])->values()->all();
    }
}
