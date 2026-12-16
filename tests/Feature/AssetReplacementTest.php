<?php

use App\Exports\AssetsExport;
use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use App\Services\AssetService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

describe('replacement planner', function () {
    beforeEach(function () {
        $this->travelTo(Carbon::parse('2026-02-28 10:00:00'));
        $company = Company::create(['name' => 'Acme Corp', 'code' => 'ACM']);
        $user = User::factory()->create(['company_id' => $company->id]);
        $user->assignRole(Role::firstOrCreate(['name' => 'it_admin']));
        $this->actingAs($user);

        $department = Department::create(['company_id' => $company->id, 'name' => 'Engineering', 'code' => 'ENG']);
        $master = MasterCategory::firstOrCreate(['name' => 'IT Asset']);
        $this->category = Category::create(['master_category_id' => $master->id, 'name' => 'Notebook', 'code' => 'NB', 'device_type' => 'laptop']);
        $product = Product::create([
            'master_category_id' => $master->id,
            'category_id' => $this->category->id,
            'brand_id' => Brand::create(['name' => 'Lenovo'])->id,
            'name' => 'ThinkPad',
            'model' => 'X1',
        ]);
        $status = Status::create(['master_category_id' => $master->id, 'name' => 'Ready', 'type' => 'deployable']);
        $this->makeAsset = fn ($tag, $date, $other = []) => Asset::create($other + [
            'product_id' => $product->id,
            'department_id' => $department->id,
            'status_id' => $status->id,
            'asset_tag' => $tag,
            'release_date' => $date,
        ]);
    });

    test('inventory can request early review without changing lifecycle or priority', function () {
        $asset = ($this->makeAsset)('ACM/NB/220615/001', '2022-06-15');
        $url = route('assets.replacements.request', $asset);
        $target = $asset->replacement_due_date;
        $score = $asset->replacement_evaluation['score'];
        expect(Asset::eligibleForReplacement()->exists())->toBeFalse()
            ->and($asset->isReplacementDueSoon())->toBeFalse();
        $this->get(route('assets.index'))->assertOk()->assertSee($url)->assertSee('Add to Planner');

        $filters = ['tab' => 'manual', 'search' => $asset->asset_tag];
        $this->post($url, ['replacement_request_reason' => 'Intermittent restarts'])
            ->assertRedirect(route('assets.replacements', $filters));
        $this->post($url, ['replacement_request_reason' => 'Duplicate'])->assertRedirect();

        $asset->refresh();
        expect($asset->replacement_requested_by)->toBe(auth()->id())
            ->and($asset->replacement_request_reason)->toBe('Intermittent restarts')
            ->and($asset->replacement_due_date)->toEqual($target)
            ->and($asset->replacement_evaluation['score'])->toBe($score)
            ->and($asset->replacement_evaluation['reasons'])->toContain('Manual review')
            ->and($asset->status->name)->toBe('Ready');
        $this->get(route('assets.index'))->assertOk()->assertSee('View in Planner')->assertDontSee($url);
        $this->get(route('assets.replacements', $filters))->assertOk()
            ->assertSee('Intermittent restarts')->assertSee('Withdraw Request')
            ->assertViewHas('replacementSummary', fn ($s) => $s['manual'] === 1 && $s['total'] === 1 && $s['due_soon'] === 0)
            ->assertViewHas('replacementStockOptions', fn ($items) => $items->isEmpty());
        $this->delete(route('assets.replacements.withdraw', $asset))->assertSessionHas('success');
        expect(Asset::eligibleForReplacement()->exists())->toBeFalse()
            ->and($asset->refresh()->replacement_request_reason)->toBeNull()
            ->and($asset->replacement_requested_by)->toBeNull();
    });

    test('manual review respects role, company, lifecycle and reason length', function () {
        $asset = ($this->makeAsset)('YOUNG', '2024-01-01');
        $retired = ($this->makeAsset)('OLD', '2024-01-01', ['retired_at' => today()]);
        $url = route('assets.replacements.request', $asset);
        $this->post($url, ['replacement_request_reason' => str_repeat('a', 501)])
            ->assertSessionHasErrors('replacement_request_reason');
        $this->post(route('assets.replacements.request', $retired))->assertSessionHas('error');
        $viewer = User::factory()->create(['company_id' => auth()->user()->company_id]);
        $this->actingAs($viewer)->get(route('assets.index'))->assertOk()->assertDontSee('Add to Planner');
        $this->post($url)->assertForbidden();
        $this->delete(route('assets.replacements.withdraw', $asset))->assertForbidden();
        $other = Company::create(['name' => 'Other Company', 'code' => 'OTH']);
        $manager = User::factory()->create(['company_id' => $other->id]);
        $manager->assignRole('it_admin');
        $this->actingAs($manager)->post($url)->assertNotFound();
        $this->delete(route('assets.replacements.withdraw', $asset))->assertNotFound();
        expect(Asset::withoutGlobalScopes()->whereNotNull('replacement_requested_at')->exists())->toBeFalse();
    });

    test('withdrawing a request preserves automatic eligibility and retirement clears pending requests', function () {
        $asset = ($this->makeAsset)('SOON', '2022-03-01');
        $this->post(route('assets.replacements.request', $asset))->assertSessionHas('success');
        $this->travelTo(Carbon::parse('2026-03-01'));
        $this->delete(route('assets.replacements.withdraw', $asset))->assertSessionHas('success');
        expect($asset->refresh()->replacement_requested_at)->toBeNull()
            ->and(Asset::eligibleForReplacement()->pluck('id')->all())->toBe([$asset->id]);

        $other = ($this->makeAsset)('OTHER', '2025-01-01');
        $this->post(route('assets.replacements.request', $other))->assertSessionHas('success');
        $other->refresh()->update(['retired_at' => today()]);
        expect($other->refresh()->replacement_requested_at)->toBeNull();
    });

    test('a swap requires a spare without a pending request and resolves only permanent replacements', function ($mode) {
        $asset = ($this->makeAsset)('CURRENT', '2023-01-01', ['assigned_to_user_id' => auth()->id()]);
        $spare = ($this->makeAsset)('SPARE', '2025-01-01');
        $this->post(route('assets.replacements.request', $asset))->assertSessionHas('success');
        $this->post(route('assets.replacements.request', $spare))->assertSessionHas('success');
        $params = [
            'replacement_asset_id' => $spare->id,
            'checkin_status_id' => $asset->status_id,
            'replacement_mode' => $mode,
            'replacement_date' => today()->toDateString(),
            'expected_return_date' => today()->addWeek()->toDateString(),
            'condition_report' => 'Recurring failures',
        ];
        $this->post(route('assets.replace', $asset), $params)->assertSessionHas('error', 'The selected unit is pending replacement review.');
        $this->delete(route('assets.replacements.withdraw', $spare))->assertSessionHas('success');
        $this->post(route('assets.replace', $asset), $params)->assertSessionHas('success');
        expect($asset->refresh()->replacement_requested_at !== null)->toBe($mode === 'loaner')
            ->and($spare->refresh()->assigned_to_user_id)->toBe(auth()->id());
    })->with(['permanent', 'loaner']);

    test('alerts include the first notice day through the day before the exact target', function () {
        $first = ($this->makeAsset)('FIRST', '2022-05-31');
        $last = ($this->makeAsset)('LAST', null, ['purchase_date' => '2022-03-01']);
        $due = ($this->makeAsset)('DUE', '2022-02-28');
        ($this->makeAsset)('EARLY', '2022-06-01', ['purchase_date' => '2022-03-01']);
        ($this->makeAsset)('RETIRED', '2022-04-01', ['retired_at' => today()]);
        ($this->makeAsset)('SOLD', '2022-04-01', ['sale_date' => today()]);

        expect($first->isReplacementDueSoon())->toBeTrue()
            ->and($last->isReplacementDueSoon())->toBeTrue()
            ->and($last->isDueForReplacement())->toBeFalse()
            ->and($last->replacement_evaluation['is_eligible'])->toBeFalse()
            ->and($due->isDueForReplacement())->toBeTrue()
            ->and($due->isReplacementDueSoon())->toBeFalse()
            ->and(Asset::dueForReplacement()->pluck('id')->all())->toBe([$due->id]);

        $this->get(route('assets.replacements', ['tab' => 'due_soon', 'type' => 'laptop']))
            ->assertOk()->assertSee('Age Alerts')->assertSee('Due 01 Mar 2026')->assertSee('1 day left')
            ->assertViewHas('replacementSummary', fn ($summary) => $summary['due_soon'] === 2 && $summary['total'] === 1)
            ->assertViewHas('assets', fn ($assets) => $assets->pluck('id')->all() === [$last->id, $first->id]);

        $this->travelTo(Carbon::parse('2026-03-01 00:00:00'));
        expect($last->isDueForReplacement())->toBeTrue()
            ->and(Asset::replacementDueSoon()->whereKey($last)->exists())->toBeFalse()
            ->and(Asset::dueForReplacement()->whereKey($last)->exists())->toBeTrue();
    });

    test('a category rule persists and immediately changes the planner and export', function () {
        $asset = ($this->makeAsset)('MATCH', '2021-08-28');
        ($this->makeAsset)('OTHER', '2021-08-27');
        $filters = ['tab' => 'due_soon', 'category_id' => $this->category->id];
        $this->patch(route('assets.replacements.alerts'), [
            'category_id' => $this->category->id,
            'useful_life_years' => 5,
            'replacement_notice_months' => 6,
        ])->assertRedirect(route('assets.replacements', $filters));
        $this->get(route('assets.replacements', $filters))->assertOk()->assertSee('Due 28 Aug 2026')
            ->assertViewHas('assets', fn ($assets) => $assets->total() === 2);

        Excel::fake();
        $this->get(route('assets.replacements.export', $filters + ['search' => 'MATCH']))->assertOk();
        Excel::assertDownloaded('hardware-replacement-plan-2026-02-28.xlsx', function (AssetsExport $export) use ($asset) {
            $matches = $export->query()->get();

            return $matches->pluck('id')->all() === [$asset->id]
                && in_array('Due soon (2026-08-28)', $export->map($matches->first()), true);
        });
    });

    test('empty alert exports contain no inventory', function () {
        ($this->makeAsset)('NEW', '2026-01-01');
        Excel::fake();
        $this->get(route('assets.replacements.export', ['tab' => 'due_soon']))->assertOk();
        Excel::assertDownloaded('hardware-replacement-plan-2026-02-28.xlsx', fn (AssetsExport $export) => $export->query()->count() === 0);
    });

    test('only planner managers can save valid IT category settings', function () {
        $route = route('assets.replacements.alerts');
        $settings = ['category_id' => $this->category->id, 'useful_life_years' => 5, 'replacement_notice_months' => 6];
        foreach ([[0, 0], [31, 13]] as [$years, $months]) {
            $this->patch($route, ['useful_life_years' => $years, 'replacement_notice_months' => $months] + $settings)
                ->assertSessionHasErrors(['useful_life_years', 'replacement_notice_months']);
        }
        $other = Category::create(['master_category_id' => MasterCategory::create(['name' => 'Consumable'])->id, 'name' => 'Mouse', 'code' => 'MSE']);
        $this->patch($route, ['category_id' => $other->id] + $settings)->assertNotFound();
        $this->actingAs(User::factory()->create())->patch($route, $settings)->assertForbidden();
        expect($this->category->refresh()->useful_life_years)->toBe(4)
            ->and($this->category->replacement_notice_months)->toBe(3);
    });
});

