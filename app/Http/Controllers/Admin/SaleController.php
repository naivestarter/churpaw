<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SaleController extends Controller
{
    public function index()
    {
        $sales = Sale::withCount('products')->orderByDesc('starts_at')->orderByDesc('id')->get();

        return view('admin.sales.index', ['sales' => $sales, 'featuredId' => Sale::featured()?->id]);
    }

    public function create()
    {
        $sale = new Sale(['is_active' => true, 'discount_percent' => 20, 'starts_at' => now()->startOfHour(), 'ends_at' => now()->startOfHour()->addDays(7)]);

        return view('admin.sales.form', ['sale' => $sale, 'products' => Product::ordered()->get(), 'picked' => [], 'warnings' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $items] = $this->payload($request);
        $sale = Sale::create($data);
        $sale->syncProducts($items);

        return redirect()->route('admin.sales.edit', $sale)->with('status', 'Sale created.');
    }

    public function edit(Sale $sale)
    {
        $picked = $sale->products->mapWithKeys(fn ($p) => [$p->id => $p->pivot->discount_percent])->all();

        return view('admin.sales.form', [
            'sale' => $sale,
            'products' => Product::ordered()->get(),
            'picked' => $picked,
            'warnings' => $sale->is_active ? Sale::warningsFor($sale->starts_at, $sale->ends_at, $sale->id) : [],
        ]);
    }

    /** Overlapping sales are allowed: this always saves, and the warnings are shown on the form afterwards. */
    public function update(Request $request, Sale $sale): RedirectResponse
    {
        [$data, $items] = $this->payload($request);
        $sale->update($data);
        $sale->syncProducts($items);

        return back()->with('status', 'Changes saved.');
    }

    public function destroy(Sale $sale): RedirectResponse
    {
        $sale->delete();

        return redirect()->route('admin.sales.index')->with('status', 'Sale deleted.');
    }

    public function toggle(Request $request, Sale $sale): JsonResponse|RedirectResponse
    {
        $sale->update(['is_active' => ! $sale->is_active]);
        $msg = $sale->is_active ? 'Sale switched on.' : 'Sale switched off.';

        return $request->expectsJson() ? response()->json(['message' => $msg, 'value' => $sale->is_active]) : back()->with('status', $msg);
    }

    /** Live, non-blocking warnings while the dates are being typed. */
    public function check(Request $request): JsonResponse
    {
        $d = $request->validate(['starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date'], 'ignore' => ['nullable', 'integer']]);
        $start = Carbon::parse($d['starts_at']);
        $end = Carbon::parse($d['ends_at']);

        return response()->json(['warnings' => $end->gt($start) ? Sale::warningsFor($start, $end, $d['ignore'] ?? null) : []]);
    }

    private function payload(Request $request): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'discount_percent' => ['required', 'numeric', 'min:1', 'max:90'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'products' => ['array', 'max:500'],
            'products.*' => ['integer', 'exists:products,id'],
            'overrides' => ['array'],
            'overrides.*' => ['nullable', 'numeric', 'min:1', 'max:90'],
        ], [
            'ends_at.after' => 'The end must be after the start.',
            'discount_percent.min' => 'Choose a discount between 1% and 90%.',
            'discount_percent.max' => 'Choose a discount between 1% and 90%.',
            'overrides.*.min' => 'A product discount must be between 1% and 90%.',
            'overrides.*.max' => 'A product discount must be between 1% and 90%.',
        ]);

        $items = [];
        foreach (array_unique($v['products'] ?? []) as $id) {
            $o = $v['overrides'][$id] ?? null;
            $items[(int) $id] = ($o === null || $o === '') ? null : (float) $o;   // overrides apply only to ticked products
        }

        return [[
            'name' => $v['name'],
            'discount_percent' => $v['discount_percent'],
            'starts_at' => Carbon::parse($v['starts_at']),
            'ends_at' => Carbon::parse($v['ends_at']),
            'is_active' => $request->boolean('is_active'),
        ], $items];
    }
}
