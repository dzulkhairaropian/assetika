<?php

use App\Models\GaAsset;
use App\Models\GaAssetCategory;
use App\Models\GaAssetVehicle;
use App\Models\User;

test('the three dashboard views render without invented GA figures', function () {
    $this->actingAs(User::factory()->create(['is_active' => true]));

    $this->get(route('ticket-dashboard'))->assertOk()->assertSee('Support Operations');
    $this->get(route('finance-dashboard'))->assertOk()->assertSee('Financial & Capital Valuation', false);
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
        ->assertViewHas('upcomingVehicleTaxes', 1);
});
