<?php

use App\Models\Asset;
use App\Models\AssetCheckout;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('the IT dashboard preserves fleet metrics, activity, and follow-up actions', function () {
    $company = Company::create(['name' => 'Tech Corp', 'code' => 'TC']);
    $user = User::factory()->create(['company_id' => $company->id]);
    Role::firstOrCreate(['name' => 'super_admin']);
    $user->assignRole('super_admin');
    $this->actingAs($user);

    $dept = Department::create(['company_id' => $company->id, 'name' => 'IT Ops', 'code' => 'OPS']);
    $location = Location::create(['company_id' => $company->id, 'name' => 'DC-1']);
    $masterCat = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $category = Category::create(['master_category_id' => $masterCat->id, 'name' => 'Server', 'code' => 'SRV']);
    $brand = Brand::create(['name' => 'HPE']);
    $product = Product::create([
        'master_category_id' => $masterCat->id,
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'ProLiant DL380',
        'model' => 'DL380',
    ]);
    $statusDeployed = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Deployed', 'type' => 'deployable']);

    $asset = Asset::create([
        'product_id' => $product->id,
        'department_id' => $dept->id,
        'location_id' => $location->id,
        'status_id' => $statusDeployed->id,
        'serial_number' => 'SRV-DL380-001',
        'release_date' => '2026-01-01',
    ]);

    // Create an overdue checkout loan
    AssetCheckout::create([
        'asset_id' => $asset->id,
        'checked_out_to_user_id' => $user->id,
        'checked_out_by_user_id' => $user->id,
        'department_id' => $dept->id,
        'location_id' => $location->id,
        'checked_out_at' => now()->subDays(10),
        'expected_return_date' => now()->subDays(3)->toDateString(),
    ]);

    $response = $this->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('IT Fleet Operations', false);
    $response->assertSee('Active Loans');
    $response->assertSee('overdue loan');
    $response->assertSee('Checkouts & Returns');
    $response->assertSee('Maintenance & Service');
    $response->assertSee('Asset Acquisitions')->assertSee('Consumable Distribution')
        ->assertSee('Status Breakdown')->assertSee('Assets by Department')->assertSee('Top Products')
        ->assertSee('Recent Asset Checkouts')->assertSee('Aging Assets (4+ Years)')
        ->assertSee('Installed Component Units')->assertSee('Consumable Checkouts')
        ->assertSee('Deeper Analytics')->assertSee('Hardware Lifecycle')->assertSee('Top Hardware Vendors')
        ->assertSee(route('assets.replacements'))->assertSee(route('placements.index', ['tab' => 'active']))
        ->assertSee(route('asset-transactions.index', ['tab' => 'overdue']))
        ->assertSee(route('assets.show', $asset))->assertSee('ProLiant DL380')
        ->assertViewHas('deploymentRate', 100);
});

test('the IT dashboard keeps both timelines and empty states without any assets', function () {
    $this->travelTo(now()->setDate(2026, 3, 31));
    $this->actingAs(User::factory()->create());
    $response = $this->get(route('dashboard'))->assertOk()
        ->assertSee('No recent asset checkouts')->assertSee('No aging assets detected')
        ->assertSee('No components installed yet')->assertSee('No recent consumable checkouts')
        ->assertDontSee('at customer sites')->assertDontSee('Add IT Asset')
        ->assertViewHas('deploymentRate', 0);

    foreach (['purchaseTimeframes', 'consumableTimeframes', 'checkoutCheckinTimeframes', 'maintenanceTimeframes'] as $series) {
        $labels = $response->viewData($series)['12months']['labels'];
        expect(array_unique($labels))->toHaveCount(12)
            ->and(array_slice($labels, -2))->toBe(['Feb 2026', 'Mar 2026']);
    }

    foreach (['12months', '30days', '7days', '24hours'] as $period) {
        expect(substr_count($response->getContent(), 'data-period="'.$period.'"'))->toBe(2);
    }
});
