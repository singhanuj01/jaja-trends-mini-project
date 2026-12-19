<?php

namespace App\Http\Controllers\Frontend;

use Exception;
use App\Models\ReturnAndRefund;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaginateRequest;
use App\Services\ReturnAndRefundService;
use App\Http\Requests\ReturnAndRefundRequest;
use App\Http\Resources\ReturnAndRefundResource;
use App\Http\Resources\ReturnAndRefundDetailsResource;
use App\Models\User;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReturnAndRefundController extends Controller
{
    private ReturnAndRefundService $returnAndRefundService;

    public function __construct(ReturnAndRefundService $returnAndRefundService)
    {
        $this->returnAndRefundService = $returnAndRefundService;
    }

    public function index(
        PaginateRequest $request
    ): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory {
        try {
            return ReturnAndRefundResource::collection($this->returnAndRefundService->list($request, true));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(ReturnAndRefundRequest $request): \Illuminate\Http\Response | ReturnAndRefundResource | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new ReturnAndRefundResource($this->returnAndRefundService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(ReturnAndRefund $returnAndRefund): \Illuminate\Foundation\Application|\Illuminate\Http\Response|ReturnAndRefundDetailsResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new ReturnAndRefundDetailsResource($this->returnAndRefundService->show($returnAndRefund, true));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function withdraw(Request $request)
    {
        // dd($request);
        $request->validate([
            'bank_name'       => 'required',
            'account_number'  => 'required',
            'ifsc_code'   => 'required',
            'withdraw_amount'   => 'required',
            'upiaddress'   => 'required',
            'branch_name'   => 'required',



        ]);

        try {

            $userData = User::where('id', Auth::user()->id)->first();

            if (!$userData) {
                return response()->json([
                    'message' => 'User order not found'
                ], 404);
            }

            if ($userData->referr_earn_wallet < $request->withdraw_amount) {
                return response()->json([
                    'message' => 'Insufficient balance for withdrawal'
                ], 400);
            }

            // $userData->bank_name   = $request->bank_name;
            // $userData->account_number  = $request->account_number;
            // $userData->ifsc_code  = $request->ifsc_code;
            // $userData->upiaddress  = $request->upiaddress;
            // $userData->bank_holder_name  = $request->branch_name;
            // $userData->referr_earn_wallet  = $request->withdraw_amount;



            // $userData->save();

            WithdrawRequest::create(
                [
                    'customer_id'        => Auth::user()->id,
                    'name' => Auth::user()->name,
                    'phone' => Auth::user()->phone,
                    'bank_name' => $request->bank_name,
                    'account_number'    => $request->account_number,
                    'ifsc_code' => $request->ifsc_code,
                    'upiaddress' => $request->upiaddress,
                    'bank_holder_name' => $request->branch_name,
                    'payment_status'         => 'Pending',
                    'amount' => $request->withdraw_amount,
                ]
            );

            return response()->json([
                'message'       => 'Withdraw',

            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Something went wrong',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
