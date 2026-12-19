<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Order;
use App\Exports\OrderExport;
use App\Models\Stock;
use App\Models\OrderPayment;
use App\Models\CustomerLedger;
use DB;
use App\Services\OrderService;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Resources\OrderResource;
use App\Http\Resources\CustomerLedgerResource;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\PaymentStatusRequest;
use App\Http\Resources\OrderDetailsResource;
use App\Models\User;
use Illuminate\Http\Request;


class PosOrderController extends AdminController
{
    private OrderService $orderService;

    public function __construct(OrderService $order)
    {
        parent::__construct();
        $this->orderService = $order;
        $this->middleware(['permission:pos-orders'])->only('index', 'show', 'destroy', 'export', 'changeStatus', 'changePaymentStatus');
    }

    public function index(PaginateRequest $request): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return OrderResource::collection($this->orderService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
    public function showLedger(PaginateRequest $request): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return CustomerLedgerResource::collection($this->orderService->Ledgerlist($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }


    public function show(Order $order): \Illuminate\Http\Response | OrderDetailsResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new OrderDetailsResource($this->orderService->show($order, false));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(Order $order): \Illuminate\Http\Response | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $this->orderService->destroy($order);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function export(PaginateRequest $request): \Illuminate\Http\Response | \Symfony\Component\HttpFoundation\BinaryFileResponse | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return Excel::download(new OrderExport($this->orderService, $request), 'Pos-Order.xlsx');
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function changeStatus(Order $order, OrderStatusRequest $request): \Illuminate\Http\Response | OrderDetailsResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new OrderDetailsResource($this->orderService->changeStatus($order, $request, false));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function otherOnlinechangeStatus(Order $order, OrderStatusRequest $request): \Illuminate\Http\Response | OrderDetailsResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new OrderDetailsResource($this->orderService->otherOnlinechangeStatus($order, $request, true));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function changePaymentStatus(Order $order, PaymentStatusRequest $request): \Illuminate\Http\Response | OrderDetailsResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new OrderDetailsResource($this->orderService->changePaymentStatus($order, $request, false));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function saveStockItemOrderId(Request $request)
    {
        $request->validate([
            'stock_id' => 'required|exists:stocks,id',
            'item_order_id' => 'required|string',
        ]);

        Stock::where('id', $request->stock_id)
            ->update([
                'item_order_id' => $request->item_order_id
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Item Order ID saved successfully'
        ]);
    }

    public function storePayment(Request $request)
    {
        // dd($request);
        $request->validate([
            'user_id'       => 'required|exists:users,id',
            'payment_type'  => 'required|string',
            'paid_amount'   => 'required|numeric|min:0.01',
            'total_amount'  => 'required|numeric|min:0',
            // payment_date optional rakha, warna aaj ki date save hogi
            'payment_date'  => 'nullable|date',
        ]);

        try {
            // 🔹 Customer ka latest ledger order
            $order = Order::where('user_id', $request->user_id)
                ->orderBy('id', 'desc')
                ->first();

            if (!$order) {
                return response()->json([
                    'message' => 'Ledger order not found'
                ], 404);
            }

            // 🔹 OLD PAID
            $oldPaid = (float) ($order->paid_amount ?? 0);

            // 🔹 ADD NEW PAYMENT
            $newPaid = $oldPaid + (float) $request->paid_amount;

            // 🔹 CALCULATE DUE (frontend total se)
            $dueAmount = (float) $request->total_amount - $newPaid;

            if ($dueAmount < 0) {
                return response()->json([
                    'message' => 'Payment cannot exceed total amount'
                ], 422);
            }

            // 🔹 SAVE IN ORDER TABLE
            $order->paid_amount   = $newPaid;
            $order->due_amount    = $dueAmount;
            $order->payment_type  = $request->payment_type;
            $order->payment_date  = $request->payment_date ?? now(); // 👈 agar frontend na bheje

            if ($request->card_no) {
                $order->payment_id = $request->card_no;
            }
            if ($request->cheque_no) {
                $order->payment_id = $request->cheque_no;
            }
            if ($request->upi_id) {
                $order->payment_id = $request->upi_id;
            }
            $order->save();

            $payment_id = null;

            switch ($request->payment_type) {
                case 'card':
                    $payment_id = $request->card_no;
                    break;

                case 'cheque':
                    $payment_id = $request->cheque_no;
                    break;

                case 'upi':
                    $payment_id = $request->upi_id;
                    break;
            }

            $lastBalance = CustomerLedger::where('user_id', $request->user_id)
                ->latest('id')
                ->value('balance');

            $lastBalance = $lastBalance ?? 0; // agar pehli entry hai to 0

            // Naya balance calculate karo
            if ($request->type == 'Debit') {
                $newBalance = $lastBalance + $request->paid_amount;
            } else { // Credit
                $newBalance = $lastBalance - $request->paid_amount;
            }

            $customer = User::where('id', $request->user_id)->first();


            CustomerLedger::create([
                'user_id' => $request->user_id,
                'customer' => $customer->name,
                'order_id' => $order->order_serial_no,
                'type' => 'Debit',
                'amount' => $request->paid_amount,
                'balance'      => $newBalance,
                'payment_id' => $payment_id,
                'payment_type' => $request->payment_type,
                'note' => 'POS Order',


            ]);

            return response()->json([
                'message'       => 'Payment',
                'paid_amount'   => $newPaid,
                'due_amount'    => $dueAmount,
                'payment_type'  => $order->payment_type,
                'payment_date'  => $order->payment_date,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function storeRefundPayment(Request $request)
    {
        // dd($request);
        $request->validate([
            'user_id'       => 'required|exists:users,id',
            'payment_type'  => 'required|string',
            'paid_amount'   => 'required|numeric|min:0.01',
            'total_amount'  => 'required|numeric|min:0',
            // payment_date optional rakha, warna aaj ki date save hogi
            'payment_date'  => 'nullable|date',
        ]);

        try {
            // 🔹 Customer ka latest ledger order
            $order = Order::where('user_id', $request->user_id)
                ->orderBy('id', 'desc')
                ->first();

            if (!$order) {
                return response()->json([
                    'message' => 'Ledger order not found'
                ], 404);
            }

            // 🔹 OLD PAID
            $oldPaid = (float) ($order->refund_amount ?? 0);

            // 🔹 ADD NEW PAYMENT
            $newPaid = $oldPaid + (float) $request->paid_amount;

            // 🔹 CALCULATE DUE (frontend total se)

            $paid_amount = $order->paid_amount - $request->paid_amount;
            // 🔹 SAVE IN ORDER TABLE
            // $order->refund_amount   = $newPaid;
            $order->paid_amount   = $paid_amount;
            $order->payment_type  = $request->payment_type;
            $order->payment_date  = $request->payment_date ?? now(); // 👈 agar frontend na bheje

            if ($request->card_no) {
                $order->payment_id = $request->card_no;
            }
            if ($request->cheque_no) {
                $order->payment_id = $request->cheque_no;
            }
            if ($request->upi_id) {
                $order->payment_id = $request->upi_id;
            }
            $order->save();

            $payment_id = null;

            switch ($request->payment_type) {
                case 'card':
                    $payment_id = $request->card_no;
                    break;

                case 'cheque':
                    $payment_id = $request->cheque_no;
                    break;

                case 'upi':
                    $payment_id = $request->upi_id;
                    break;
            }

            $lastBalance = CustomerLedger::where('user_id', $request->user_id)
                ->latest('id')
                ->value('balance');

            $lastBalance = $lastBalance ?? 0; // agar pehli entry hai to 0


            $newBalance = $lastBalance - $request->paid_amount;


            $customer = User::where('id', $request->user_id)->first();


            CustomerLedger::create([
                'user_id' => $request->user_id,
                'customer' => $customer->name,
                'order_id' => $order->order_serial_no,
                'amount' => $request->paid_amount,
                'balance'      => $newBalance,
                'payment_id' => $payment_id,
                'payment_type' => 'Refund',
                'note' => 'POS Refund',


            ]);

            return response()->json([
                'message'       => 'Payment',
                'paid_amount'   => $paid_amount,
                'payment_type'  => $order->payment_type,
                'payment_date'  => $order->payment_date,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
