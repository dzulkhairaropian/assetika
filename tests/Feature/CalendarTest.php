<?php

use App\Models\Asset;
use App\Models\AssetCheckout;
use App\Models\AssetMaintenance;
use App\Models\CalendarEvent;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\License;
use App\Models\Location;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Renewal;
use App\Models\Status;
use App\Models\StockCount;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'super_admin']);
    Role::firstOrCreate(['name' => 'it_admin']);

    $this->company = Company::create(['name' => 'Diastika Corp', 'code' => 'DB']);
    $this->dept = Department::create(['company_id' => $this->company->id, 'name' => 'IT Dept', 'code' => 'IT']);
    $this->location = Location::create(['name' => 'HQ Office']);

    $this->admin = User::factory()->create(['company_id' => $this->company->id, 'department_id' => $this->dept->id]);
    $this->admin->assignRole('super_admin');

    $this->regularUser = User::factory()->create(['company_id' => $this->company->id, 'department_id' => $this->dept->id]);

    $masterCat = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $cat = Category::firstOrCreate(['name' => 'Laptop', 'code' => 'NB', 'master_category_id' => $masterCat->id]);
    $this->product = Product::create(['name' => 'ThinkPad T14', 'category_id' => $cat->id, 'master_category_id' => $masterCat->id]);
    $this->statusDeployed = Status::create(['name' => 'Deployed', 'color' => 'primary']);
});

test('calendar page renders with snipe-it style date and view query params and sidebar link', function () {
    $this->actingAs($this->admin);

    $response = $this->get(route('calendar.index', ['date' => '2026-12-01', 'view' => 'dayGridMonth']));

    $response->assertOk();
    $response->assertSee('data-initial-date="2026-12-01"', false);
    $response->assertSee('data-initial-view="dayGridMonth"', false);
    $response->assertSee('Asset Calendar');
    $response->assertSee('Checked Out');
    $response->assertSee('Expected Check-in');
    $response->assertSee('Asset EOL');
    $response->assertSee('Warranty Expires');
    $response->assertSee('License Expires');
});

