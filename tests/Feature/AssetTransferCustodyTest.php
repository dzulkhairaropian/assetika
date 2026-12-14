<?php

use App\Models\Asset;
use App\Models\AssetTransfer;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('an approved transfer records custody and updates the asset together', function () {
    Role::firstOrCreate(['name' => 'super_admin']);
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('super_admin');
    $this->actingAs($user);

    $fromCompany = Company::create(['name' => 'Original Company', 'code' => 'OC']);
    $toCompany = Company::create(['name' => 'Destination Company', 'code' => 'DC']);
    $fromDepartment = Department::create(['name' => 'Original Department', 'company_id' => $fromCompany->id]);
    $toDepartment = Department::create(['name' => 'Destination Department', 'company_id' => $toCompany->id]);
    $asset = Asset::create(['name' => 'Test Laptop', 'asset_tag' => 'AST-CUSTODY-01', 'department_id' => $fromDepartment->id]);

    $transfer = AssetTransfer::create([
        'asset_id' => $asset->id,
        'from_company_id' => $fromCompany->id,
        'from_department_id' => $fromDepartment->id,
        'to_company_id' => $toCompany->id,
        'to_department_id' => $toDepartment->id,
        'requested_by_user_id' => $user->id,
        'status' => 'pending',
        'reason' => 'Office relocation',
    ]);

    $this->post(route('asset-transfers.approve', $transfer))->assertRedirect();

    expect($asset->fresh()->department_id)->toBe($toDepartment->id);
    $this->assertDatabaseHas('custody_events', [
        'asset_id' => $asset->id,
        'asset_transfer_id' => $transfer->id,
        'actor_user_id' => $user->id,
        'event_type' => 'asset_transferred',
    ]);

    $this->post(route('asset-transfers.approve', $transfer))->assertRedirect();
    expect($asset->custodyEvents()->count())->toBe(1);
});
