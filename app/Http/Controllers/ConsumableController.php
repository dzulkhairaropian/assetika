<?php

namespace App\Http\Controllers;

use App\Exports\ConsumableStockOpnameCsvExport;
use App\Exports\ConsumableStockOpnameExport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Consumable;
use App\Models\Product;
use App\Models\User;
use App\Services\ConsumableService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel;

class ConsumableController extends Controller
{
    protected ConsumableService $consumableService;

    public function __construct(ConsumableService $consumableService)
    {
        $this->consumableService = $consumableService;
    }

    public function index(Request $request)
    {
        $query = Consumable::with(['product.brand', 'product.category'])->inventoryFilters($request->query());
        $consumableSummary = ['total' => (clone $query)->count()];
        foreach (['in_stock', 'low_stock', 'out_of_stock'] as $level) {
            $consumableSummary[$level] = (clone $query)->stockLevel($level)->count();
        }
        $query->stockLevel($request->input('tab') ?: $request->input('status'));

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $sortBy = $request->input('sort_by');
        $sortDir = strtolower((string) $request->input('sort_dir')) === 'asc' ? 'asc' : 'desc';

        if ($sortBy === 'name') {
            $query->orderBy(Product::select('name')->whereColumn('products.id', 'consumables.product_id'), $sortDir);
        } elseif ($sortBy === 'category') {
            $query->orderBy(
                Category::select('categories.name')
                    ->join('products', 'products.category_id', '=', 'categories.id')
                    ->whereColumn('products.id', 'consumables.product_id'),
                $sortDir
            );
        } elseif ($sortBy === 'quantity' || $sortBy === 'qty') {
            $query->orderBy('quantity', $sortDir);
        } elseif ($sortBy === 'purchase_cost' || $sortBy === 'cost') {
            $query->orderBy('purchase_cost', $sortDir);
        } elseif ($sortBy === 'created_at') {
            $query->orderBy('created_at', $sortDir)->orderBy('id', $sortDir);
        } else {
            $query->latest()->orderByDesc('id');
        }

        $consumables = $query->paginate($perPage)->withQueryString();

        $products = Product::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Consumable');
        })->get();

        $categories = Category::whereHas('masterCategory', function ($q) {
            $q->where('name', 'IT Consumable');
        })->orderBy('name')->get();

        $brands = Brand::orderBy('name')->get();

        return view('pages.consumables.index', compact('consumables', 'products', 'categories', 'brands', 'consumableSummary'));
    }

    public function create()
    {
        // Consumables are products with master categories that are consumables
        $products = Product::with(['brand', 'category'])
            ->whereHas('masterCategory', function ($q) {
                $q->where('name', 'IT Consumable');
            })->get();

        $productOpts = $products->map(fn ($p) => [
            'id' => $p->id,
            'text' => ($p->brand->name ?? '').' - '.$p->name.' ('.($p->category->name ?? '').')',
        ])->values()->all();

        return view('pages.consumables.create', compact('productOpts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id|unique:consumables,product_id',
            'quantity' => 'required|integer|min:0',
            'low_threshold' => 'required|integer|min:0',
            'purchase_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        Consumable::create($validated);

        if ($request->has('create_another')) {
            return redirect()->route('consumables.create')->with('success', 'Consumable created successfully. Add another one.');
        }

        return redirect()->route('consumables.index')->with('success', 'Consumable created successfully.');
    }

    public function show(Consumable $consumable)
    {
        $consumable->load(['product.brand', 'product.category', 'status']);

        $transactions = $consumable->transactions()
            ->with(['user', 'checkedOutToUser'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('pages.consumables.show', compact('consumable', 'transactions'));
    }

    public function edit(Consumable $consumable)
    {
        $products = Product::with(['brand', 'category'])
            ->whereHas('masterCategory', function ($q) {
                $q->where('name', 'IT Consumable');
            })->get();

        $productOpts = $products->map(fn ($p) => [
            'id' => $p->id,
            'text' => ($p->brand->name ?? '').' - '.$p->name.' ('.($p->category->name ?? '').')',
        ])->values()->all();

        return view('pages.consumables.edit', compact('consumable', 'productOpts'));
    }

    public function update(Request $request, Consumable $consumable)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id|unique:consumables,product_id,'.$consumable->id,
            'quantity' => 'required|integer|min:0',
            'low_threshold' => 'required|integer|min:0',
            'purchase_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $consumable->update($validated);

        return redirect()->route('consumables.index')->with('success', 'Consumable updated successfully.');
    }

    public function destroy(Consumable $consumable)
    {
        $consumable->delete();

        return redirect()->route('consumables.index')->with('success', 'Consumable deleted successfully.');
    }

    public function restock(Consumable $consumable)
    {
        return view('pages.consumables.restock', compact('consumable'));
    }

    public function processRestock(Request $request, Consumable $consumable)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'evidence' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
            'transaction_date' => 'required|date',
        ]);

        $this->consumableService->processRestock($consumable, (int) $request->quantity, $request->all(), $request->file('evidence'));

        return redirect()->route('consumables.index')->with('success', 'Consumable restocked successfully.');
    }

    public function checkout(Consumable $consumable)
    {
        if ($consumable->quantity <= 0) {
            return redirect()->route('consumables.index')->with('error', 'Consumable is out of stock.');
        }

        $users = User::orderBy('name')->get();
        $userOpts = $users->map(fn ($u) => ['id' => $u->id, 'text' => $u->name.' ('.$u->email.')'])->values()->all();

        return view('pages.consumables.checkout', compact('consumable', 'userOpts'));
    }

    public function processCheckout(Request $request, Consumable $consumable)
    {
        $request->validate([
            'checked_out_to_user_id' => 'required|exists:users,id',
            'quantity' => 'required|integer|min:1|max:'.$consumable->quantity,
            'notes' => 'nullable|string',
            'evidence' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
            'transaction_date' => 'required|date',
        ]);

        $toUser = User::findOrFail($request->checked_out_to_user_id);
        $this->consumableService->processCheckout($consumable, $toUser, (int) $request->quantity, $request->all(), $request->file('evidence'));

        return redirect()->route('consumables.index')->with('success', 'Consumable checked out successfully.');
    }

    public function bulkCheckoutForm(Request $request)
    {
        $ids = $request->input('ids');
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        if (empty($ids)) {
            return redirect()->route('consumables.index')->with('error', 'No consumables selected for checkout.');
        }

        $consumables = Consumable::with('product.brand')->whereIn('id', $ids)->get();
        if ($consumables->count() !== count($ids)) {
            return redirect()->route('consumables.index')->with('error', 'Some selected items are no longer available.');
        }

        // Check if any are out of stock
        foreach ($consumables as $consumable) {
            if ($consumable->quantity <= 0) {
                return redirect()->route('consumables.index')->with('error', 'Some selected consumables are out of stock.');
            }
        }

        $users = User::orderBy('name')->get();
        $userOpts = $users->map(fn ($u) => ['id' => $u->id, 'text' => $u->name.' ('.$u->email.')'])->values()->all();

        return view('pages.consumables.bulk-checkout', compact('consumables', 'userOpts'));
    }

    public function processBulkCheckout(Request $request)
    {
        $request->validate([
            'checked_out_to_user_id' => 'required|exists:users,id',
            'quantities' => 'required|array',
            'transaction_date' => 'sometimes|required|date',
            'quantities.*' => 'required|integer|min:1',
            'notes' => 'nullable|string',
            'evidence' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
        ]);

        $quantities = $request->input('quantities', []);
        $consumableIds = array_keys($quantities);
        $consumables = Consumable::whereIn('id', $consumableIds)->get();

        if ($consumables->count() !== count($consumableIds)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'One or more selected consumables do not exist.');
        }

        foreach ($consumables as $consumable) {
            $qty = (int) ($quantities[$consumable->id] ?? 0);
            if ($qty > $consumable->quantity) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Quantity for '.($consumable->product?->name ?? 'Consumable')." cannot exceed available stock ({$consumable->quantity}).");
            }
        }

        $toUser = User::findOrFail($request->checked_out_to_user_id);
        $this->consumableService->processBulkCheckout($quantities, $toUser, $request->all(), $request->file('evidence'));

        return redirect()->route('consumables.index')->with('success', 'Bulk checkout completed successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:consumables,id',
        ]);

        Consumable::whereIn('id', $request->ids)->delete();

        return redirect()->route('consumables.index')->with('success', 'Selected consumables deleted successfully.');
    }

    public function downloadOpnameTemplate(Request $request)
    {
        $format = strtolower((string) $request->input('format', 'excel'));
        $dateSlug = $request->filled('opname_date') ? $request->input('opname_date') : now()->format('Y-m-d');

        if ($format === 'csv') {
            $fileName = "consumable-stock-opname-{$dateSlug}.csv";

            return (new ConsumableStockOpnameCsvExport($request->all()))->download($fileName, Excel::CSV, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $fileName = "consumable-stock-opname-{$dateSlug}.xlsx";

        return (new ConsumableStockOpnameExport($request->all()))->download($fileName);
    }
}
