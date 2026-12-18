<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Brand;
use App\Models\Company;
use App\Models\License;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LicenseController extends Controller
{
    public function index(Request $request)
    {
        $query = License::query();

        if ($request->filled('company_id')) {
            $query->whereIn('company_id', $request->array('company_id'));
        }
        if ($request->filled('created_from')) {
            $query->whereDate('created_at', '>=', $request->created_from);
        }
        if ($request->filled('created_to')) {
            $query->whereDate('created_at', '<=', $request->created_to);
        }
        if ($request->filled('manufacturer')) {
            $mfs = is_array($request->manufacturer) ? $request->manufacturer : explode(',', $request->manufacturer);
            $query->whereIn('manufacturer', array_filter($mfs));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('license_tag', 'like', "%$search%")
                    ->orWhere('license_email', 'like', "%$search%")
                    ->orWhere('product_key', 'like', "%$search%")
                    ->orWhere('manufacturer', 'like', "%$search%");
            });
        }

        $today = today();
        $renewalDeadline = $today->copy()->addDays(30);
        $tabs = [
            'today' => (clone $query)->whereDate('created_at', $today),
            'expiring' => (clone $query)->where('expiration_date', '>=', $today->toDateString())
                ->where('expiration_date', '<', $renewalDeadline->copy()->addDay()->toDateString()),
            'expired' => (clone $query)->where('expiration_date', '<', $today->toDateString()),
        ];
        $summary = ['total' => $query->count()];
        foreach ($tabs as $key => $tabQuery) {
            $summary[$key] = $tabQuery->count();
        }
        $tab = $request->string('tab')->toString();
        $query = $tabs[$tab] ?? $query;

        $perPage = in_array((int) $request->input('per_page'), [10, 25, 50, 100, 250, 500]) ? (int) $request->input('per_page') : 50;
        $sortBy = $request->input('sort_by');
        $sortBy = $sortBy === 'expiration' ? 'expiration_date' : $sortBy;
        $sortable = ['name', 'license_tag', 'seats', 'manufacturer', 'expiration_date', 'created_at'];
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';
        if (! in_array($sortBy, $sortable, true)) {
            $sortBy = 'created_at';
            $sortDir = 'desc';
        }

        // Only the dedicated reveal endpoint needs to return the key.
        $licenses = $query->select(['id', 'license_tag', 'company_id', 'name', 'license_email', 'seats', 'manufacturer', 'expiration_date'])
            ->selectRaw("CASE WHEN NULLIF(TRIM(product_key), '') IS NULL THEN 0 ELSE 1 END AS has_product_key")
            ->with('company:id,name')->withCount('activeSeats')
            ->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)
            ->paginate($perPage)->withQueryString();
        $manufacturers = License::whereNotNull('manufacturer')->where('manufacturer', '!=', '')
            ->distinct()->orderBy('manufacturer')->pluck('manufacturer');
        $companies = Company::whereIn('id', License::select('company_id'))->orderBy('name')->get(['id', 'name']);

        return view('pages.licenses.index', compact('licenses', 'summary', 'manufacturers', 'companies', 'today', 'renewalDeadline'));
    }

    public function create()
    {
        $brands = Brand::orderBy('name')->get();
        $companyOpts = Company::whereNotNull('code')->where('code', '!=', '')->orderBy('name')->get()
            ->map(fn ($company) => ['id' => $company->id, 'text' => $company->code.' — '.$company->name])->all();
        $assets = Asset::with('product.brand')->orderBy('asset_tag')->get();

        $brandOpts = $brands->map(fn ($b) => ['id' => $b->name, 'text' => $b->name])->values()->all();
        $assetOpts = $assets->map(fn ($a) => ['id' => $a->id, 'text' => $a->asset_tag.' - '.($a->product?->name ?? $a->device_name)])->values()->all();

        return view('pages.licenses.create', compact('brandOpts', 'companyOpts', 'assetOpts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'license_tag' => ['nullable', 'string', 'max:255', Rule::unique('licenses', 'license_tag')],
            'company_id' => ['required', Rule::exists('companies', 'id')->whereNotNull('code')],
            'name' => 'required|string|max:255',
            'product_key' => 'nullable|string|max:255',
            'seats' => 'required|integer|min:1',
            'license_email' => 'nullable|email|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'purchase_date' => 'nullable|date',
            'expiration_date' => 'nullable|date|after_or_equal:purchase_date',
            'purchase_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'asset_id' => 'nullable|exists:assets,id',
        ]);

        $assetId = $validated['asset_id'] ?? null;
        unset($validated['asset_id']);

        $license = License::create($validated);

        if ($assetId) {
            $license->seats()->create([
                'assigned_to_type' => Asset::class,
                'assigned_to_id' => $assetId,
                'checked_out_at' => now(),
                'notes' => 'Assigned during license creation',
            ]);
        }

        if ($request->has('create_another')) {
            return redirect()->route('licenses.create')->with('success', 'License created successfully. Add another one.');
        }

        return redirect()->route('licenses.show', $license)->with('success', 'License created successfully.');
    }

    public function productKey(License $license): JsonResponse
    {
        abort_if(blank($license->product_key), 404);

        return response()->json(['product_key' => $license->product_key])->header('Cache-Control', 'private, no-store');
    }

    public function show(License $license)
    {
        $license->load(['company', 'seats.assignedTo']);
        $users = User::orderBy('name')->get();
        $assets = Asset::with('product.brand')->orderBy('asset_tag')->get();

        $userOpts = $users->map(fn ($u) => ['id' => $u->id, 'text' => $u->name.' ('.$u->email.')'])->values()->all();
        $assetOpts = $assets->map(fn ($a) => ['id' => $a->id, 'text' => $a->asset_tag.' - '.($a->product?->name ?? $a->device_name)])->values()->all();

        return view('pages.licenses.show', compact('license', 'userOpts', 'assetOpts'));
    }

    public function edit(License $license)
    {
        $brands = Brand::orderBy('name')->get();
        $brandOpts = $brands->map(fn ($b) => ['id' => $b->name, 'text' => $b->name])->values()->all();
        $companyOpts = Company::whereNotNull('code')->where('code', '!=', '')->orderBy('name')->get()
            ->map(fn ($company) => ['id' => $company->id, 'text' => $company->code.' — '.$company->name])->all();

        return view('pages.licenses.edit', compact('license', 'brandOpts', 'companyOpts'));
    }

    public function update(Request $request, License $license)
    {
        $validated = $request->validate([
            'license_tag' => ['required', 'string', 'max:255', Rule::unique('licenses', 'license_tag')->ignore($license->id)],
            'company_id' => ['required', Rule::exists('companies', 'id')->whereNotNull('code')],
            'name' => 'required|string|max:255',
            'product_key' => 'nullable|string|max:255',
            'seats' => 'required|integer|min:1',
            'license_email' => 'nullable|email|max:255',
            'manufacturer' => 'nullable|string|max:255',
            'purchase_date' => 'nullable|date',
            'expiration_date' => 'nullable|date|after_or_equal:purchase_date',
            'purchase_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if ($validated['seats'] < $license->activeSeats()->count()) {
            return back()->withErrors(['seats' => 'Total seats cannot be less than the number of assigned seats.'])->withInput();
        }

        $license->update($validated);

        return redirect()->route('licenses.show', $license)->with('success', 'License updated successfully.');
    }

    public function destroy(License $license)
    {
        $license->delete();

        return redirect()->route('licenses.index')->with('success', 'License deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:licenses,id',
        ]);

        License::whereIn('id', $request->ids)->delete();

        return redirect()->route('licenses.index')->with('success', 'Selected licenses deleted successfully.');
    }

    public function checkout(Request $request, License $license)
    {
        $request->validate([
            'assigned_to_type' => 'required|in:user,asset',
            'assigned_to_id' => 'required|integer',
            'notes' => 'nullable|string',
        ]);

        if ($license->expiration_date?->lt(today())) {
            return back()->with('error', 'Expired licenses cannot be assigned.');
        }

        $available = $license->availableSeats();
        if ($available <= 0) {
            return back()->with('error', 'No available seats for this license.');
        }

        $type = $request->assigned_to_type === 'user' ? User::class : Asset::class;
        $entity = $type::findOrFail($request->assigned_to_id);

        $license->seats()->create([
            'assigned_to_type' => $type,
            'assigned_to_id' => $entity->id,
            'checked_out_at' => now(),
            'notes' => $request->notes,
        ]);

        $label = $request->assigned_to_type === 'user' ? $entity->name : $entity->asset_tag;

        return back()->with('success', "License seat assigned to {$label}.");
    }

    public function checkin(License $license, $seatId)
    {
        $seat = $license->activeSeats()->findOrFail($seatId);
        $seat->update(['checked_in_at' => now()]);

        return back()->with('success', 'License seat checked in successfully.');
    }
}
