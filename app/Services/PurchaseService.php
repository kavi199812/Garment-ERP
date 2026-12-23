<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\Purchase;
use App\Models\RawMaterial;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly ExpenseSyncService $expenseSyncService,
    ) {}

    public function generateReferenceNo(): string
    {
        $prefix = 'PUR-'.now()->format('Y').'-';

        $last = Purchase::withTrashed()
            ->where('reference_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('reference_no');

        $next = $last ? ((int) str_replace($prefix, '', $last)) + 1 : 1;

        return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create a purchase invoice (GRN), increment raw material stock, log stock movements,
     * and optionally record an initial supplier payment + synced expense.
     */
    public function createPurchase(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
            $subtotal = 0.0;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $qty = round((float) $row['quantity'], 3);
                $unitCost = round((float) $row['unit_cost'], 4);
                $lineTotal = round($qty * $unitCost, 2);
                $subtotal = round($subtotal + $lineTotal, 2);

                $preparedItems[] = [
                    'raw_material_id' => (int) $row['raw_material_id'],
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'total' => $lineTotal,
                ];
            }

            $discount = round((float) ($data['discount'] ?? 0), 2);
            $tax = round((float) ($data['tax'] ?? 0), 2);
            $shipping = round((float) ($data['shipping_cost'] ?? 0), 2);
            $totalAmount = round(max(0, $subtotal - $discount + $tax + $shipping), 2);
            $initialPaid = round((float) ($data['paid_amount'] ?? 0), 2);

            if ($initialPaid > $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Paid amount cannot exceed the grand total ('.number_format($totalAmount, 2).').',
                ]);
            }

            $purchase = Purchase::create([
                'reference_no' => $this->generateReferenceNo(),
                'supplier_id' => (int) $data['supplier_id'],
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping_cost' => $shipping,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'payment_status' => PaymentStatus::Unpaid,
                'notes' => $data['notes'] ?? null,
            ]);

            $materials = RawMaterial::whereIn('id', array_column($preparedItems, 'raw_material_id'))
                ->get()
                ->keyBy('id');

            foreach ($preparedItems as $item) {
                $purchase->items()->create($item);

                $this->stockService->recordMovement(
                    item: $materials->get($item['raw_material_id']),
                    type: StockMovementType::Purchase,
                    direction: StockDirection::In,
                    quantity: $item['quantity'],
                    unitCost: $item['unit_cost'],
                    reference: $purchase,
                    movementDate: $data['purchase_date'],
                    notes: "Purchase GRN {$purchase->reference_no}",
                );
            }

            if ($initialPaid > 0) {
                $this->recordPayment($purchase, [
                    'payment_date' => $data['purchase_date'],
                    'amount' => $initialPaid,
                    'payment_method' => $data['payment_method'] ?? PaymentMethod::Cash->value,
                    'transaction_ref' => $data['transaction_ref'] ?? null,
                    'notes' => 'Initial payment on purchase '.$purchase->reference_no,
                ]);
            }

            return $purchase->fresh(['supplier', 'items.rawMaterial', 'payments']);
        });
    }

    /**
     * Record a partial or full payment against a purchase invoice and auto-sync to expenses.
     */
    public function recordPayment(Purchase $purchase, array $data): SupplierPayment
    {
        return DB::transaction(function () use ($purchase, $data) {
            /** @var Purchase $locked */
            $locked = Purchase::lockForUpdate()->findOrFail($purchase->id);

            $amount = round((float) $data['amount'], 2);
            $remainingDue = round((float) $locked->total_amount - (float) $locked->paid_amount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount must be greater than zero.',
                ]);
            }

            if ($amount > $remainingDue) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount cannot exceed the remaining due balance ('.number_format($remainingDue, 2).').',
                ]);
            }

            $payment = SupplierPayment::create([
                'supplier_id' => $locked->supplier_id,
                'purchase_id' => $locked->id,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? PaymentMethod::Cash->value,
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->expenseSyncService->syncSupplierPayment($payment);
            $this->recalculatePurchasePaymentStatus($locked);

            return $payment;
        });
    }

    /**
     * Reverse a supplier payment, remove its synced expense, and recalculate the purchase status.
     */
    public function reversePayment(SupplierPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $purchaseId = $payment->purchase_id;

            $this->expenseSyncService->removeForReference($payment);
            $amount = number_format((float) $payment->amount, 2);
            $paymentId = $payment->id;
            $payment->delete();

            activity('inventory')
                ->event('reversed')
                ->withProperties([
                    'supplier_payment_id' => $paymentId,
                    'purchase_id' => $purchaseId,
                    'amount' => (float) $payment->amount,
                    'ip_address' => request()?->ip(),
                ])
                ->log("Reversed Supplier Payment #{$paymentId} (Amount: {$amount})");

            if ($purchaseId) {
                $purchase = Purchase::lockForUpdate()->find($purchaseId);
                if ($purchase) {
                    $this->recalculatePurchasePaymentStatus($purchase);
                }
            }
        });
    }

    /**
     * Delete a purchase invoice (Admin-only): reverse stock via immutable return movements,
     * reverse any linked payments & synced expenses, and soft-delete the purchase.
     */
    public function deletePurchase(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase) {
            /** @var Purchase $locked */
            $locked = Purchase::lockForUpdate()
                ->with(['items.rawMaterial', 'payments'])
                ->findOrFail($purchase->id);

            foreach ($locked->items as $item) {
                $this->stockService->recordMovement(
                    item: $item->rawMaterial,
                    type: StockMovementType::PurchaseReturn,
                    direction: StockDirection::Out,
                    quantity: (float) $item->quantity,
                    unitCost: (float) $item->unit_cost,
                    reference: $locked,
                    movementDate: today()->toDateString(),
                    notes: "Reversal of deleted purchase {$locked->reference_no}",
                );
            }

            foreach ($locked->payments as $payment) {
                $this->expenseSyncService->removeForReference($payment);
                $payment->delete();
            }

            $locked->forceFill([
                'paid_amount' => 0,
                'payment_status' => PaymentStatus::Unpaid,
            ])->save();

            $totalFormatted = number_format((float) $locked->total_amount, 2);
            $locked->delete();

            activity('inventory')
                ->performedOn($locked)
                ->event('deleted')
                ->withProperties([
                    'reference_no' => $locked->reference_no,
                    'total_amount' => (float) $locked->total_amount,
                    'ip_address' => request()?->ip(),
                ])
                ->log("Deleted Purchase Invoice #{$locked->reference_no} (Total: {$totalFormatted})");
        });
    }

    private function recalculatePurchasePaymentStatus(Purchase $purchase): void
    {
        $paidAmount = round((float) $purchase->payments()->sum('amount'), 2);
        $totalAmount = round((float) $purchase->total_amount, 2);

        $status = match (true) {
            $paidAmount <= 0 => PaymentStatus::Unpaid,
            $paidAmount >= $totalAmount => PaymentStatus::Paid,
            default => PaymentStatus::Partial,
        };

        $purchase->forceFill([
            'paid_amount' => $paidAmount,
            'payment_status' => $status,
        ])->save();
    }
}
