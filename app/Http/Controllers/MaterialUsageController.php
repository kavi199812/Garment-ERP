<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaterialUsageRequest;
use App\Models\Employee;
use App\Models\MaterialUsage;
use App\Models\RawMaterial;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialUsageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['raw_material_id', 'from', 'to']);

        $query = MaterialUsage::query()
            ->with(['rawMaterial:id,name,sku,unit', 'issuedTo:id,name', 'creator:id,name'])
            ->when(! empty($filters['raw_material_id']), fn ($q) => $q->where('raw_material_id', $filters['raw_material_id']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('usage_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('usage_date', '<=', $filters['to']));

        $summary = [
            'entriesCount' => (clone $query)->count(),
            'todayEntries' => MaterialUsage::whereDate('usage_date', today())->count(),
            'filteredCost' => (float) (clone $query)->sum('total_cost'),
        ];

        $usages = $query
            ->latest('usage_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $rawMaterials = RawMaterial::orderBy('name')->get(['id', 'name', 'sku']);

        return view('material-usages.index', compact('usages', 'rawMaterials', 'filters', 'summary'));
    }

    public function create(): View
    {
        $rawMaterials = RawMaterial::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit', 'current_stock', 'average_cost'])
            ->map(fn ($m) => [
                'id' => $m->id,
                'name' => $m->name,
                'sku' => $m->sku,
                'unit' => $m->unit->value,
                'current_stock' => (float) $m->current_stock,
                'average_cost' => (float) $m->average_cost,
            ])
            ->values();

        $employees = Employee::active()->orderBy('name')->get(['id', 'name', 'employee_code']);

        return view('material-usages.create', compact('rawMaterials', 'employees'));
    }

    public function store(StoreMaterialUsageRequest $request, ProductionService $productionService): RedirectResponse
    {
        $entries = $productionService->recordMaterialUsage($request->validated());

        return redirect()
            ->route('material-usages.index')
            ->with('success', $entries->count().' material usage entry/entries recorded and raw material stock deducted.');
    }

    public function destroy(MaterialUsage $materialUsage, ProductionService $productionService): RedirectResponse
    {
        $productionService->deleteMaterialUsage($materialUsage);

        return redirect()
            ->route('material-usages.index')
            ->with('success', 'Material usage entry deleted and raw material stock restored.');
    }
}
