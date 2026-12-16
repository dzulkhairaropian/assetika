<?php

use App\Exports\ConsumableStockOpnameCsvExport;
use App\Exports\ConsumableStockOpnameExport;
use App\Exports\ConsumableTransactionsExport;
use App\Models\Consumable;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'it_admin']));
    $this->actingAs($this->admin);
    $master = MasterCategory::firstOrCreate(['name' => 'IT Consumable']);
    $this->items = collect(['Toner', 'Ink'])->map(function ($name) use ($master) {
        $product = Product::create(['name' => $name, 'master_category_id' => $master->id, 'product_type' => 'ACM-'.$name]);

        return Consumable::create(['product_id' => $product->id, 'quantity' => 6, 'low_threshold' => 5, 'purchase_cost' => 15000]);
    });
});

test('inventory and count sheets use the same search, selection and stock level', function () {
    $item = $this->items->first();
    $item->update(['quantity' => 0]);
    $params = ['tab' => 'out_of_stock', 'product_id' => [$item->product_id], 'search' => 'ACM'];
    $this->get(route('consumables.index', $params))->assertOk()->assertSee('name="product_id[0]"', false)
        ->assertViewHas('consumables', fn ($rows) => $rows->pluck('id')->all() === [$item->id]);
    $this->get(route('consumables.show', $item))->assertOk()->assertDontSee(route('consumables.checkout', $item));
    $this->get(route('consumables.bulk-checkout', ['ids' => $this->items->pluck('id')->all()]))->assertSessionHas('error');
    foreach ([new ConsumableStockOpnameExport($params), new ConsumableStockOpnameCsvExport($params)] as $sheet) {
        expect($sheet->collection()->pluck('id')->all())->toBe([$item->id]);
    }
});

test('all supply forms render and validate quantities', function () {
    $item = $this->items->first();
    $this->get(route('consumables.create'))->assertOk()->assertSeeText('Save & Add Another', false);
    foreach (['edit', 'checkout', 'restock'] as $action) {
        $this->get(route('consumables.'.$action, $item))->assertOk()->assertSee('Toner');
    }
    $this->get(route('consumables.bulk-checkout', ['ids' => $this->items->pluck('id')->implode(',')]))
        ->assertOk()->assertSee('Toner')->assertSee('Ink')->assertSee('Transaction Date');
    $this->post(route('consumables.checkout', $item), ['quantity' => 10])->assertSessionHasErrors(['quantity', 'transaction_date']);
});

test('bulk checkout alerts on low stock and history matches the filtered export', function () {
    Notification::fake();
    $user = User::factory()->create();
    [$first, $second] = $this->items;
    $this->post(route('consumables.process-bulk-checkout'), [
        'quantities' => [$first->id => 1, $second->id => 2],
        'checked_out_to_user_id' => $user->id,
        'transaction_date' => '2026-01-20',
    ])->assertSessionHasNoErrors()->assertRedirect(route('consumables.index'));
    Notification::assertSentToTimes($this->admin, SystemNotification::class, 2);
    expect($first->refresh()->quantity)->toBe(5)->and($second->refresh()->quantity)->toBe(4);
    $this->post(route('consumables.restock', $first), ['quantity' => 7, 'transaction_date' => '2026-01-21'])
        ->assertSessionHasNoErrors()->assertRedirect(route('consumables.index'));
    $this->get(route('consumables.show', $first))->assertOk()->assertSee('5 → 12');
    $filters = ['consumable_id' => $first->id, 'tab' => 'checkout', 'start_date' => '2026-01-20', 'search' => 'Toner'];
    $this->get(route('consumable-transactions.index', $filters))->assertOk()
        ->assertViewHas('summary', fn ($s) => $s['restock'] === 1 && $s['checkout'] === 1 && $s['total'] === 2)
        ->assertViewHas('transactions', fn ($rows) => $rows->total() === 1 && $rows->first()->isCheckout());
    expect((new ConsumableTransactionsExport($filters))->query()->sole()->quantity_after)->toBe(5);
    expect((new ConsumableTransactionsExport($filters + ['end_date' => '2026-01-19']))->query()->count())->toBe(0);
});