test('asset_replacement_helpers_and_scopes_identify_aged_laptops', function () {
    $company = Company::create(['name' => 'Acme Corp', 'code' => 'ACM']);
    $department = Department::create(['company_id' => $company->id, 'name' => 'Engineering', 'code' => 'ENG']);
    $masterCat = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $laptopCategory = Category::create([
        'master_category_id' => $masterCat->id,
        'name' => 'Notebook/Laptop',
        'code' => 'NB',
        'device_type' => 'laptop',
        'useful_life_years' => 4,
    ]);
    $monitorCategory = Category::create([
        'master_category_id' => $masterCat->id,
        'name' => 'Display Monitor',
        'code' => 'MN',
        'device_type' => 'display',
        'useful_life_years' => 5,
    ]);

    $brand = Brand::create(['name' => 'Dell']);
    $laptopProduct = Product::create([
        'master_category_id' => $masterCat->id,
        'category_id' => $laptopCategory->id,
        'brand_id' => $brand->id,
        'name' => 'Latitude 7420',
        'model' => '7420',
    ]);
    $monitorProduct = Product::create([
        'master_category_id' => $masterCat->id,
        'category_id' => $monitorCategory->id,
        'brand_id' => $brand->id,
        'name' => 'UltraSharp 27',
        'model' => 'U2720Q',
    ]);

    $statusReady = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Ready to Deploy', 'type' => 'deployable']);
    $statusBroken = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Broken', 'type' => 'undeployable']);

    // Aged Laptop: released 4.5 years ago
    $agedLaptop = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'status_id' => $statusReady->id,
        'asset_tag' => 'ACM/NB/210101/001',
        'device_name' => 'ACME-LAPTOP-01',
        'release_date' => Carbon::now()->subYears(4)->subMonths(6),
        'purchase_cost' => 18000000,
    ]);

    // Critical Aged Laptop: released 5.5 years ago and broken
    $criticalLaptop = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'status_id' => $statusBroken->id,
        'asset_tag' => 'ACM/NB/200101/002',
        'device_name' => 'ACME-LAPTOP-02',
        'release_date' => Carbon::now()->subYears(5)->subMonths(6),
        'purchase_cost' => 22000000,
    ]);

    // Fresh Laptop: released 1 year ago
    $freshLaptop = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'status_id' => $statusReady->id,
        'asset_tag' => 'ACM/NB/250101/003',
        'device_name' => 'ACME-LAPTOP-03',
        'release_date' => Carbon::now()->subYear(),
        'purchase_cost' => 20000000,
    ]);

    // Aged Monitor: released 5.5 years ago (threshold is 5 years)
    $agedMonitor = Asset::create([
        'product_id' => $monitorProduct->id,
        'department_id' => $department->id,
        'status_id' => $statusReady->id,
        'asset_tag' => 'ACM/MN/210101/004',
        'device_name' => 'ACME-MONITOR-01',
        'release_date' => Carbon::now()->subYears(5)->subMonths(6),
        'purchase_cost' => 6000000,
    ]);

    // Verify model helpers
    expect($agedLaptop->isDueForReplacement())->toBeTrue();
    expect($agedLaptop->replacement_priority)->toBe('High');
    expect($criticalLaptop->isDueForReplacement())->toBeTrue();
    expect($criticalLaptop->replacement_priority)->toBe('Critical');
    expect($freshLaptop->isDueForReplacement())->toBeFalse();

    // Verify scope with laptopOnly = true
    $laptopsDue = Asset::dueForReplacement(true)->get();
    expect($laptopsDue->contains($agedLaptop))->toBeTrue();
    expect($laptopsDue->contains($criticalLaptop))->toBeTrue();
    expect($laptopsDue->contains($freshLaptop))->toBeFalse();
    expect($laptopsDue->contains($agedMonitor))->toBeFalse();

    // Verify scope with laptopOnly = false
    $allDue = Asset::dueForReplacement(false)->get();
    expect($allDue->contains($agedMonitor))->toBeTrue();
});

