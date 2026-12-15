<?php

use App\Models\GaAsset;
use App\Models\GaAssetCategory;
use App\Models\GaAssetVehicle;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('GA asset list searches vehicle plates and only flags upcoming warranties', function () {
    Role::firstOrCreate(['name' => 'ga_admin']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('ga_admin');
    $this->actingAs($user);

    $category = new GaAssetCategory;
    $category->name = 'Vehicles';
    $category->code_prefix = 'VEH';
    $category->save();

    $asset = GaAsset::create([
        'asset_code' => 'GA-VEH-01',
        'inventory_number' => 'INV-001',
        'name' => 'Delivery Van',
        'category_id' => $category->id,
        'purchase_date' => today(),
        'purchase_price' => 100000,
        'qty' => 1,
        'status' => 'Available',
        'warranty_expiry_date' => today()->addDays(7),
    ]);
    GaAsset::create([
        'asset_code' => 'GA-VEH-02',
        'name' => 'Old Van',
        'category_id' => $category->id,
        'purchase_date' => today()->subYear(),
        'purchase_price' => 100000,
        'qty' => 1,
        'status' => 'Available',
        'warranty_expiry_date' => today()->subDays(7),
    ]);
    GaAsset::create([
        'asset_code' => 'GA-VEH-03',
        'name' => 'Warranty Due Today',
        'category_id' => $category->id,
        'purchase_date' => today()->subYear(),
        'purchase_price' => 100000,
        'qty' => 1,
        'status' => 'Available',
        'warranty_expiry_date' => today(),
    ]);
    GaAssetVehicle::create([
        'asset_id' => $asset->id,
        'license_plate' => 'B 1234 XX',
        'stnk_number' => 'STNK-001',
        'tax_due_date' => today()->addDays(7),
    ]);
    expect($asset->fresh()->inventory_number)->toBe('INV-001');
    expect($asset->vehicle->stnk_number)->toBe('STNK-001');

    $this->get(route('ga-assets.index', ['search' => 'B 1234 XX', 'per_page' => 10]))
        ->assertOk()
        ->assertViewHas('assets', fn ($assets) => $assets->perPage() === 10 && $assets->total() === 1)
        ->assertSee('GA-VEH-01')
        ->assertDontSee('GA-VEH-02');

    $this->get(route('ga-assets.index', ['filter' => 'warranty_expiring']))
        ->assertOk()
        ->assertViewHas('warrantyExpiringCount', 2)
        ->assertViewHas('assets', fn ($assets) => $assets->total() === 2);

    $this->get(route('ga-assets.show', $asset))
        ->assertOk()
        ->assertSee('B 1234 XX')
        ->assertSee('Vehicle Tax Due')
        ->assertSee('Renew Vehicle Tax');
});
