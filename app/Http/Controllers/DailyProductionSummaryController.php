<?php

namespace App\Http\Controllers;

use App\Models\DailyProduction;
use App\Models\MaterialUsage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyProductionSummaryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $from = (string) ($request->string('from')->toString() ?: today()->toDateString());
        $to = (string) ($request->string('to')->toString() ?: $from);

        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        $productions = DailyProduction::query()
            ->with(['finishedProduct:id,name,sku,size,color,unit', 'supervisor:id,name', 'creator:id,name'])
            ->whereDate('production_date', '>=', $from)
            ->whereDate('production_date', '<=', $to)
            ->orderBy('production_date')
            ->orderBy('id')
            ->get();

        $producedByProduct = $productions
            ->groupBy('finished_product_id')
            ->map(function ($rows) {
                $product = $rows->first()->finishedProduct;

                return (object) [
                    'product' => $product,
                    'batches' => $rows->count(),
                    'quantity' => round((float) $rows->sum('quantity'), 3),
                    'rejected' => round((float) $rows->sum('rejected_quantity'), 3),
                ];
            })
            ->sortByDesc('quantity')
            ->values();

        $usages = MaterialUsage::query()
            ->with(['rawMaterial:id,name,sku,unit', 'issuedTo:id,name', 'creator:id,name'])
            ->whereDate('usage_date', '>=', $from)
            ->whereDate('usage_date', '<=', $to)
            ->orderBy('usage_date')
            ->orderBy('id')
            ->get();

        $consumedByMaterial = $usages
            ->groupBy('raw_material_id')
            ->map(function ($rows) {
                $material = $rows->first()->rawMaterial;

                return (object) [
                    'material' => $material,
                    'entries' => $rows->count(),
                    'quantity' => round((float) $rows->sum('quantity'), 3),
                    'total_cost' => round((float) $rows->sum('total_cost'), 2),
                ];
            })
            ->sortByDesc('total_cost')
            ->values();

        $summary = [
            'totalProduced' => round((float) $productions->sum('quantity'), 3),
            'totalRejected' => round((float) $productions->sum('rejected_quantity'), 3),
            'productTypes' => $producedByProduct->count(),
            'materialTypes' => $consumedByMaterial->count(),
            'totalMaterialCost' => round((float) $usages->sum('total_cost'), 2),
        ];

        return view('productions.summary', compact(
            'from',
            'to',
            'productions',
            'producedByProduct',
            'usages',
            'consumedByMaterial',
            'summary',
        ));
    }
}