test('asset_replacements_planner_page_lists_aged_hardware', function () {
    $company = Company::create(['name' => 'Acme Corp', 'code' => 'ACM']);
    $user = User::factory()->create(['company_id' => $company->id]);
    Role::firstOrCreate(['name' => 'it_admin']);
    $user->assignRole('it_admin');
    $this->actingAs($user);

    $department = Department::create(['company_id' => $company->id, 'name' => 'Engineering', 'code' => 'ENG']);
    $masterCat = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $laptopCategory = Category::create(['master_category_id' => $masterCat->id, 'name' => 'Notebook/Laptop', 'code' => 'NB']);
    $brand = Brand::create(['name' => 'Lenovo']);
    $laptopProduct = Product::create([
        'master_category_id' => $masterCat->id,
        'category_id' => $laptopCategory->id,
        'brand_id' => $brand->id,
        'name' => 'ThinkPad X1',
        'model' => 'X1 Carbon',
    ]);
    $statusReady = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Ready to Deploy', 'type' => 'deployable']);

    $agedAsset = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'status_id' => $statusReady->id,
        'asset_tag' => 'ACM/NB/210101/099',
        'device_name' => 'THINKPAD-REPLACE-01',
        'release_date' => Carbon::now()->subYears(4)->subMonths(8),
        'purchase_cost' => 25000000,
    ]);

    $response = $this->get(route('assets.replacements'));
    $response->assertOk();
    $response->assertSee('Hardware Replacement Planner');
    $response->assertSee('ACM/NB/210101/099');
    $response->assertSee('THINKPAD-REPLACE-01');

    // Test export route
    $exportResponse = $this->get(route('assets.replacements.export', ['type' => 'laptop']));
    $exportResponse->assertOk();
});

