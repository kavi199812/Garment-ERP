<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Models\FinishedProduct;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesService
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    public function generateInvoiceNo(): string
    {
        $prefix = 'INV-'.now()->format('Y').'-';

        $last = Sale::withTrashed()
            ->where('invoice_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('invoice_no');

        $next = $last ? ((int) str_replace($prefix, '', $last)) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a POS / Sales invoice, decrement finished product stock, and log immutable 'out' stock movements.
     */
    public function createSale(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $subtotal = 0.0;
            $preparedItems = [];

            $productIds = collect($data['items'])->pluck('finished_product_id')->unique()->all();
            $products = FinishedProduct::whereIn('id', $productIds)->get()->keyBy('id');

            foreach ($data['items'] as $row) {
                $product = $products->get((int) $row['finished_product_id']);
                $qty = round((float) $row['quantity'], 3);
                $unitPrice = round((float) $row['unit_price'], 2);
                $lineTotal = round($qty * $unitPrice, 2);
                $subtotal = round($subtotal + $lineTotal, 2);

                $preparedItems[] = [
                    'product' => $product,
                    'finished_product_id' => $product->id,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount' => 0,
                    'unit_cost' => (float) $product->cost_price,
                    'total' => $lineTotal,
                ];
            }

            $discount = round((float) ($data['discount'] ?? 0), 2);
            $tax = round((float) ($data['tax'] ?? 0), 2);
            $totalAmount = round(max(0, $subtotal - $discount + $tax), 2);
            $tendered = round((float) ($data['paid_amount'] ?? 0), 2);
            $paidAmount = min($tendered, $totalAmount);
            $changeAmount = round(max(0, $tendered - $totalAmount), 2);

            $status = match (true) {
                $paidAmount <= 0 && $totalAmount > 0 => PaymentStatus::Unpaid,
                $paidAmount >= $totalAmount => PaymentStatus::Paid,
                default => PaymentStatus::Partial,
            };

            $saleDate = $data['sale_date'] ?? today()->toDateString();

            $sale = Sale::create([
                'invoice_no' => $this->generateInvoiceNo(),
                'customer_id' => ! empty($data['customer_id']) ? (int) $data['customer_id'] : null,
                'sale_date' => $saleDate,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'payment_status' => $status,
                'payment_method' => PaymentMethod::tryFrom($data['payment_method'] ?? 'cash') ?? PaymentMethod::Cash,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                $product = $item['product'];
                unset($item['product']);

                $sale->items()->create($item);

                $this->stockService->recordMovement(
                    item: $product,
                    type: StockMovementType::Sale,
                    direction: StockDirection::Out,
                    quantity: $item['quantity'],
                    unitCost: $item['unit_cost'],
                    reference: $sale,
                    movementDate: $saleDate,
                    notes: "POS Sale {$sale->invoice_no}",
                );
            }

            return $sale->fresh(['customer', 'items.finishedProduct', 'creator']);
        });
    }

    /**
     * Collect a partial or full due payment on a credit sale invoice.
     */
    public function collectPayment(Sale $sale, float $amount, string $paymentMethod = 'cash', ?string $notes = null): Sale
    {
        return DB::transaction(function () use ($sale, $amount, $paymentMethod, $notes) {
            /** @var Sale $locked */
            $locked = Sale::lockForUpdate()->findOrFail($sale->id);

            $amount = round($amount, 2);
            $remainingDue = round(max(0, (float) $locked->total_amount - (float) $locked->paid_amount), 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }

            if ($amount > $remainingDue) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount cannot exceed remaining due ('.number_format($remainingDue, 2).').',
                ]);
            }

            $newPaid = round((float) $locked->paid_amount + $amount, 2);
            $newStatus = $newPaid >= (float) $locked->total_amount ? PaymentStatus::Paid : PaymentStatus::Partial;

            $methodLabel = (PaymentMethod::tryFrom($paymentMethod) ?? PaymentMethod::Cash)->label();
            $entry = '['.now()->format('d M Y')."] Collected ".number_format($amount, 2)." via {$methodLabel}".($notes ? " — {$notes}" : '');
            $combinedNotes = trim(implode("\n", array_filter([$locked->notes, $entry])));

            $locked->update([
                'paid_amount' => $newPaid,
                'payment_status' => $newStatus,
                'notes' => $combinedNotes,
            ]);

            return $locked->fresh(['customer', 'items.finishedProduct']);
        });
    }

    /**
     * Admin-only deletion of a sale invoice: reverses finished product stock via SaleReturn movement.
     */
    public function deleteSale(Sale $sale): void
    {
        DB::transaction(function () use ($sale) {
            /** @var Sale $locked */
            $locked = Sale::lockForUpdate()->with('items.finishedProduct')->findOrFail($sale->id);

            foreach ($locked->items as $item) {
                $this->stockService->recordMovement(
                    item: $item->finishedProduct,
                    type: StockMovementType::SaleReturn,
                    direction: StockDirection::In,
                    quantity: (float) $item->quantity,
                    unitCost: (float) $item->unit_cost,
                    reference: $locked,
                    movementDate: today()->toDateString(),
                    notes: "Reversal of deleted invoice {$locked->invoice_no}",
                );
            }

            $totalFormatted = number_format((float) $locked->total_amount, 2);
            $locked->delete();

            activity('sales')
                ->performedOn($locked)
                ->event('deleted')
                ->withProperties([
                    'invoice_no' => $locked->invoice_no,
                    'total_amount' => (float) $locked->total_amount,
                    'ip_address' => request()?->ip(),
                ])
                ->log("Deleted Sale Invoice #{$locked->invoice_no} (Total: {$totalFormatted})");
        });
    }
}
