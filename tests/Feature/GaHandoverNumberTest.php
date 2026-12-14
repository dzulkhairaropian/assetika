<?php

use App\Models\GaAssetAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('new GA handovers keep their number after reload', function () {
    $categoryId = DB::table('ga_asset_categories')->insertGetId([
        'name' => 'Equipment', 'code_prefix' => 'EQ', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $assetId = DB::table('ga_assets')->insertGetId([
        'category_id' => $categoryId, 'name' => 'Projector', 'asset_code' => 'GA-001',
        'purchase_date' => '2026-12-01', 'purchase_price' => 100,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $user = User::factory()->create();

    $assignment = GaAssetAssignment::create([
        'asset_id' => $assetId, 'user_id' => $user->id, 'assigned_at' => '2026-12-14 10:00:00',
    ]);

    expect($assignment->handover_number)->toBe('HANDOVER-GA/202612/'.str_pad((string) $assignment->id, 4, '0', STR_PAD_LEFT))
        ->and($assignment->fresh()->handover_number)->toBe($assignment->handover_number);

    $html = view('pdf.ga_bast', ['asset' => $assignment->asset, 'assignment' => $assignment->fresh()])->render();
    expect($html)->toContain('ASSET HANDOVER')->toContain($assignment->handover_number);
});
