<?php

namespace App\Http\Controllers;

use App\Enums\StockDirection;
use App\Enums\StockMovementType;
use App\Enums\UnitOfMeasure;
use App\Http\Requests\StoreRawMaterialRequest;
use App\Http\Requests\UpdateRawMaterialRequest;
use App\Models\RawMaterial;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RawMaterialController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $lowStockOnly = $request->boolean('low_stock');

        $materials = RawMaterial::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($lowStockOnly, fn ($query) => $query->lowStock())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $lowStockCount = RawMaterial::active()->lowStock()->count();

        return view('raw-materials.index', compact('materials', 'search', 'lowStockOnly', 'lowStockCount'));
    }

    public function create(): View
    {
        $units = UnitOfMeasure::options();

        return view('raw-materials.create', compact('units'));
    }

    public function store(StoreRawMaterialRequest $request, StockService $stockService): RedirectResponse
    {
        $data = $request->validated();
        $openingStock = (float) ($data['current_stock'] ?? 0);
        $openingUnitCost = (float) ($data['opening_unit_cost'] ?? 0);

        $material = DB::transaction(function () use ($data, $openingStock, $openingUnitCost, $stockService) {
            $material = RawMaterial::create([
                'name' => $data['name'],
                'sku' => $data['sku'],
                'category' => $data['category'] ?? null,
                'color' => $data['color'] ?? null,
                'unit' => $data['unit'],
                'reorder_level' => $data['reorder_level'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'],
            ]);

            if ($openingStock > 0) {
                $stockService->recordMovement(
                    item: $material,
                    type: StockMovementType::Opening,
                    direction: StockDirection::In,
                    quantity: $openingStock,
                    unitCost: $openingUnitCost,
                    notes: 'Opening stock balance',
                );
            }

            return $material;
        });

        return redirect()
            ->route('raw-materials.index')
            ->with('success', "Raw material \"{$material->name}\" created successfully.");
    }

    public function show(Request $request, RawMaterial $rawMaterial): View|JsonResponse
    {
        if ($request->expectsJson()) {
            $movements = $rawMaterial->stockMovements()
                ->with('creator:id,name')
                ->limit(25)
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'date' => $m->movement_date->format('d M Y'),
                    'type' => $m->type->label(),
                    'direction' => $m->direction->value,
                    'quantity' => (float) $m->quantity,
                    'unit_cost' => (float) $m->unit_cost,
                    'balance_after' => (float) $m->balance_after,
                    'notes' => $m->notes,
                    'by' => $m->creator?->name ?? 'System',
                ]);

            return response()->json([
                'material' => [
                    'id' => $rawMaterial->id,
                    'name' => $rawMaterial->name,
                    'sku' => $rawMaterial->sku,
                    'unit' => $rawMaterial->unit->value,
                    'current_stock' => (float) $rawMaterial->current_stock,
                    'reorder_level' => (float) $rawMaterial->reorder_level,
                    'is_low_stock' => $rawMaterial->isLowStock(),
                ],
                'movements' => $movements,
            ]);
        }

        $movements = $rawMaterial->stockMovements()
            ->with('creator:id,name')
            ->paginate(20);

        return view('raw-materials.show', compact('rawMaterial', 'movements'));
    }

    public function edit(RawMaterial $rawMaterial): View
    {
        $units = UnitOfMeasure::options();

        return view('raw-materials.edit', compact('rawMaterial', 'units'));
    }

    public function update(UpdateRawMaterialRequest $request, RawMaterial $rawMaterial): RedirectResponse
    {
        $rawMaterial->update($request->validated());

        return redirect()
            ->route('raw-materials.index')
            ->with('success', "Raw material \"{$rawMaterial->name}\" updated successfully.");
    }

    public function destroy(RawMaterial $rawMaterial): RedirectResponse
    {
        if ((float) $rawMaterial->current_stock > 0) {
            return back()->with('error', 'Cannot delete a raw material while stock balance is greater than zero.');
        }

        $name = $rawMaterial->name;
        $rawMaterial->delete();

        return redirect()
            ->route('raw-materials.index')
            ->with('success', "Raw material \"{$name}\" deleted.");
    }
}
