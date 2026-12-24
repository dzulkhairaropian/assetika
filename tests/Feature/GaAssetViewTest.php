<?php

use App\Models\GaAsset;
use App\Models\GaAssetCategory;
use App\Models\GaAssetVehicle;
use App\Models\User;
use App\Support\HandoverLanguage;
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

test('GA asset forms save asset and vehicle details', function () {
    Role::firstOrCreate(['name' => 'ga_admin']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('ga_admin');
    $this->actingAs($user);

    $category = new GaAssetCategory;
    $category->name = 'Vehicles';
    $category->code_prefix = 'VEH';
    $category->save();

    $this->get(route('ga-assets.create'))->assertOk()->assertSee('Asset details');

    $data = [
        'asset_code' => 'GA-FORM-01',
        'inventory_number' => 'INV-FORM-01',
        'name' => 'Service Van',
        'qty' => 1,
        'category_id' => $category->id,
        'status' => 'Available',
        'acquisition_source' => 'Pembelian',
        'purchase_date' => today()->format('Y-m-d'),
        'purchase_price' => 125000,
        'vehicle' => ['license_plate' => 'B 9876 YY', 'stnk_number' => 'STNK-9876'],
    ];

    $this->post(route('ga-assets.store'), $data)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('ga-assets.index'));

    $asset = GaAsset::where('asset_code', 'GA-FORM-01')->firstOrFail();
    expect($asset->inventory_number)->toBe('INV-FORM-01');
    expect($asset->vehicle?->license_plate)->toBe('B 9876 YY');
    expect($asset->vehicle?->stnk_number)->toBe('STNK-9876');

    $this->get(route('ga-assets.edit', $asset))->assertOk()->assertSee('Update GA Asset');
    $this->put(route('ga-assets.update', $asset), array_replace($data, [
        'name' => 'Updated Service Van',
        'vehicle' => ['license_plate' => 'B 9876 ZZ', 'stnk_number' => 'STNK-9876'],
    ]))->assertSessionHasNoErrors()->assertRedirect(route('ga-assets.index'));

    expect($asset->fresh()->name)->toBe('Updated Service Van');
    expect($asset->fresh()->vehicle?->license_plate)->toBe('B 9876 ZZ');
});

test('GA handovers and returns offer two languages and retain their own notes', function () {
    $admin = User::factory()->create(['name' => 'GA Officer']);
    $admin->assignRole(Role::firstOrCreate(['name' => 'ga_admin']));
    $this->actingAs($admin);
    $category = new GaAssetCategory;
    $category->name = 'Office';
    $category->code_prefix = 'OFF';
    $category->save();
    $asset = GaAsset::create([
        'asset_code' => 'GA-OFF-01', 'name' => 'Cabinet', 'category_id' => $category->id,
        'qty' => 1, 'purchase_date' => '2026-01-01', 'purchase_price' => 100000, 'status' => 'Available',
    ]);
    $this->post(route('ga-assets.checkout', $asset), [
        'user_id' => User::factory()->create()->id, 'assigned_at' => '2026-12-10', 'notes' => 'With keys',
    ])->assertSessionHasNoErrors();
    $assignment = $asset->assignments()->sole();
    $url = route('ga-assets.bast', [$asset, $assignment]);
    $this->get($url.'?document=return')->assertNotFound();
    $this->get($url.'?lang=unsupported')->assertStatus(422);
    $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->post(route('ga-assets.checkin', $asset), [
        'returned_at' => '2026-12-17', 'status' => 'Available', 'condition_on_return' => 'Fair', 'notes' => 'Keys returned',
    ])->assertSessionHasNoErrors();
    $assignment->refresh();
    $this->get(route('ga-assets.show', $asset))->assertOk()
        ->assertSee('Return PDF')->assertSee('document=return&amp;lang=id', false);
    $language = HandoverLanguage::Indonesian;
    $data = compact('asset', 'assignment', 'language');
    expect(view('pdf.ga_bast', $data)->render())->toContain('SERAH TERIMA ASET', 'Kamis, 10 Desember 2026', 'With keys')
        ->not->toContain('Keys returned');
    expect(view('pdf.ga_bast_checkin', $data)->render())->toContain(
        'BERITA ACARA PENGEMBALIAN', $assignment->handover_number, '17 Desember 2026', 'Keys returned', 'GA Officer', 'Cukup baik'
    );
    foreach (['handover', 'return'] as $kind) {
        $pdf = $this->get($url.'?document='.$kind.'&lang=id')->assertOk()->assertHeader('content-type', 'application/pdf');
        expect($pdf->headers->get('content-disposition'))->toContain('-ID.pdf');
    }
});
