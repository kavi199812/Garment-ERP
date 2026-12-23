<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierPaymentRequest;
use App\Models\Purchase;
use App\Models\SupplierPayment;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;

class SupplierPaymentController extends Controller
{
    public function store(
        StoreSupplierPaymentRequest $request,
        Purchase $purchase,
        PurchaseService $purchaseService,
    ): RedirectResponse {
        $payment = $purchaseService->recordPayment($purchase, $request->validated());

        return back()->with(
            'success',
            'Payment of '.number_format((float) $payment->amount, 2)." recorded for {$purchase->reference_no} and synced to expenses."
        );
    }

    public function destroy(
        SupplierPayment $supplierPayment,
        PurchaseService $purchaseService,
    ): RedirectResponse {
        $amount = number_format((float) $supplierPayment->amount, 2);
        $purchaseService->reversePayment($supplierPayment);

        return back()->with('success', "Payment of {$amount} reversed and removed from expenses.");
    }
}
