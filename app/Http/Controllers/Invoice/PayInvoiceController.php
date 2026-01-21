<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice;

class PayInvoiceController extends Controller
{
    public function pay(Request $request, Invoice $invoice)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
        ]);

        $paid = $invoice->paid_amount ?? 0;
        $remaining = $invoice->total_sum - $paid;

        $amount = $request->input('amount');
        if ($amount > $remaining) {
            return response()->json(['error' => 'Cannot pay more than remaining amount'], 422);
        }

        $invoice->paid_amount = $paid + $amount;
        $invoice->payment_date = $request->input('payment_date');
        $invoice->save();

        return response()->json([
            'success' => true,
            'invoice_id' => $invoice->id,
            'paid_amount' => $invoice->paid_amount
        ]);
    }
}
