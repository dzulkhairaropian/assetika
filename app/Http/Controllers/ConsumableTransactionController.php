<?php

namespace App\Http\Controllers;

use App\Exports\ConsumableTransactionsExport;
use App\Models\Consumable;
use App\Models\ConsumableTransaction;
use Illuminate\Http\Request;

class ConsumableTransactionController extends Controller
{
    public function export(Request $request)
    {
        return (new ConsumableTransactionsExport($request->all()))->download('consumable-transactions-'.now()->format('Y-m-d').'.xlsx');
    }

    public function index(Request $request)
    {
        $query = ConsumableTransaction::with(['consumable.product.brand', 'user', 'checkedOutToUser'])
            ->historyFilters($request->query());
        $summary = ['total' => (clone $query)->count()];
        foreach (['restock', 'checkout', 'today'] as $tab) {
            $summary[$tab] = (clone $query)->historyTab($tab)->count();
        }
        $query->historyTab($request->input('tab') ?: $request->input('type'));
        $item = $request->filled('consumable_id')
            ? Consumable::with('product')->findOrFail($request->integer('consumable_id'))
            : null;

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $transactions = $query->historyOrder($request->query())->paginate($perPage)->withQueryString();
        $itemOptions = Consumable::join('products', 'products.id', '=', 'consumables.product_id')
            ->whereNull('products.deleted_at')
            ->orderBy('products.name')
            ->get(['consumables.id', 'products.name as text'])
            ->toArray();

        return view('pages.consumables.transactions', compact('transactions', 'summary', 'item', 'itemOptions'));
    }
}
