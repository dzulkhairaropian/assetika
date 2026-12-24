<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetPlacement;
use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Department;
use App\Models\PlacementDocument;
use App\Models\User;
use App\Services\PlacementService;
use App\Support\HandoverLanguage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlacementController extends Controller
{
    public function index(Request $request)
    {
        $tabs = ['all' => 'All', 'active' => 'Active', 'due' => 'Due Soon', 'overdue' => 'Overdue', 'returned' => 'Returned'];
        $tab = $request->string('tab', 'all')->toString();
        $query = AssetPlacement::query()
            ->when($request->filled('purpose'), fn ($q) => $q->where('purpose', $request->string('purpose')->toString()))
            ->when($request->boolean('unsigned'), fn ($q) => $q->where(function ($q) {
                $q->whereHas('handovers', fn ($doc) => $doc->whereNull('signed_path'))
                    ->orWhere(fn ($legacy) => $legacy->whereDoesntHave('handovers')->whereNull('signed_path'));
            }))
            ->when($request->filled('asset_id'), fn ($q) => $q->where('asset_id', $request->integer('asset_id')))
            ->when($request->filled('site_id'), fn ($q) => $q->where('customer_site_id', $request->integer('site_id')));
        if ($request->filled('search')) {
            $like = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->where('handover_number', 'like', $like)
                ->orWhereHas('documents', fn ($doc) => $doc->where('number', 'like', $like)
                    ->orWhere('parties->receiver->name', 'like', $like)->orWhere('parties->sender->name', 'like', $like))
                ->orWhere('customer_pic', 'like', $like)
                ->orWhere('return_number', 'like', $like)
                ->orWhereHas('asset', fn ($a) => $a->where('asset_tag', 'like', $like)
                    ->orWhere('device_name', 'like', $like)->orWhere('serial_number', 'like', $like))
                ->orWhereHas('site', fn ($s) => $s->where('name', 'like', $like))
                ->orWhereHas('site.customer', fn ($c) => $c->where('name', 'like', $like))
                ->orWhereHas('internalPic', fn ($p) => $p->where('name', 'like', $like)));
        }
        $counts = [];
        foreach ($tabs as $key => $label) {
            $counts[$key] = (clone $query)->forTab($key)->count();
        }
        $size = $request->integer('per_page', 25);
        $placements = $query->forTab($tab)->with(['asset', 'site.customer', 'internalPic', 'handovers'])
            ->latest('placed_at')->latest('id')->paginate(in_array($size, [10, 25, 50, 100]) ? $size : 25)->withQueryString();

        return view('pages.placements.index', compact('placements', 'tab', 'tabs', 'counts'));
    }

    private function participantRules(array $kinds, string $prefix = ''): array
    {
        $rules = [];
        foreach ($kinds as $kind) {
            foreach (PlacementDocument::FIELDS[$kind] as $role => $field) {
                $rules[$prefix.$field] = match (true) {
                    $field === 'sales_customer_pic' => 'required|string|max:100',
                    isset(PlacementDocument::WITNESS_SIDES[$role]) => 'nullable|integer|min:1',
                    default => 'required|integer|min:1',
                };
            }
        }

        return $rules;
    }

    private function handoverData(Request $request, array $rules = [], ?AssetPlacement $editing = null, string $prefix = ''): array
    {
        $key = $prefix.'handovers';
        $existing = $editing?->handovers->keyBy('kind');
        if ($existing?->isEmpty()) {
            // Original single-document placements have a separate issuance form.
            return $request->validate($rules + ['handovers' => 'prohibited', 'internal_pic_id' => 'required|integer|min:1']);
        }

        $request->validate([
            $key => 'sometimes|required|array|list|min:1|max:'.count(PlacementDocument::HANDOVERS),
            $key.'.*' => ['string', 'distinct', Rule::in(array_keys(PlacementDocument::HANDOVERS))],
        ]);
        $kinds = $request->input($key, $existing?->keys()->all() ?? PlacementDocument::LEGACY_PAIR);
        foreach ($kinds as $kind) {
            $fields = $this->participantRules([$kind], $prefix);
            $rules += $existing?->get($kind)?->signed_path ? array_fill_keys(array_keys($fields), 'prohibited') : $fields;
        }
        if (! in_array('requester', $kinds, true)) {
            $rules[$prefix.'internal_pic_id'] = 'required|integer|min:1';
        }
        $data = $request->validate($rules);
        data_set($data, $key, $kinds);

        return $data;
    }

    private function people(int $company)
    {
        return User::where('company_id', $company)->orderByDesc('is_active')->orderBy('name')
            ->with(['position:id,name', 'department:id,name'])
            ->get(['id', 'name', 'email', 'position_id', 'department_id', 'is_active'])
            ->map(fn (User $person) => [
                'id' => $person->id,
                'active' => (bool) $person->is_active,
                'text' => implode(' · ', array_filter([
                    $person->is_active ? null : 'Inactive', $person->name, $person->position?->name,
                ], 'filled')),
                'description' => implode(' · ', array_filter([$person->department?->name, $person->email], 'filled')),
            ]);
    }

    private function options(int $company)
    {
        return Asset::placeable()->with('department.company')
            ->whereHas('department', fn ($d) => $d->where('company_id', $company))
            ->orderBy('asset_tag')->get()->map(fn ($a) => ['id' => $a->id, 'text' => trim($a->asset_tag.' '.$a->device_name.' ('.$a->department->company->code.')')]);
    }

    public function create(Request $request)
    {
        $query = Asset::placeable()->with(['product.brand', 'product.category', 'department.company', 'location']);
        if (! $request->filled('asset_id')) {
            $companies = Company::whereIn('id', Department::select('company_id')
                ->whereIn('id', Asset::placeable()->select('department_id')))->orderBy('name')->get(['id', 'name']);
            $categories = Category::whereHas('products', fn ($q) => $q->whereIn('id', Asset::placeable()->select('product_id')))
                ->orderBy('name')->get(['id', 'name']);
            $size = $request->integer('per_page', 10);
            $assets = $query->filter($request->only(['search', 'category_id', 'company_id']))
                ->orderBy('asset_tag')->orderBy('id')
                ->paginate(in_array($size, [10, 25, 50, 100]) ? $size : 10)->withQueryString();

            return view('pages.placements.select', compact('assets', 'companies', 'categories'));
        }

        $asset = $query->find($request->integer('asset_id'));
        if (! $asset) {
            return to_route('placements.create')->with('error', 'This unit is no longer available. Select another asset.');
        }

        return $this->form($asset, $asset->department->company);
    }

    public function edit(AssetPlacement $placement)
    {
        abort_unless($placement->active, 404);
        $placement->load('handovers', 'asset.product.brand', 'asset.department', 'asset.location');

        return $this->form($placement->asset, Company::findOrFail($placement->company_id), $placement);
    }

    private function form(Asset $asset, Company $company, ?AssetPlacement $placement = null)
    {
        $customers = Customer::where('company_id', $company->id)->orderBy('name')
            ->with(['sites' => fn ($q) => $q->orderBy('name')])->get();
        $people = $this->people($company->id);

        $view = $placement ? 'pages.placements.edit' : 'pages.placements.create';

        return view($view, compact('asset', 'customers', 'people', 'company', 'placement'));
    }

    private function placementRules(): array
    {
        return [
            'destination' => 'sometimes|in:existing,site,customer',
            'customer_site_id' => 'exclude_if:destination,site,customer|required|integer',
            'customer_id' => 'exclude_unless:destination,site|required|integer',
            'customer_name' => 'exclude_unless:destination,customer|required|string|max:150',
            'site_name' => 'exclude_unless:destination,site,customer|required|string|max:150',
            'site_address' => 'exclude_unless:destination,site,customer|required|string|max:300',
            'customer_pic' => 'nullable|string|max:100',
            'contact' => 'nullable|string|max:100',
            'purpose' => ['required', Rule::in(array_keys(AssetPlacement::PURPOSES))],
            'instrument' => 'nullable|required_if:purpose,instrument|string|max:255',
            'placed_at' => 'required|date_format:Y-m-d|before_or_equal:today',
            'expected_return_date' => 'nullable|required_if:purpose,temporary|date_format:Y-m-d|after_or_equal:placed_at',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public function store(Request $request, PlacementService $service)
    {
        $data = $this->handoverData($request, ['asset_id' => 'required|integer'] + $this->placementRules());

        return to_route('placements.show', $service->place($data))->with('success', 'Placement recorded. The selected handovers are ready.');
    }

    public function update(Request $request, AssetPlacement $placement, PlacementService $service)
    {
        abort_unless($placement->active, 404);
        $placement->load('handovers');
        $data = $this->handoverData($request, $this->placementRules() + [
            'asset_id' => 'prohibited', 'company_id' => 'prohibited', 'issued_handovers' => 'sometimes|required|string|max:100',
        ], $placement);
        $service->update($placement, $data);

        return to_route('placements.show', $placement)->with('success', 'Placement updated.');
    }

    public function show(AssetPlacement $placement)
    {
        $assets = $placement->active ? $this->options($placement->company_id) : collect();

        $people = $placement->active ? $this->people($placement->company_id) : collect();
        $placement->load('handovers');

        return view('pages.placements.show', compact('placement', 'assets', 'people'));
    }

    public function addHandovers(Request $request, AssetPlacement $placement, PlacementService $service)
    {
        $data = $this->handoverData($request);
        $service->addHandovers($placement, $data);

        return back()->with('success', 'The selected handovers are ready. The original document is still available.');
    }

    public function extend(Request $request, AssetPlacement $placement, PlacementService $service)
    {
        $data = $request->validate(['expected_return_date' => 'required|date_format:Y-m-d|after:today']);
        $service->extend($placement, $data['expected_return_date']);

        return back()->with('success', 'Return date updated. The original handover is unchanged.');
    }

    public function close(Request $request, AssetPlacement $placement, PlacementService $service)
    {
        $rules = [
            'returned_at' => 'required|date_format:Y-m-d|before_or_equal:today|after_or_equal:'.$placement->placed_at->toDateString(),
            'return_condition' => 'required|string|max:300',
            'replacement_asset_id' => 'nullable|integer|min:1',
            ...$this->participantRules(['return']),
        ];
        $data = $request->filled('replacement_asset_id')
            ? $this->handoverData($request, $rules, prefix: 'replacement.')
            : $request->validate($rules);
        $result = $service->close($placement, $data);

        return to_route('placements.show', $result)->with('success', $result->active
            ? 'Original unit returned. The selected replacement documents are ready.'
            : 'Return recorded. The return document is ready.');
    }

    public function document(Request $request, AssetPlacement $placement, string $kind)
    {
        $return = $kind === 'return';
        if ($kind === 'handover') {
            abort_unless($placement->hasOriginalHandover(), 404);
            $document = null;
            $number = $placement->handover_number;
        } else {
            $document = $placement->documents()->where('kind', $kind)->first();
            $number = $return ? $placement->return_number : $document?->number;
        }
        abort_unless($number, 404);
        $placement = $placement->forDocument($kind);
        $language = HandoverLanguage::fromRequest($request);

        return Pdf::loadView('pdf.customer-handover', compact('placement', 'document', 'return', 'number', 'language'))
            ->setPaper('a4')->download($language->filename(str_replace('/', '-', $number).'.pdf'));
    }

    private function signingTarget(AssetPlacement $placement, string $kind): AssetPlacement|PlacementDocument
    {
        if ($kind === 'handover') {
            abort_unless($placement->hasOriginalHandover(), 404);

            return $placement;
        }

        return $placement->handovers()->where('kind', $kind)->firstOrFail();
    }

    public function upload(Request $request, AssetPlacement $placement, string $kind = 'handover')
    {
        $request->validate(['signed' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120']);
        DB::transaction(function () use ($request, $placement, $kind) {
            $locked = AssetPlacement::lockForUpdate()->findOrFail($placement->id);
            $current = $this->signingTarget($locked, $kind);
            if ($current->signed_path) {
                throw ValidationException::withMessages(['signed' => 'A signed handover is already on file.']);
            }
            $path = $request->file('signed')->store('customer-handovers', 'local');
            if (! $path) {
                throw ValidationException::withMessages(['signed' => 'The file could not be saved. Please retry.']);
            }
            $current->update(['signed_path' => $path]);
        });

        return back()->with('success', 'Signed handover saved.');
    }

    public function signed(AssetPlacement $placement, string $kind = 'handover')
    {
        $target = $this->signingTarget($placement, $kind);
        $path = $target->signed_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $number = $target instanceof PlacementDocument ? $target->number : $target->handover_number;

        return Storage::disk('local')->download($path,
            'Signed-'.str_replace('/', '-', $number).'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}
