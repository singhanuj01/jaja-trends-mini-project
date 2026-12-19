<?php

namespace App\Http\Controllers\Frontend;


use App\Http\Resources\ProductRelationResource;
use App\Http\Resources\SimpleProductDetailsResource;
use App\Http\Resources\SimpleProductResource;
use App\Libraries\AppLibrary;
use App\Models\Product;
use Carbon\Carbon;
use Exception;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaginateRequest;
use App\Services\ProductService;
use Illuminate\Http\Request;

class ProductController extends Controller
{

    public ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    public function index(PaginateRequest $request): \Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return SimpleProductResource::collection($this->productService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Product $product, Request $request): SimpleProductDetailsResource|\Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new SimpleProductDetailsResource($this->productService->showWithRelation($product, $request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function mostPopularProducts(PaginateRequest $request): \Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return SimpleProductResource::collection($this->productService->mostPopularProducts($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function categoryWiseProducts(Request $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|ProductRelationResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new ProductRelationResource($this->productService->categoryWiseProducts($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function flashSaleProducts(PaginateRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return SimpleProductResource::collection($this->productService->flashSaleProducts($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function offerProducts(PaginateRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return SimpleProductResource::collection($this->productService->offerProducts($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function wishlistProducts(PaginateRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return SimpleProductResource::collection($this->productService->wishlistProducts($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function relatedProducts(Product $product, PaginateRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return SimpleProductResource::collection($this->productService->relatedProducts($product, $request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function share(string $slug, Request $request)
    {
        $product = Product::with('media')
            ->where('slug', $slug)
            ->firstOrFail();

        $image = $product->getFirstMediaUrl('product', 'preview')
            ?: $product->getFirstMediaUrl('product')
            ?: asset('images/default/product/preview.png');

        $imagePath = parse_url($image, PHP_URL_PATH);
        $imageHost = parse_url($image, PHP_URL_HOST);
        if (!filter_var($image, FILTER_VALIDATE_URL)) {
            $image = $request->getSchemeAndHttpHost() . '/' . ltrim($image, '/');
        } elseif (in_array($imageHost, ['localhost', '127.0.0.1'], true) && $imagePath) {
            $image = $request->getSchemeAndHttpHost() . $imagePath;
        }

        $mainPrice = (float)($product->pnd_price ?: (count($product->variations) > 0 ? $product->variation_price : $product->selling_price));
        $price = (float)($product->pnd_discount_price ?: $mainPrice);
        $price = AppLibrary::currencyAmountFormat(AppLibrary::convertAmountFormat($price));

        $referralCode = $request->query('ref');
        $productUrl = url('/product/' . $product->slug);

        if ($referralCode) {
            $productUrl .= '?ref=' . urlencode($referralCode);
        }

        $shareUrl = $request->url();
        if ($referralCode) {
            $shareUrl .= '?ref=' . urlencode($referralCode);
        }
        $shareTitle = 'Shop With Jaja Trends !';
        $shareDescription = $product->name . ' | ' . $price;
        $imageExtension = strtolower(pathinfo(parse_url($image, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        $imageType = match ($imageExtension) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };

        return view('share.product', compact('product', 'image', 'price', 'productUrl', 'shareUrl', 'shareTitle', 'shareDescription', 'imageType'));
    }
}
