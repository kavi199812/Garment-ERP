<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDailyProductionRequest;
use App\Http\Requests\UpdateDailyProductionRequest;
use App\Models\DailyProduction;
use App\Models\Employee;
use App\Models\FinishedProduct;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyProductionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['finished_product_id', 'from', 'to']);

        $query = DailyProduction::query()
            ->with(['finishedProduct:id,name,sku,size,color,unit', 'supervisor:id,name', 'creator:id,name'])
            ->when(! empty($filters['finished_product_id']), fn ($q) => $q->where('finished_product_id', $filters['finished_product_id']))
            ->when(! empty($filters['from']), fn ($q) => $q->whereDate('production_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($q) => $q->whereDate('production_date', '<=', $filters['to']));

        $summary = [
            'todayProduced' => (float) DailyProduction::whereDate('production_date', today())->sum('quantity'),
            'filteredProduced' => (float) (clone $query)->sum('quantity'),
            'filteredRejected' => (float) (clone $query)->sum('rejected_quantity'),
            'entriesCount' => (clone $query)->count(),
        ];

        $productions = $query
            ->latest('production_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $products = FinishedProduct::orderBy('name')->get(['id', 'name', 'sku', 'size', 'color']);

        return view('productions.index', compact('productions', 'products', 'filters', 'summary'));
    }

    public function create(): View
    {
        $products = FinishedProduct::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'size', 'color', 'unit', 'current_stock'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'label' => trim($p->name.($p->size ? " ({$p->size}" : '').($p->color ? ($p->size ? ", {$p->color})" : " ({$p->color})") : ($p->size ? ')' : ''))).' — '.$p->sku,
                'unit' => $p->unit->value,
                'current_stock' => (float) $p->current_stock,
            ])
            ->values();

        $supervisors = Employee::active()->orderBy('name')->get(['id', 'name', 'employee_code']);

        return view('productions.create', compact('products', 'supervisors'));
    }

    public function store(StoreDailyProductionRequest $request, ProductionService $productionService): RedirectResponse
    {
        $entries = $productionService->logDailyProduction($request->validated());

        return redirect()
            ->route('productions.index')
            ->with('success', $entries->count().' daily production entry/entries logged and finished stock updated.');
    }

    public function edit(DailyProduction $production): View
    {
        $production->load('finishedProduct');
        $supervisors = Employee::active()->orderBy('name')->get(['id', 'name', 'employee_code']);

        return view('productions.edit', compact('production', 'supervisors'));
    }

    public function update(
        UpdateDailyProductionRequest $request,
        DailyProduction $production,
        ProductionService $productionService,
    ): RedirectResponse {
        $productionService->updateDailyProduction($production, $request->validated());

        return redirect()
            ->route('productions.index')
            ->with('success', "Production batch {$production->batch_no} updated.");
    }

    public function destroy(DailyProduction $production, ProductionService $productionService): RedirectResponse
    {
        $batch = $production->batch_no;
        $productionService->deleteDailyProduction($production);

        return redirect()
            ->route('productions.index')
            ->with('success', "Production batch {$batch} deleted and finished stock reversed.");
    }
}
