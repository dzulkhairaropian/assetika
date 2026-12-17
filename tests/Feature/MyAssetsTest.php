<?php

use App\Models\Asset;
use App\Models\AssetCheckout;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use App\Services\BastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $company = Company::create(['name' => 'Test Company', 'code' => 'TC']);
    $department = Department::create(['name' => 'Finance', 'code' => 'FIN', 'company_id' => $company->id]);
    $location = Location::create(['name' => 'Jakarta HQ', 'company_id' => $company->id]);
    $this->holder = User::factory()->create(['company_id' => $company->id]);
    $this->other = User::factory()->create(['company_id' => $company->id]);
    $this->actingAs($this->holder);

    $master = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $status = Status::create(['name' => 'Deployed', 'master_category_id' => $master->id, 'color' => 'success']);
    $this->makeAsset = function ($categoryName, $code, $name, $number) use ($master, $status, $department) {
        $category = Category::firstOrCreate(['name' => $categoryName, 'master_category_id' => $master->id], ['code' => $code]);
        $product = Product::create(['name' => $name, 'master_category_id' => $master->id, 'category_id' => $category->id]);

        return Asset::create([
            'asset_tag' => "TC/$code/261201/$number",
            'device_name' => "TC{$code}FIN-$number",
            'product_id' => $product->id,
            'status_id' => $status->id,
            'department_id' => $department->id,
            'serial_number' => "SN-$code-$number",
            'release_date' => '2026-12-01',
        ]);
    };
    $this->computer = ($this->makeAsset)('Notebook', 'NB', 'Lenovo ThinkPad T14', '001');
    $this->checkout = AssetCheckout::create([
        'asset_id' => $this->computer->id,
        'checked_out_to_user_id' => $this->holder->id,
        'checked_out_by_user_id' => $this->other->id,
        'checked_out_at' => '2026-12-10',
        'department_id' => $department->id,
        'location_id' => $location->id,
    ]);
    $this->computer->update([
        'current_checkout_id' => $this->checkout->id,
        'specification' => 'Intel Core i7, 16 GB RAM, 512 GB NVMe SSD, 14-inch display, fingerprint reader',
    ]);
    $this->monitor = ($this->makeAsset)('Monitor', 'MON', 'Dell UltraSharp U2422H', '002');
    $this->monitor->update(['assigned_to_user_id' => $this->holder->id, 'specification' => '24-inch IPS, Full HD']);
    ($this->makeAsset)('Notebook', 'NB', 'Private computer', '003')->update(['assigned_to_user_id' => $this->other->id]);
});

test('my assets tabs filter assigned equipment before pagination', function () {
    $summary = ['total' => 2, 'laptops' => 1, 'other' => 1, 'bast_count' => 1];

    foreach (['laptops' => $this->computer, 'other' => $this->monitor, 'bast' => $this->computer] as $tab => $expected) {
        $this->get(route('assets.my-assets', ['tab' => $tab, 'per_page' => 10]))
            ->assertOk()->assertViewHas('summary', $summary)
            ->assertViewHas('assets', fn ($page) => $page->total() === 1
                && $page->perPage() === 10 && $page->first()->is($expected))
            ->assertSee(route('tickets.create', ['asset_id' => $expected->id]))
            ->assertSee(route('assets.show', $expected))
            ->assertDontSee('Private computer');
    }

    $this->get(route('assets.my-assets', ['tab' => 'other', 'search' => 'ThinkPad']))
        ->assertOk()->assertSee('No matching results')
        ->assertViewHas('summary', ['total' => 1, 'laptops' => 1, 'other' => 0, 'bast_count' => 1])
        ->assertViewHas('assets', fn ($page) => $page->isEmpty());
});

test('my assets shows full specifications and offers the PDF only to authorized roles', function () {
    $pdf = route('assets.bast', [
        $this->computer, $this->checkout, BastService::bastUrlSlug($this->computer, $this->checkout),
    ]);

    $this->get(route('assets.my-assets'))->assertOk()
        ->assertSee($this->computer->specification)->assertSee('Jakarta HQ')
        ->assertSee('10 Dec 2026')->assertSee($this->checkout->handover_number)
        ->assertSee('Contact IT for a copy.')->assertDontSee($pdf);

    $this->holder->assignRole(Role::firstOrCreate(['name' => 'it_admin']));
    $this->get(route('assets.my-assets', ['tab' => 'bast']))->assertOk()
        ->assertSee($pdf)->assertDontSee('Contact IT for a copy.');
});

test('a direct assignment does not expose a different recipient’s handover', function () {
    $this->computer->update(['assigned_to_user_id' => $this->holder->id]);
    $this->checkout->update(['checked_out_to_user_id' => $this->other->id]);
    $this->holder->assignRole(Role::firstOrCreate(['name' => 'it_admin']));

    $this->get(route('assets.my-assets'))->assertOk()
        ->assertSee($this->computer->asset_tag)->assertDontSee($this->checkout->handover_number)
        ->assertDontSee('Handover PDF')->assertDontSee('Jakarta HQ')
        ->assertViewHas('summary', fn ($summary) => $summary['bast_count'] === 0);
});

test('an old checkout does not appear as an active handover on a directly assigned asset', function () {
    $this->computer->update(['assigned_to_user_id' => $this->holder->id]);
    $this->checkout->update(['checked_in_at' => '2026-12-12']);
    $this->get(route('assets.my-assets'))->assertOk()
        ->assertSee($this->computer->asset_tag)->assertDontSee($this->checkout->handover_number);
    $this->get(route('assets.my-assets', ['tab' => 'bast']))->assertOk()
        ->assertViewHas('assets', fn ($page) => $page->total() === 0);
});
