<?php

namespace App\Exports;

use App\Enums\PurchasePaymentStatus;
use App\Enums\PurchaseStatus;
use App\Http\Requests\PaginateRequest;
use App\Libraries\AppLibrary;
use App\Services\PurchaseService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PurchasesExport implements FromCollection, WithHeadings
{

    public PurchaseService $purchaseService;
    public PaginateRequest $request;

    public function __construct(PurchaseService $purchaseService, $request)
    {
        $this->purchaseService = $purchaseService;
        $this->request         = $request;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $purchaseArr = [];
        $this->request->merge(['paginate' => 0]);
        $purchasesArr = $this->purchaseService->list($this->request);

        foreach ($purchasesArr as $purchase) {
            $products = $purchase->stocks;

            $purchaseArr[] = [
                $purchase->supplier?->name,
                $purchase->supplier?->gst_number,
                $purchase->supplier?->state,
                AppLibrary::date($purchase->date),
                $purchase->reference_no,
                $purchase->lot_number,
                $products->pluck('product.name')->filter()->implode("\n"),
                $products->pluck('variation_names')->filter()->implode("\n"),
                $products->pluck('quantity')->implode("\n"),
                $products->pluck('price')->implode("\n"),
                $products->map(function ($product) use ($purchase) {
                    return $product->quantity ? $product->price + ($purchase->tax / $product->quantity) : $product->price;
                })->implode("\n"),
                $this->purchaseStatus($purchase->status),
                $purchase->subtotal,
                $purchase->tax,
                $purchase->total,
                $this->purchasePaymentStatus($purchase->payment_status),
                $purchase->note
            ];
        }
        return collect($purchaseArr);
    }
    public function headings(): array
    {
        return [
            trans('all.label.supplier'),
            'GST Number',
            'State',
            trans('all.label.date'),
            trans('all.label.reference_no'),
            'Lot Number',
            'Product',
            'Variation',
            'Quantity',
            'Unit Cost',
            'Final Unit Cost',
            trans('all.label.status'),
            'Sub Total',
            'Tax',
            trans('all.label.total'),
            trans('all.label.payment_status'),
            trans('all.label.note'),
        ];
    }

    private function purchaseStatus(int $status): string
    {
        return match ($status) {
            PurchaseStatus::PENDING => 'Pending',
            PurchaseStatus::ORDERED => 'Ordered',
            PurchaseStatus::RECEIVED => 'Received',
            default => (string) $status,
        };
    }

    private function purchasePaymentStatus(int $status): string
    {
        return match ($status) {
            PurchasePaymentStatus::PENDING => 'Pending',
            PurchasePaymentStatus::PARTIAL_PAID => 'Partial Paid',
            PurchasePaymentStatus::FULLY_PAID => 'Fully Paid',
            default => (string) $status,
        };
    }
}
