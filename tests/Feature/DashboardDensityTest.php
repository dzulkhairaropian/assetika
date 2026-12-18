<?php

use App\Exports\TicketsExport;
use App\Models\Asset;
use App\Models\GaAsset;
use App\Models\GaAssetAssignment;
use App\Models\GaAssetCategory;
use App\Models\GaAssetVehicle;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketStatus;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('the three dashboard views render without invented GA figures', function () {
    $this->actingAs(User::factory()->create(['is_active' => true]));

    $this->get(route('ticket-dashboard'))->assertOk()->assertSee('Support Operations')
        ->assertSee('data-timeline="line"', false)->assertSee('No support tickets yet.');
    $this->get(route('finance-dashboard'))->assertOk()->assertSee('Financial & Capital Valuation', false)
        ->assertSee('data-currency="IDR"', false)->assertSee('No fully depreciated assets.')
        ->assertViewHas('totalDepreciated', 0);
    $this->get(route('ga-dashboard'))
        ->assertOk()
        ->assertSee('No status data yet.')
        ->assertSee('No acquisition spend for this year.')
        ->assertDontSee('Asset Condition');
});

test('GA dashboard metrics use recorded assets and vehicles', function () {
    $this->actingAs(User::factory()->create(['is_active' => true]));

    $category = new GaAssetCategory;
    $category->name = 'Vehicles';
    $category->code_prefix = 'VEH';
    $category->save();
    $asset = GaAsset::create([
        'asset_code' => 'GA-TEST-01',
        'name' => 'Test Vehicle',
        'category_id' => $category->id,
        'purchase_date' => today(),
        'purchase_price' => 100000,
        'qty' => 2,
        'status' => 'Available',
    ]);
    GaAssetVehicle::create(['asset_id' => $asset->id, 'tax_due_date' => today()->addDays(7)]);

    $this->get(route('ga-dashboard'))
        ->assertOk()
        ->assertViewHas('totalAssets', 2)
        ->assertViewHas('totalVehicles', 1)
        ->assertViewHas('upcomingVehicleTaxes', 1)
        ->assertViewHas('availableUnits', 2)
        ->assertViewHas('purchaseChart', fn ($chart) => array_sum($chart['data']) == 200000)
        ->assertDontSee('Add GA Asset');

    $asset->update(['status' => 'Deployed']);
    GaAssetAssignment::create(['asset_id' => $asset->id, 'user_id' => auth()->id(), 'assigned_at' => now()]);
    auth()->user()->assignRole(Role::firstOrCreate(['name' => 'ga_admin']));
    $this->get(route('ga-dashboard'))->assertOk()
        ->assertViewHas('availableUnits', 0)
        ->assertViewHas('activeAssignments', 1)
        ->assertViewHas('assignedUnits', 2)
        ->assertSee('2 units assigned · 100%')
        ->assertSee(route('ga-assets.show', $asset));
});

test('ticket activity uses each event date, all four rolling windows and the selected ITSM category', function () {
    $this->travelTo(now()->setDate(2026, 3, 31)->setTime(14, 30));
    $user = User::factory()->create();
    $user->assignRole(Role::firstOrCreate(['name' => 'it_admin']));
    $this->actingAs($user);
    $open = TicketStatus::create(['name' => 'New', 'code' => 'TEST_OPEN', 'is_closed' => false]);
    $closed = TicketStatus::create(['name' => 'Closed', 'code' => 'TEST_CLOSED', 'is_closed' => true]);
    $category = TicketCategory::create(['name' => 'Networking', 'code' => 'TEST_NET', 'is_active' => true]);

    Ticket::create([
        'request_id' => 'REQ-1', 'ticket_category_id' => $category->id, 'status_id' => $closed->id,
        'created_at' => now()->subDays(35), 'completed_date' => today(), 'completed_time' => '12:00:00',
    ]);
    Ticket::create([
        'request_id' => 'REQ-2', 'ticket_category_id' => $category->id, 'status_id' => $open->id,
        'created_at' => now()->subHours(2),
    ]);
    Ticket::create(['request_id' => 'REQ-3', 'status_id' => $open->id, 'created_at' => now()]);

    $filters = ['category_id' => $category->id];
    $response = $this->get(route('ticket-dashboard', $filters))->assertOk()
        ->assertViewHas('totalTickets', 2)->assertViewHas('openTickets', 1)
        ->assertViewHas('openUnassigned', 1)->assertViewHas('resolved', 1)
        ->assertSee(route('tickets.export', $filters))->assertSee('REQ-1')->assertDontSee('REQ-3');

    $activity = $response->viewData('ticketTimeframes');
    foreach (['12months' => 12, '30days' => 30, '7days' => 7, '24hours' => 24] as $key => $length) {
        $response->assertSee('data-period="'.$key.'"', false);
        expect(array_unique($activity[$key]['labels']))->toHaveCount($length)
            ->and(array_sum($activity[$key]['created']))->toBe($key === '12months' ? 2 : 1)
            ->and(array_sum($activity[$key]['completed']))->toBe(1);
    }
    expect($activity['24hours']['completed'][21])->toBe(1);
});

test('financial acquisition years filter monthly cost without changing the portfolio totals', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($user);
    foreach ([2024 => 3400000, 2025 => 150000] as $year => $cost) {
        Asset::create(['asset_tag' => 'YEAR-'.$year, 'serial_number' => 'TEST-'.$year,
            'purchase_date' => $year.'-02-12', 'purchase_cost' => $cost]);
    }
    $this->get(route('finance-dashboard', ['purchase_year' => 2024]))->assertOk()
        ->assertSee('Rp 3.550.000')->assertSee('Export')
        ->assertViewHas('selectedYear', '2024')
        ->assertViewHas('spendTimelineChartData', fn ($chart) => $chart['labels'][1] === 'Feb'
            && $chart['data'][1] == 3400000 && array_sum($chart['data']) == 3400000);
});

test('ticket dashboard, lists and exports respect the same requester access', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $other = User::factory()->create();

    Ticket::create(['request_id' => 'REQ-MINE', 'requester_user_id' => $user->id]);
    Ticket::create(['request_id' => 'REQ-CREATED', 'created_by_id' => $user->id]);
    Ticket::create(['request_id' => 'REQ-PRIVATE', 'requester_user_id' => $other->id]);

    $this->get(route('ticket-dashboard'))->assertOk()
        ->assertViewHas('totalTickets', 2)
        ->assertViewHas('ticketTimeframes', fn ($series) => array_sum($series['24hours']['created']) === 2)
        ->assertViewHas('chartStatusData', fn ($chart) => array_sum($chart['data']) === 2)
        ->assertSee('REQ-MINE')->assertSee('REQ-CREATED')->assertDontSee('REQ-PRIVATE');
    $this->get(route('tickets.index'))->assertOk()->assertDontSee('REQ-PRIVATE');
    expect((new TicketsExport)->query()->pluck('request_id')->sort()->values()->all())->toBe(['REQ-CREATED', 'REQ-MINE']);
});
