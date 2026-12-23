<?php

namespace App\Http\Controllers;

use App\Exports\AssetTransactionsExport;
use App\Models\Department;
use App\Services\AssetTransactionHistory;
use Illuminate\Http\Request;

class AssetTransactionController extends Controller
{
    public function export(Request $request)
    {
        return (new AssetTransactionsExport($request->all()))->download('asset-transactions-'.now()->format('Y-m-d').'.xlsx');
    }

    public function index(Request $request)
    {
        $history = new AssetTransactionHistory($request->all());
        $summary = $history->summary();
        $size = $request->integer('per_page');
        $perPage = in_array($size, [10, 25, 50, 100, 250, 500], true) ? $size : 50;
        $transactions = $history->query()->paginate($perPage)->withQueryString();
        $transactions->setCollection($history->rows($transactions->getCollection(), $request->user()));
        $departments = Department::orderBy('name')->get();

        return view('pages.assets.transactions', compact('transactions', 'summary', 'departments'));
    }
}
