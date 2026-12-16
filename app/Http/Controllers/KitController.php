<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Kit;
use App\Models\License;
use App\Models\User;
use App\Services\KitService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class KitController extends Controller
{
    public function __construct(private KitService $kitService) {}

    public function index(Request $request)
    {
        $query = Kit::query();
        if ($request->filled('search')) {
            $like = '%'.$request->string('search')->trim().'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like));
        }

        $today = (clone $query)->whereDate('created_at', today());
        $summary = ['total' => $query->count(), 'today' => $today->count()];
        if ($request->input('tab') === 'today') {
            $query = $today;
        }

        foreach (Kit::GROUPS as $group => $label) {
            $query->withSum("$group as {$group}_qty", $query->getModel()->$group()->getTable().'.qty');
        }

        $perPage = $request->integer('per_page');
        $sort = in_array($request->sort_by, ['name', 'created_at'], true) ? $request->sort_by : 'created_at';
        $kits = $query->orderBy($sort, $request->sort_dir === 'asc' ? 'asc' : 'desc')->orderByDesc('id')
            ->paginate(in_array($perPage, [10, 25, 50, 100, 250, 500], true) ? $perPage : 50)->withQueryString();

        return view('pages.kits.index', compact('kits', 'summary'));
    }

    public function create()
    {
        return view('pages.kits.create', $this->formData(new Kit));
    }

    public function edit(Kit $kit)
    {
        return view('pages.kits.edit', $this->formData($kit));
    }

    private function formData(Kit $kit): array
    {
        $catalog = [
            'assets' => Asset::with('product:id,name')->get(['id', 'asset_tag', 'device_name', 'product_id']),
            'licenses' => License::orderBy('name')->get(['id', 'name', 'license_tag']),
            'components' => Component::orderBy('name')->get(['id', 'name', 'component_tag']),
            'consumables' => Consumable::with('product:id,name')->get(['id', 'product_id']),
        ];

        $options = $rows = [];
        foreach ($catalog as $group => $items) {
            $options[$group] = $items->mapWithKeys(fn ($item) => [$item->id => $this->kitService->itemLabel($item)]);
            $saved = $kit->exists ? $kit->$group->map(fn ($item) => ['id' => $item->id, 'qty' => $item->pivot->qty]) : [];
            $input = old('replace_items') ? old($group, []) : $saved;
            $rows[$group] = collect($input)->filter(fn ($row) => isset($row['id']) && $options[$group]->has((int) $row['id']))
                ->map(fn ($row) => ['id' => (int) $row['id'], 'qty' => (int) ($row['qty'] ?? 1)])->values();
        }

        return compact('kit', 'options', 'rows');
    }

    private function save(Request $request, Kit $kit): void
    {
        $rules = [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'replace_items' => 'sometimes|boolean',
        ];
        foreach (Kit::GROUPS as $group => $label) {
            $rules[$group] = 'sometimes|array';
            $rules["$group.*.id"] = 'required|integer|distinct';
            $rules["$group.*.qty"] = 'sometimes|integer|min:1|max:'.(in_array($group, ['assets', 'components']) ? 1 : 2147483647);
        }

        $data = $request->validate($rules);
        $this->kitService->saveKit($kit, Arr::only($data, ['name', 'description']), Arr::only($data, array_keys(Kit::GROUPS)), $request->boolean('replace_items'));
    }

    public function store(Request $request)
    {
        $this->save($request, new Kit);

        if ($request->has('create_another')) {
            return redirect()->route('kits.create')->with('success', 'Kit created successfully. Add another one.');
        }

        return redirect()->route('kits.index')->with('success', 'Kit created successfully.');
    }

    public function show(Kit $kit)
    {
        return view('pages.kits.show', $this->kitService->review($kit));
    }

    public function update(Request $request, Kit $kit)
    {
        $this->save($request, $kit);

        return redirect()->route('kits.index')->with('success', 'Kit updated successfully.');
    }

    public function destroy(Kit $kit)
    {
        $kit->delete();

        return redirect()->route('kits.index')->with('success', 'Kit deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:kits,id',
        ]);

        Kit::whereIn('id', $request->ids)->delete();

        return redirect()->route('kits.index')->with('success', 'Selected kits deleted successfully.');
    }

    public function checkoutForm(Kit $kit)
    {
        $users = User::where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);

        return view('pages.kits.checkout', $this->kitService->review($kit) + compact('users'));
    }

    public function checkout(Request $request, Kit $kit)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'revision' => 'sometimes|required|string|size:64',
            'hosts' => 'sometimes|array',
            'hosts.*' => 'required|integer',
        ]);

        $user = User::findOrFail($data['user_id']);
        $this->kitService->checkout($kit, $user, $data['hosts'] ?? [], $data['revision'] ?? null);

        return redirect()->route('kits.show', $kit)->with('success', "Kit checked out to {$user->name}.");
    }
}
