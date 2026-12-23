<?php

namespace App\Http\Controllers;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Enums\UnitOfMeasure;
use App\Http\Requests\StoreFinishedProductRequest;
use App\Http\Requests\UpdateFinishedProductRequest;
use App\Models\FinishedProduct;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinishedProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $stockFilter = (string) $request->string('stock');

        $products = FinishedProduct::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('size', 'like', "%{$search}%")
                        ->orWhere('color', 'like', "%{$search}%");
                });
            })
            ->when($stockFilter === 'low', fn ($q) => $q->where('current_stock', '>', 0)->lowStock())
            ->when($stockFilter === 'out', fn ($q) => $q->where('current_stock', '<=', 0))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => FinishedProduct::active()->count(),
            'lowStock' => FinishedProduct::active()->where('current_stock', '>', 0)->lowStock()->count(),
            'outOfStock' => FinishedProduct::active()->where('current_stock', '<=', 0)->count(),
        ];

        return view('finished-products.index', compact('products', 'search', 'stockFilter', 'summary'));
    }

    public function create(): View
    {
        $units = UnitOfMeasure::options();

        return view('finished-products.create', compact('units'));
    }

    public function store(StoreFinishedProductRequest $request, StockService $stockService): RedirectResponse
    {
        $data = $request->validated();
        $openingStock = (float) ($data['current_stock'] ?? 0);

        $product = DB::transaction(function () use ($data, $openingStock, $stockService) {
            $product = FinishedProduct::create([
                'name' => $data['name'],
                'sku' => $data['sku'],
                'barcode' => $data['barcode'] ?? null,
                'category' => $data['category'] ?? null,
                'size' => $data['size'] ?? null,
                'color' => $data['color'] ?? null,
                'unit' => $data['unit'],
                'reorder_level' => $data['reorder_level'],
                'cost_price' => $data['cost_price'] ?? 0,
                'selling_price' => $data['selling_price'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'],
            ]);

            if ($openingStock > 0) {
                $stockService->recordMovement(
                    item: $product,
                    type: StockMovementType::Opening,
                    direction: StockDirection::In,
                    quantity: $openingStock,
                    unitCost: (float) ($data['cost_price'] ?? 0),
                    notes: 'Opening finished goods stock',
                );
            }

            return $product;
        });

        return redirect()
            ->route('finished-products.index')
            ->with('success', "Finished product \"{$product->name}\" created successfully.");
    }

    public function show(Request $request, FinishedProduct $finishedProduct): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $movements = $finishedProduct->stockMovements()
                ->with('creator:id,name')
                ->limit(25)
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'date' => $m->movement_date->format('d M Y'),
                    'type' => $m->type->label(),
                    'direction' => $m->direction->value,
                    'quantity' => (float) $m->quantity,
                    'balance_after' => (float) $m->balance_after,
                    'notes' => $m->notes,
                    'by' => $m->creator?->name ?? 'System',
                ]);

            return response()->json([
                'product' => [
                    'id' => $finishedProduct->id,
                    'name' => $finishedProduct->name,
                    'sku' => $finishedProduct->sku,
                    'size' => $finishedProduct->size,
                    'color' => $finishedProduct->color,
                    'unit' => $finishedProduct->unit->value,
                    'current_stock' => (float) $finishedProduct->current_stock,
                    'reorder_level' => (float) $finishedProduct->reorder_level,
                ],
                'movements' => $movements,
            ]);
        }

        $movements = $finishedProduct->stockMovements()
            ->with('creator:id,name')
            ->paginate(20);

        return view('finished-products.show', compact('finishedProduct', 'movements'));
    }

    public function edit(FinishedProduct $finishedProduct): View
    {
        $units = UnitOfMeasure::options();

        return view('finished-products.edit', compact('finishedProduct', 'units'));
    }

    public function update(UpdateFinishedProductRequest $request, FinishedProduct $finishedProduct): RedirectResponse
    {
        $finishedProduct->update($request->validated());

        return redirect()
            ->route('finished-products.index')
            ->with('success', "Finished product \"{$finishedProduct->name}\" updated successfully.");
    }

    public function destroy(FinishedProduct $finishedProduct): RedirectResponse
    {
        if ((float) $finishedProduct->current_stock > 0) {
            return back()->with('error', 'Cannot delete a finished product while stock balance is greater than zero.');
        }

        $name = $finishedProduct->name;
        $finishedProduct->delete();

        return redirect()
            ->route('finished-products.index')
            ->with('success', "Finished product \"{$name}\" deleted.");
    }
}
