<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductMeasurementImageController extends Controller
{
    public function index(string $product)
    {
        $product = Product::where('id', $product)
            ->orWhere('slug', $product)
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'product_id' => $product->id,
                'product_slug' => $product->slug,
                'images' => $product->measurement_images,
            ],
        ]);
    }

    public function show(Media $media)
    {
        abort_unless($media->collection_name === 'product-measurement', 404);
        abort_unless(file_exists($media->getPath()), 404);

        return response()->file($media->getPath(), [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
