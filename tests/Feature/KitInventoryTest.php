<?php

use App\Models\Asset;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Kit;
use App\Models\License;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\User;
use App\Services\ConsumableService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Mail::fake();
    Notification::fake();
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($admin);

    $this->user = User::factory()->create();
    $this->host = Asset::create(['asset_tag' => 'KIT-NB-01', 'device_name' => 'Notebook']);
    $this->license = License::create(['name' => 'Design Tool', 'seats' => 3]);
    $master = MasterCategory::firstOrCreate(['name' => 'IT Component']);
    $category = Category::create(['master_category_id' => $master->id, 'name' => 'Memory']);
    $memory = Product::create(['master_category_id' => $master->id, 'name' => 'RAM', 'category_id' => $category->id]);
    $this->part = Component::create(['component_tag' => 'KIT-RAM-01', 'name' => 'RAM', 'product_id' => $memory->id, 'category_id' => $category->id, 'qty' => 1, 'status' => 'Ready']);
    $supply = Product::create(['master_category_id' => MasterCategory::firstOrCreate(['name' => 'IT Consumable'])->id, 'name' => 'Cable ties']);
    $this->supply = Consumable::create(['product_id' => $supply->id, 'quantity' => 8]);
    $this->payload = [
        'name' => 'Design team',
        'description' => 'Onboarding',
        'replace_items' => 1,
        'assets' => [['id' => $this->host->id, 'qty' => 1]],
        'licenses' => [['id' => $this->license->id, 'qty' => 2]],
        'components' => [['id' => $this->part->id, 'qty' => 1]],
        'consumables' => [['id' => $this->supply->id, 'qty' => 3]],
    ];
    $this->assignment = ['user_id' => $this->user->id, 'hosts' => [$this->part->id => $this->host->id]];
});

test('kit pages retain quantities and filter both the list and tab counts', function () {
    $this->get(route('kits.create'))->assertOk()->assertSee('Kit Contents');
    $this->post(route('kits.store'), $this->payload)->assertSessionHasNoErrors()->assertRedirect(route('kits.index'));
    $kit = Kit::sole();
    $old = Kit::create(['name' => 'Old onboarding kit']);
    $old->forceFill(['created_at' => today()->subDay()])->save();
    Kit::create(['name' => 'Sales']);
    $this->get(route('kits.index', ['search' => 'onboarding', 'tab' => 'today', 'per_page' => 10]))
        ->assertOk()->assertSee('Design team')->assertDontSee('Old onboarding kit')
        ->assertViewHas('summary', ['total' => 2, 'today' => 1])
        ->assertViewHas('kits', fn ($kits) => $kits->total() === 1 && (int) $kits->first()->licenses_qty === 2 && (int) $kits->first()->consumables_qty === 3);
    $this->get(route('kits.show', $kit))->assertOk()->assertSee('Cable ties')->assertSee('2 seats')->assertSee('Ready for checkout');
    $this->get(route('kits.edit', $kit))->assertOk()->assertViewHas('rows', fn ($rows) => $rows['licenses']->first()['qty'] == 2);
    $this->put(route('kits.update', $kit), ['name' => 'Updated'])->assertSessionHasNoErrors();
    expect($kit->assets()->count())->toBe(1);
    $this->put(route('kits.update', $kit), ['name' => 'Updated', 'replace_items' => 1, 'licenses' => [['id' => $this->license->id, 'qty' => 1]]])->assertSessionHasNoErrors();
    expect($kit->assets()->count())->toBe(0)->and($kit->licenses()->first()->pivot->qty)->toEqual(1);
});

