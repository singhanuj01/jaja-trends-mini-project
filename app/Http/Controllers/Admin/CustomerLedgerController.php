<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerLedger;
use Illuminate\Http\Request;
use DB;

class CustomerLedgerController extends Controller
{
    // ✅ CUSTOMER WISE SUMMARY (GROUP BY)
    public function customers()
    {
        $rows = CustomerLedger::select(
            'user_id',
            DB::raw("SUM(CASE WHEN type='debit' THEN amount ELSE 0 END) as total_debit"),
            DB::raw("SUM(CASE WHEN type='credit' THEN amount ELSE 0 END) as total_credit")
        )
            ->with('user:id,name,phone')
            ->groupBy('user_id')
            ->get();

        return $rows->map(function ($r) {
            return [
                'user' => $r->user,
                'total_debit' => $r->total_debit,
                'total_credit' => $r->total_credit,
                'balance' => $r->total_debit - $r->total_credit
            ];
        });
    }

    // ✅ SINGLE CUSTOMER LEDGER
    public function ledger($userId)
    {
        return CustomerLedger::where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->get();
    }

    // ✅ PAYMENT (CREDIT ENTRY)
    public function payment(Request $request)
    {
        $request->validate([
            'user_id' => 'required',
            'amount' => 'required|numeric|min:1'
        ]);

        CustomerLedger::create([
            'user_id' => $request->user_id,
            'type' => 'credit',
            'amount' => $request->amount,
            'note' => 'Payment received'
        ]);

        return response()->json(['success' => true]);
    }
}