test('calendar events api returns operational itam events and supports custom event crud', function () {
    $this->actingAs($this->admin);

    $asset = Asset::create([
        'asset_tag' => 'DB/NB/261201/001',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusDeployed->id,
        'warranty_expiry_date' => '2026-12-18',
    ]);

    // Older asset reaching 4-year EOL in December 2026
    Asset::create([
        'asset_tag' => 'DB/NB/221209/002',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusDeployed->id,
        'release_date' => '2022-12-09',
    ]);

    AssetCheckout::create([
        'asset_id' => $asset->id,
        'checked_out_by_user_id' => $this->admin->id,
        'checked_out_to_user_id' => $this->regularUser->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'checked_out_at' => '2026-12-01 09:00:00',
        'expected_return_date' => '2026-12-10',
    ]);

    AssetMaintenance::create([
        'asset_id' => $asset->id,
        'service_provider' => 'Dell Official Service',
        'start_date' => '2026-12-05',
        'description' => 'Keyboard replacement',
    ]);

    License::create([
        'name' => 'Adobe Creative Cloud',
        'seats' => 10,
        'expiration_date' => '2026-12-22',
    ]);

    StockCount::create([
        'name' => 'Q4 IT Inventory Audit',
        'location_id' => $this->location->id,
        'created_by_user_id' => $this->admin->id,
        'status' => 'in_progress',
        'start_date' => '2026-12-15',
    ]);

    Renewal::create([
        'name' => 'Fortigate Firewall Support',
        'type' => 'Firewall',
        'expiration_date' => '2026-12-28',
    ]);

    $ticket = Ticket::create([
        'request_id' => 'INC-CAL-001',
        'subject' => 'VPN Issue',
        'requester_user_id' => $this->regularUser->id,
        'assigned_to_id' => $this->admin->id,
        'asset_id' => $asset->id,
        'request_date' => '2026-12-08',
        'sla_due_at' => '2026-12-12 17:00:00',
    ]);

    $res = $this->getJson(route('api.calendar.events', [
        'start' => '2026-12-01',
        'end' => '2026-12-31',
    ]));

    $res->assertOk();
    $events = collect($res->json());

    expect($events->pluck('extendedProps.category')->all())->toContain(
        'checked_out',
        'checkin_due',
        'maintenance',
        'asset_eol',
        'warranty',
        'license',
        'audit',
        'renewal',
        'ticket'
    );

    $ticketEvent = $events->firstWhere('id', 't_'.$ticket->id);
    expect($ticketEvent)->not->toBeNull();
    expect($ticketEvent['extendedProps']['secondary_url'])->toBe(route('assets.show', $asset));

    $checkoutEvent = $events->firstWhere('extendedProps.category', 'checked_out');
    expect($checkoutEvent['extendedProps']['secondary_url'])->toBe(route('tickets.show', $ticket));

    // Regular user only sees their own checkout, checkin due, & assigned/requested ticket
    $this->actingAs($this->regularUser);
    $userEvents = collect($this->getJson(route('api.calendar.events', [
        'start' => '2026-12-01',
        'end' => '2026-12-31',
    ]))->json());

    $userCategories = $userEvents->pluck('extendedProps.category')->unique()->all();
    expect($userCategories)->toContain('checked_out', 'checkin_due', 'ticket');
    expect($userCategories)->not->toContain('warranty', 'asset_eol', 'license', 'audit', 'maintenance');

    // Custom event create, update, and delete
    $this->actingAs($this->admin);
    $storeRes = $this->postJson(route('api.calendar.store'), [
        'title' => 'Year-End Laptop Refresh',
        'start' => '2026-12-20',
        'calendar' => 'Primary',
    ]);
    $storeRes->assertOk()->assertJsonPath('success', true);
    $createdId = $storeRes->json('event.id');

    $this->putJson(route('api.calendar.update', 'custom_'.$createdId), [
        'title' => 'Updated Refresh Window',
        'start' => '2026-12-21',
        'calendar' => 'Success',
    ])->assertOk();

    expect(CalendarEvent::find($createdId)?->title)->toBe('Updated Refresh Window');

    $this->deleteJson(route('api.calendar.destroy', 'custom_'.$createdId))->assertOk();
    expect(CalendarEvent::find($createdId))->toBeNull();
});

test('calendar includes maintenance and audits spanning the visible dates without extending their end', function () {
    $this->actingAs($this->admin);
    $asset = Asset::create([
        'asset_tag' => 'DB/NB/261201/002',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'status_id' => $this->statusDeployed->id,
    ]);
    AssetMaintenance::create([
        'asset_id' => $asset->id,
        'start_date' => '2026-12-05',
        'completion_date' => '2026-12-09',
        'service_provider' => 'Service Desk',
    ]);
    StockCount::create([
        'name' => 'December audit',
        'location_id' => $this->location->id,
        'created_by_user_id' => $this->admin->id,
        'status' => 'in_progress',
        'start_date' => '2026-12-05',
        'end_date' => '2026-12-09',
    ]);

    $events = fn ($date) => collect($this->getJson(route('api.calendar.events', [
        'start' => $date, 'end' => $date,
    ]))->assertOk()->json())->whereIn('extendedProps.category', ['maintenance', 'audit']);

    $middle = $events('2026-12-07');
    expect($middle)->toHaveCount(2);
    foreach ($middle as $event) {
        expect($event['start'])->toBe('2026-12-05')
            ->and($event['end'])->toBe('2026-12-10')
            ->and($event['extendedProps']['date_display'])->toContain('09 Dec 2026');
    }
    expect($events('2026-12-09'))->toHaveCount(2)
        ->and($events('2026-12-10'))->toBeEmpty();
});
