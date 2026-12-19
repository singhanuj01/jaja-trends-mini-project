<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Purchase;
use App\Models\Product;
use App\Exports\PurchasesExport;
use App\Models\PurchaseGoodsReturn;
use App\Models\ProductVariation;
use App\Services\PurchaseService;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\PurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Http\Requests\PurchaseGoodsReturnRequest;
use App\Services\ProductVariationService;
use App\Http\Requests\PurchasePaymentRequest;
use App\Http\Resources\PurchaseDetailsResource;
use App\Http\Resources\PurchasePaymentResource;
use App\Http\Resources\PurchaseGoodsReturnResource;
use App\Models\PurchasePayment;

class PurchaseController extends AdminController
{
    public PurchaseService $purchaseService;
    public ProductVariationService $productVariationService;

    public function __construct(PurchaseService $purchaseService, ProductVariationService $productVariationService)
    {
        parent::__construct();
        $this->purchaseService = $purchaseService;
        $this->productVariationService = $productVariationService;
        $this->middleware(['permission:purchase'])->only('export', 'downloadAttachment');
        $this->middleware(['permission:purchase_create'])->only('store');
        $this->middleware(['permission:purchase_edit'])->only('edit', 'update');
        $this->middleware(['permission:purchase_delete'])->only('destroy');
        $this->middleware(['permission:purchase_show'])->only('show');
    }

    public function index(PaginateRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return  PurchaseResource::collection($this->purchaseService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(PurchaseRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|PurchaseResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new PurchaseResource($this->purchaseService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Purchase $purchase): \Illuminate\Foundation\Application|\Illuminate\Http\Response|PurchaseDetailsResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new PurchaseDetailsResource($this->purchaseService->show($purchase));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
    public function edit(Purchase $purchase): \Illuminate\Foundation\Application|\Illuminate\Http\Response|PurchaseDetailsResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new PurchaseDetailsResource($this->purchaseService->edit($purchase));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
    public function update(PurchaseRequest $request, Purchase $purchase): \Illuminate\Foundation\Application|\Illuminate\Http\Response|PurchaseResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new PurchaseResource($this->purchaseService->update($request, $purchase));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
    public function destroy(Purchase $purchase): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $this->purchaseService->destroy($purchase);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function export(PaginateRequest $request): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return Excel::download(new PurchasesExport($this->purchaseService, $request), 'Purchases.xlsx');
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
    public function downloadAttachment(Purchase $purchase)
    {
        try {
            return $this->purchaseService->downloadAttachment($purchase);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function payment(PurchasePaymentRequest $request, Purchase $purchase): \Illuminate\Foundation\Application|\Illuminate\Http\Response|PurchaseResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new PurchaseResource($this->purchaseService->payment($request, $purchase));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function paymentHistory(Purchase $purchase): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return  PurchasePaymentResource::collection($this->purchaseService->paymentHistory($purchase));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function paymentDownloadAttachment(PurchasePayment $purchasePayment)
    {
        try {
            return $this->purchaseService->paymentDownloadAttachment($purchasePayment);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function paymentDestroy(Purchase $purchase, PurchasePayment $purchasePayment): \Illuminate\Foundation\Application|\Illuminate\Http\Response|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $this->purchaseService->paymentDestroy($purchase, $purchasePayment);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function supplierSummary(PaginateRequest $request)
    {
        try {
            return response(['data' => $this->purchaseService->supplierSummary($request)]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function supplierLedger(PaginateRequest $request)
    {
        try {
            return response(['data' => $this->purchaseService->supplierLedger($request)]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function supplierPayment(Request $request)
    {
        try {
            $data = $request->validate([
                'supplier_id'     => ['required', 'exists:suppliers,id'],
                'date'            => ['required', 'string'],
                'reference_no'    => ['nullable', 'string'],
                'amount'          => ['required', 'numeric', 'min:1'],
                'payment_method'  => ['required', 'not_in:0', 'not_in:null'],
            ]);

            $this->purchaseService->supplierPayment($data);

            return response(['status' => true, 'message' => 'Payment saved successfully.']);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function goodsReturnIndex(PaginateRequest $request)
    {
        try {
            return PurchaseGoodsReturnResource::collection($this->purchaseService->goodsReturnList($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function goodsReturnStore(PurchaseGoodsReturnRequest $request)
    {
        try {
            return new PurchaseGoodsReturnResource($this->purchaseService->goodsReturnStore($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function goodsReturnShow(PurchaseGoodsReturn $purchaseGoodsReturn)
    {
        try {
            return new PurchaseGoodsReturnResource($purchaseGoodsReturn->load(['supplier', 'product']));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function goodsReturnUpdate(PurchaseGoodsReturnRequest $request, PurchaseGoodsReturn $purchaseGoodsReturn)
    {
        try {
            return new PurchaseGoodsReturnResource($this->purchaseService->goodsReturnUpdate($request, $purchaseGoodsReturn));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function goodsReturnCost(Request $request)
    {
        try {
            $data = $request->validate([
                'supplier_id'  => ['required', 'exists:suppliers,id'],
                'product_id'   => ['required', 'exists:products,id'],
                'variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
            ]);

            return response(['data' => $this->purchaseService->goodsReturnCost($data)]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function productVariations(Product $product)
    {
        try {
            return response(['data' => $this->purchaseService->allProductVariations($product)]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
