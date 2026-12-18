<?php

use App\Exports\ConsumableStockOpnameCsvExport;
use App\Exports\ConsumableStockOpnameExport;
use App\Exports\ConsumableTransactionsExport;
use App\Models\Consumable;
use App\Models\ConsumableTransaction;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Js;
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

test('inventory keeps unavailable ids in a list and offers restock for empty items', function () {
    [$available, $empty] = $this->items;
    $empty->update(['quantity' => 0]);

    $this->get(route('consumables.index', ['sort_by' => 'quantity', 'sort_dir' => 'desc']))
        ->assertOk()
        ->assertSee('unavailable: '.Js::from([$empty->id])->toHtml(), false)
        ->assertSee(route('consumables.checkout', $available))
        ->assertDontSee(route('consumables.checkout', $empty))
        ->assertSee('aria-label="Restock Ink"', false)
        ->assertSee('data-label="Available"', false)
        ->assertSee('Checkout Selected');
});

test('inventory and history distinguish a filtered list from a new inventory', function () {
    $this->get(route('consumable-transactions.index'))->assertOk()
        ->assertSee('No stock transactions')->assertSee('View Inventory');
    foreach (['consumables.index', 'consumable-transactions.index'] as $route) {
        $this->get(route($route, ['search' => 'No matches', 'per_page' => 10]))
            ->assertOk()->assertSee('No matching results')->assertSee('Clear Filters')
            ->assertDontSee('aria-label="Sort records"', false);
    }

    Consumable::query()->delete();
    $this->get(route('consumables.index'))->assertOk()
        ->assertSee('No consumables yet')->assertSee('data-empty-state="activity"', false)
        ->assertSee('Import CSV')->assertSee('Add Consumable');
});

test('transaction sorting and product filters carry through to the export', function () {
    [$item, $other] = $this->items;
    foreach ([$item, $item, $other] as $i => $supply) {
        ConsumableTransaction::create([
            'consumable_id' => $supply->id, 'type' => 'checkout', 'quantity' => 1,
            'quantity_before' => 6 - $i, 'quantity_after' => 5 - $i,
            'transaction_date' => today()->addHours($i), 'total_cost' => 1000 * ($i + 1),
        ]);
    }
    $filters = ['consumable_id' => $item->id, 'type' => 'checkout', 'per_page' => 10];
    foreach ([
        ['transaction_date', 'asc', [5, 4]],
        ['total_cost', 'desc', [4, 5]],
        ['quantity_after', 'desc', [5, 4]],
        ['unknown', 'asc', [4, 5]],
    ] as [$column, $direction, $expected]) {
        $params = $filters + ['sort_by' => $column, 'sort_dir' => $direction];
        $page = $this->get(route('consumable-transactions.index', $params))->assertOk()
            ->assertSee('Remove item filter')->assertSee('data-label="Ending stock"', false)
            ->assertSee(route('consumable-transactions.export', $params));
        expect($page->viewData('transactions')->pluck('quantity_after')->all())->toBe($expected)
            ->and((new ConsumableTransactionsExport($params))->query()->pluck('quantity_after')->all())->toBe($expected);
    }
});

test('history distinguishes a missing price from a zero price on screen and in Excel', function () {
    $tx = ConsumableTransaction::create([
        'consumable_id' => $this->items->first()->id, 'type' => 'restock', 'quantity' => 1,
        'quantity_before' => 0, 'quantity_after' => 1, 'transaction_date' => now(),
    ]);
    $export = new ConsumableTransactionsExport;
    $this->get(route('consumable-transactions.index'))->assertOk()->assertDontSeeText('Rp 0');
    expect(array_slice($export->map($tx), 6, 2))->toBe([null, null]);

    $tx->update(['unit_cost' => 0, 'total_cost' => 0]);
    $this->get(route('consumable-transactions.index'))->assertOk()->assertSeeText('Rp 0 each');
    expect(array_slice($export->map($tx), 6, 2))->toBe(['0.00', '0.00']);
});

test('employees cannot access stock lists or transaction exports', function () {
    $employee = User::factory()->create();
    $employee->assignRole(Role::firstOrCreate(['name' => 'employee']));
    $this->actingAs($employee);
    foreach (['consumables.index', 'consumable-transactions.index', 'consumable-transactions.export'] as $route) {
        $this->get(route($route))->assertForbidden();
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