test('kit checkout records all four item types and prevents duplicate assignment', function () {
    $this->post(route('kits.store'), $this->payload)->assertSessionHasNoErrors();
    $kit = Kit::sole();
    $this->get(route('kits.checkout-form', $kit))->assertOk()->assertSee('Host for KIT-RAM-01')->assertSee('Confirm Checkout');
    $this->post(route('kits.checkout', $kit), $this->assignment)->assertSessionHasNoErrors()->assertRedirect(route('kits.show', $kit));
    expect($this->host->fresh()->assigned_to_user_id)->toEqual($this->user->id)
        ->and($this->license->activeSeats()->where('assigned_to_id', $this->user->id)->count())->toBe(2)
        ->and($this->part->fresh()->assigned_asset_id)->toEqual($this->host->id)
        ->and($this->supply->fresh()->quantity)->toBe(5);
    $this->assertDatabaseHas('custody_events', ['component_id' => $this->part->id, 'custodian_user_id' => $this->user->id]);
    $this->assertDatabaseHas('consumable_transactions', ['consumable_id' => $this->supply->id, 'quantity' => 3]);
    $this->post(route('kits.checkout', $kit), $this->assignment)->assertSessionHasErrors('kit');
    expect($this->supply->fresh()->quantity)->toBe(5);
});

test('checkout rechecks the host and remaining inventory before assigning anything', function () {
    $this->post(route('kits.store'), $this->payload);
    $kit = Kit::sole();
    $other = Asset::create(['asset_tag' => 'OUTSIDE']);
    $this->post(route('kits.checkout', $kit), ['user_id' => $this->user->id, 'hosts' => [$this->part->id => $other->id]])
        ->assertSessionHasErrors('hosts.'.$this->part->id);
    $this->supply->update(['quantity' => 2]);
    $this->license->update(['expiration_date' => today()->subDay()]);
    $this->get(route('kits.checkout-form', $kit))->assertOk()->assertSee('Only 2 available')->assertSee('Expired')->assertDontSee('Confirm Checkout');
    $this->post(route('kits.checkout', $kit), $this->assignment)->assertSessionHasErrors('kit');
    expect($this->host->fresh()->current_checkout_id)->toBeNull()
        ->and($this->license->activeSeats()->count())->toBe(0)
        ->and($this->part->fresh()->assigned_asset_id)->toBeNull();
});

test('invalid selections cannot replace a saved kit or create duplicate tags', function () {
    $kit = Kit::create(['name' => 'Empty kit']);
    $this->post(route('kits.checkout', $kit), $this->assignment)->assertSessionHasErrors('kit');
    $this->put(route('kits.update', $kit), ['consumables' => [['id' => 999999]]] + $this->payload)->assertSessionHasErrors('consumables');
    expect($kit->fresh()->name)->toBe('Empty kit')->and($kit->assets()->count())->toBe(0);
    $this->post(route('kits.store'), [
        'assets' => [['id' => $this->host->id, 'qty' => 2]],
        'components' => [['id' => $this->part->id], ['id' => $this->part->id]],
    ] + $this->payload)->assertSessionHasErrors(['assets.0.qty', 'components.0.id']);
});

test('a changed kit must be reviewed before confirmation', function () {
    $this->post(route('kits.store'), $this->payload);
    $kit = Kit::sole();
    $revision = $this->get(route('kits.checkout-form', $kit))->assertOk()->viewData('revision');
    $kit->consumables()->updateExistingPivot($this->supply->id, ['qty' => 5]);
    $this->post(route('kits.checkout', $kit), $this->assignment + ['revision' => $revision])->assertSessionHasErrors('kit');
    expect($this->host->fresh()->current_checkout_id)->toBeNull()->and($this->supply->fresh()->quantity)->toBe(8);
});

test('a failed final checkout rolls back earlier kit assignments', function () {
    $this->post(route('kits.store'), $this->payload);
    $kit = Kit::sole();
    $this->mock(ConsumableService::class)
        ->shouldReceive('processCheckout')->once()
        ->andThrow(ValidationException::withMessages(['quantity' => 'Stock changed.']));
    $this->post(route('kits.checkout', $kit), $this->assignment)->assertSessionHasErrors('quantity');
    expect($this->host->fresh()->current_checkout_id)->toBeNull()
        ->and($this->license->activeSeats()->count())->toBe(0)
        ->and($this->part->fresh()->assigned_asset_id)->toBeNull();
    Mail::assertNothingSent();
});
