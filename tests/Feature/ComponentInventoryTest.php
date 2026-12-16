<?php

use App\Models\Asset;
use App\Models\Category;
use App\Models\Component;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($admin);

    $master = MasterCategory::firstOrCreate(['name' => 'IT Component']);
    $category = Category::create(['master_category_id' => $master->id, 'name' => 'Memory', 'code' => 'RAM']);
    $this->product = Product::create([
        'master_category_id' => $master->id,
        'category_id' => $category->id,
        'name' => 'DDR4 16 GB',
    ]);
    $this->statuses = collect(['Ready', 'In Repair', 'Installed', 'Scrapped'])->mapWithKeys(fn ($name) => [
        $name => Status::firstOrCreate(['master_category_id' => $master->id, 'name' => $name])->id,
    ]);
    $this->unit = fn ($tag, $attributes = []) => Component::create($attributes + [
        'component_tag' => $tag,
        'name' => $this->product->name,
        'product_id' => $this->product->id,
        'category_id' => $category->id,
        'qty' => 1,
    ]);
});

test('component forms distinguish batch totals from unit cost and generate individual tags', function () {
    $this->get(route('components.create'))->assertOk()->assertSee('Total Purchase Cost');
    $params = ['product_id' => $this->product->id, 'qty' => 2, 'serial' => 'RAM-A', 'purchase_cost' => 800000];
    $this->post(route('components.store'), $params + ['status_id' => $this->statuses['Installed']])
        ->assertSessionHasErrors('status_id');
    $this->post(route('components.store'), $params + ['status_id' => $this->statuses['Ready']])
        ->assertSessionHasNoErrors()->assertRedirect(route('components.index'));
    $units = Component::orderBy('id')->get();
    expect($units->pluck('serial')->all())->toBe(['RAM-A', 'RAM-A-2'])
        ->and($units->pluck('component_tag')->unique())->toHaveCount(2)
        ->and($units->first()->purchase_cost)->toBe('400000.00');
    $this->get(route('components.edit', $units->first()))->assertOk()->assertSee('Unit Cost')->assertSee('RAM-A');
    $this->put(route('components.update', $units->first()), ['qty' => 1, 'status_id' => $this->statuses['In Repair']] + $params)
        ->assertSessionHasNoErrors();
    expect($units->first()->refresh()->inventoryStatus())->toBe('In Repair');
    $this->post(route('components.store'), ['product_id' => $this->product->id, 'qty' => 1])
        ->assertSessionHasNoErrors()->assertRedirect(route('components.index'));
});

test('filtered tabs and actions agree for legacy and catalog statuses', function () {
    $ready = ($this->unit)('FILTER-READY');
    $repair = ($this->unit)('FILTER-REPAIR', ['status_id' => $this->statuses['In Repair']]);
    $scrap = ($this->unit)('FILTER-SCRAP', ['status' => 'Retired']);
    $empty = ($this->unit)('FILTER-EMPTY', ['qty' => 0]);
    ($this->unit)('OTHER');
    $this->get(route('components.index', ['tab' => 'ready', 'search' => 'FILTER-', 'sort_by' => 'qty', 'per_page' => 10]))
        ->assertOk()->assertSee($ready->component_tag)->assertDontSee($repair->component_tag)
        ->assertViewHas('summary', fn ($s) => $s['total'] === 4 && $s['ready'] === 1 && $s['service'] === 1 && $s['scrapped'] === 1)
        ->assertSee(route('components.show', $ready).'#assignment');
    $host = Asset::create(['asset_tag' => 'HOST-1']);
    foreach ([$repair, $scrap, $empty] as $item) {
        $this->get(route('components.show', $item))->assertOk()->assertDontSee(route('components.checkout', $item));
        $this->post(route('components.checkout', $item), ['asset_id' => $host->id])->assertSessionHasErrors('asset_id');
        expect($item->refresh()->assigned_asset_id)->toBeNull();
    }
});

test('install, review and detach a tagged component while protecting installed units', function () {
    $host = Asset::create(['asset_tag' => 'HOST-2']);
    $part = ($this->unit)('RAM-001');
    $other = ($this->unit)('RAM-002');
    $detail = route('components.show', $part);
    $this->get($detail)->assertOk()->assertSee('Install on Asset')->assertSee('HOST-2');
    $this->post(route('components.checkout', $part), ['asset_id' => $host->id, 'notes' => 'Upgrade'])->assertSessionHasNoErrors();
    $this->get($detail)->assertOk()->assertSee('Detach from Asset')->assertSee('Upgrade')->assertSee('Component installed');
    $this->get(route('components.index', ['tab' => 'installed']))->assertOk()->assertSee('RAM-001')->assertDontSee('RAM-002');
    $this->post(route('components.bulk-delete'), ['ids' => [$part->id, $other->id]])->assertSessionHas('error');
    $this->delete(route('components.destroy', $part))->assertSessionHas('error');
    expect(Component::count())->toBe(2);
    $this->post(route('components.checkin', $part), ['host_id' => $host->id + 1])->assertSessionHasErrors('host_id');
    $this->post(route('components.checkin', $part), ['host_id' => $host->id, 'notes' => 'Returned to shelf'])->assertSessionHasNoErrors();
    $this->get($detail)->assertOk()->assertSee('Component removed')->assertSee('Returned to shelf');
    expect($part->refresh()->canInstall())->toBeTrue();
    $host->delete();
    $this->get($detail)->assertOk()->assertSee('Unavailable asset');
});
