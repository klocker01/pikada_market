<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\CoverArt;
use Illuminate\Http\Response;

/**
 * GET /api/covers/{slug}.svg: the generated cover picture of a product.
 *
 * "Route model binding": Laravel sees the Product type hint and loads the
 * product whose slug is in the URL, or answers 404 automatically.
 * Django equivalent: get_object_or_404(Product, slug=slug).
 */
class CoverController extends Controller
{
    public function __invoke(Product $product): Response
    {
        $svg = CoverArt::svg($product->name, $product->platform->name, $product->slug);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            // Browsers and CDNs may keep the picture for 7 days.
            'Cache-Control' => 'public, max-age=604800',
            // An SVG opened directly could run scripts. This header forbids
            // scripts and any external loading inside the picture.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }
}