test('asset_index_and_show_views_render_replacement_due_badges', function () {
    $company = Company::create(['name' => 'Acme Corp', 'code' => 'ACM']);
    $user = User::factory()->create(['company_id' => $company->id]);
    Role::firstOrCreate(['name' => 'super_admin']);
    $user->assignRole('super_admin');
    $this->actingAs($user);

    $department = Department::create(['company_id' => $company->id, 'name' => 'Engineering', 'code' => 'ENG']);
    $masterCat = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $laptopCategory = Category::create(['master_category_id' => $masterCat->id, 'name' => 'Notebook/Laptop', 'code' => 'NB']);
    $brand = Brand::create(['name' => 'Apple']);
    $laptopProduct = Product::create([
        'master_category_id' => $masterCat->id,
        'category_id' => $laptopCategory->id,
        'brand_id' => $brand->id,
        'name' => 'MacBook Pro 14',
        'model' => 'M1 Pro',
    ]);
    $status = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Deployed', 'type' => 'deployable']);

    $agedAsset = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'status_id' => $status->id,
        'asset_tag' => 'ACM/NB/210101/088',
        'device_name' => 'MACBOOK-AGED',
        'release_date' => Carbon::now()->subYears(4)->subMonths(3),
        'purchase_cost' => 30000000,
    ]);

    $indexResponse = $this->get(route('assets.index'));
    $indexResponse->assertOk();
    $indexResponse->assertSee('Replace');

    $showResponse = $this->get(route('assets.show', $agedAsset));
    $showResponse->assertOk();
    $showResponse->assertSee('Replacement Due');
    $showResponse->assertSee('View Planner');
});

