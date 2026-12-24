<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Scopes\DataScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    private function companies()
    {
        return Company::withGlobalScope('accessible', new DataScope)->orderBy('name');
    }

    public function index(Request $request)
    {
        $asset = $request->filled('asset_id') ? Asset::placeable()->findOrFail($request->integer('asset_id')) : null;
        $companyId = $asset?->department->company_id;
        $companies = $this->companies()->when($companyId, fn ($q) => $q->whereKey($companyId))->get();
        $size = $request->integer('per_page', 25);
        $customers = Customer::with(['company', 'sites' => fn ($q) => $q->withCount(['placements as active_count' => fn ($p) => $p->active()])->orderBy('name')])
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when(! $companyId && $request->filled('company_id'), fn ($q) => $q->where('company_id', $request->integer('company_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhereHas('sites', fn ($s) => $s->where('name', 'like', $term)->orWhere('address', 'like', $term)));
            })
            ->orderBy('name')->paginate(in_array($size, [10, 25, 50, 100]) ? $size : 25)->withQueryString();

        return view('pages.master.customers.index', compact('companies', 'customers', 'asset'));
    }

    private function siteData(Request $request, ?Customer $customer = null, ?CustomerSite $site = null): array
    {
        $rules = ['required', 'string', 'max:150'];
        if ($customer) {
            $rules[] = Rule::unique('customer_sites', 'name')->where('customer_id', $customer->id)->ignore($site?->id);
        }
        $data = $request->validate(['site' => $rules, 'address' => 'required|string|max:300', 'asset_id' => 'nullable|integer']);

        return ['name' => $data['site'], 'address' => $data['address']];
    }

    public function store(Request $request)
    {
        $company = $this->companies()->findOrFail($request->integer('company_id'));
        $data = $request->validate(['name' => ['required', 'string', 'max:150', Rule::unique('customers')->where('company_id', $company->id)]]);
        $siteData = $this->siteData($request);
        $site = DB::transaction(function () use ($data, $company, $siteData) {
            $customer = Customer::create($data + ['company_id' => $company->id]);

            return $customer->sites()->create($siteData);
        });

        return $this->saved($request, $site);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($request->validate(['name' => ['required', 'string', 'max:150',
            Rule::unique('customers')->where('company_id', $customer->company_id)->ignore($customer)]]));

        return back()->with('success', 'Customer updated.');
    }

    public function storeSite(Request $request, Customer $customer)
    {
        $site = $customer->sites()->create($this->siteData($request, $customer));

        return $this->saved($request, $site);
    }

    public function updateSite(Request $request, Customer $customer, int $site)
    {
        $record = $customer->sites()->findOrFail($site);
        $record->update($this->siteData($request, $customer, $record));

        return back()->with('success', 'Site updated.');
    }

    private function saved(Request $request, CustomerSite $site)
    {
        if ($request->filled('asset_id')) {
            return to_route('placements.create', ['asset_id' => $request->integer('asset_id'), 'site_id' => $site->id]);
        }

        return to_route('customers.index', ['search' => $site->customer->name])->with('success', 'Customer site saved.');
    }
}