test('category_crud_supports_useful_life_and_device_type', function () {
    $company = Company::create(['name' => 'Acme Corp', 'code' => 'ACM']);
    $user = User::factory()->create(['company_id' => $company->id]);
    Role::firstOrCreate(['name' => 'super_admin']);
    $user->assignRole('super_admin');
    $this->actingAs($user);

    $masterCat = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);

    $response = $this->post(route('categories.store'), [
        'name' => 'MacBook Fleet',
        'code' => 'MBP',
        'master_category_id' => $masterCat->id,
        'device_type' => 'laptop',
        'useful_life_years' => 5,
        'description' => 'High performance creative laptops',
    ]);

    $response->assertRedirect(route('categories.index'));
    $this->assertDatabaseHas('categories', [
        'code' => 'MBP',
        'device_type' => 'laptop',
        'useful_life_years' => 5,
    ]);
});

test('young_broken_or_frequently_repaired_user_assets_are_eligible_and_can_be_swapped', function () {
    $company = Company::create(['name' => 'Acme Corp', 'code' => 'ACM']);
    $department = Department::create(['company_id' => $company->id, 'name' => 'Engineering', 'code' => 'ENG']);
    $location = Location::create(['company_id' => $company->id, 'name' => 'HQ Floor 2']);

    $admin = User::factory()->create(['company_id' => $company->id, 'department_id' => $department->id, 'location_id' => $location->id]);
    $userA = User::factory()->create(['name' => 'User A', 'company_id' => $company->id, 'department_id' => $department->id, 'location_id' => $location->id]);
    Role::firstOrCreate(['name' => 'super_admin']);
    $admin->assignRole('super_admin');
    $this->actingAs($admin);

    $masterCat = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $laptopCategory = Category::create([
        'master_category_id' => $masterCat->id,
        'name' => 'Notebook/Laptop',
        'code' => 'NB',
        'device_type' => 'laptop',
        'useful_life_years' => 4,
    ]);
    $brand = Brand::create(['name' => 'Dell']);
    $laptopProduct = Product::create([
        'master_category_id' => $masterCat->id,
        'category_id' => $laptopCategory->id,
        'brand_id' => $brand->id,
        'name' => 'Vostro 3400',
        'model' => '3400',
    ]);

    $statusReady = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Ready to Deploy', 'type' => 'deployable']);
    $statusDeployed = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Deployed', 'type' => 'deployable']);
    $statusBroken = Status::create(['master_category_id' => $masterCat->id, 'name' => 'Broken', 'type' => 'undeployable']);

    // User A's 3-year-old laptop that is Broken (under 4y threshold!)
    $userABrokenLaptop = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'location_id' => $location->id,
        'status_id' => $statusReady->id,
        'asset_tag' => 'ACM/NB/230101/001',
        'device_name' => 'USERA-LAPTOP',
        'release_date' => Carbon::now()->subYears(3),
        'purchase_cost' => 12000000,
    ]);

    app(AssetService::class)->processCheckout($userABrokenLaptop, $userA, [
        'location_id' => $location->id,
        'department_id' => $department->id,
        'checkout_date' => now()->subYears(2),
    ]);
    $userABrokenLaptop->update(['status_id' => $statusBroken->id]);
    $userABrokenLaptop->refresh();

    // Frequent repairs asset (2.5y old, Deployed, 2 maintenances)
    $frequentRepairLaptop = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'location_id' => $location->id,
        'status_id' => $statusDeployed->id,
        'asset_tag' => 'ACM/NB/240101/002',
        'device_name' => 'FREQUENT-REPAIR',
        'release_date' => Carbon::now()->subYears(2)->subMonths(6),
        'purchase_cost' => 10000000,
    ]);
    AssetMaintenance::create([
        'asset_id' => $frequentRepairLaptop->id,
        'service_provider' => 'Dell Center',
        'start_date' => now()->subMonths(4),
        'completion_date' => now()->subMonths(3),
        'cost' => 3000000,
    ]);
    AssetMaintenance::create([
        'asset_id' => $frequentRepairLaptop->id,
        'service_provider' => 'Dell Center',
        'start_date' => now()->subMonths(1),
        'completion_date' => now()->subDays(20),
        'cost' => 2500000,
    ]);

    // Spare Ready to Deploy unit (1y old, with condition note)
    $spareLaptop = Asset::create([
        'product_id' => $laptopProduct->id,
        'department_id' => $department->id,
        'location_id' => $location->id,
        'status_id' => $statusReady->id,
        'asset_tag' => 'ACM/NB/250101/003',
        'device_name' => 'SPARE-LAPTOP',
        'release_date' => Carbon::now()->subYear(),
        'purchase_cost' => 15000000,
        'notes' => 'case sedikit mengangkat',
    ]);

    // Both young broken and frequent-repair units should be eligible, while healthy 1y spare is not
    $eligibleIds = Asset::eligibleForReplacement()->pluck('id')->all();
    expect($eligibleIds)->toContain($userABrokenLaptop->id);
    expect($eligibleIds)->toContain($frequentRepairLaptop->id);
    expect($eligibleIds)->not->toContain($spareLaptop->id);

    // Evaluation score & reasons
    $evalA = $userABrokenLaptop->replacement_evaluation;
    expect($evalA['tier'])->toBe('Critical');
    expect($evalA['reasons'])->toContain('Broken');
    expect($evalA['needs_user_swap'])->toBeTrue();

    $evalB = $frequentRepairLaptop->replacement_evaluation;
    expect($evalB['reasons'])->toContain('2x Repairs');
    expect($evalB['reasons'])->toContain('Repair Cost 55%');

    // Planner page shows User A in user_needs and troubled tabs
    $plannerResponse = $this->get(route('assets.replacements', ['tab' => 'user_needs']));
    $plannerResponse->assertOk();
    $plannerResponse->assertSee('ACM/NB/230101/001');
    $plannerResponse->assertSee('User A');
    $plannerResponse->assertSee('case sedikit mengangkat');

    // Execute atomic hardware swap for User A
    $swapResponse = $this->post(route('assets.replace', $userABrokenLaptop), [
        'replacement_asset_id' => $spareLaptop->id,
        'checkin_status_id' => $statusBroken->id,
        'replacement_mode' => 'permanent',
        'replacement_date' => now()->format('Y-m-d'),
        'condition_report' => 'Motherboard damaged',
        'notes' => 'Swapped with spare unit',
    ]);

    $swapResponse->assertRedirect();
    $swapResponse->assertSessionHas('success');

    $userABrokenLaptop->refresh();
    $spareLaptop->refresh();

    expect($userABrokenLaptop->isCurrentlyCheckedOut())->toBeFalse();
    expect($userABrokenLaptop->status_id)->toBe($statusBroken->id);
    expect($spareLaptop->isCurrentlyCheckedOut())->toBeTrue();
    expect($spareLaptop->assigned_to_user_id)->toBe($userA->id);
    expect($spareLaptop->status_id)->toBe($statusDeployed->id);
});
