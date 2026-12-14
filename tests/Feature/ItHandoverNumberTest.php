<?php

use App\Models\AssetCheckout;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('IT handover and return numbers are persisted and never change on later edits', function () {
    $user = User::factory()->create();
    $assetId = DB::table('assets')->insertGetId(['asset_tag' => 'IT-TEST-001', 'created_at' => now(), 'updated_at' => now()]);

    $checkout = AssetCheckout::create([
        'asset_id' => $assetId,
        'checked_out_by_user_id' => $user->id,
        'checked_out_to_user_id' => $user->id,
        'checked_out_at' => '2026-12-14 10:00:00',
    ]);

    expect($checkout->handover_number)->toBe('HANDOVER-IT/2026/001');
    $checkout->update(['checked_in_at' => '2026-12-15 10:00:00']);
    expect($checkout->return_number)->toBe('RETURN-IT/2026/001');

    $checkout->update(['checkout_notes' => 'Updated after signing', 'checkin_notes' => 'Condition confirmed']);
    expect($checkout->fresh()->handover_number)->toBe('HANDOVER-IT/2026/001')
        ->and($checkout->fresh()->return_number)->toBe('RETURN-IT/2026/001');

    $second = AssetCheckout::create([
        'asset_id' => $assetId,
        'checked_out_by_user_id' => $user->id,
        'checked_out_to_user_id' => $user->id,
        'checked_out_at' => '2026-12-16 10:00:00',
    ]);
    expect($second->handover_number)->toBe('HANDOVER-IT/2026/002');
});

test('historical IT numbers are backfilled in ID order and remain fixed', function () {
    Schema::table('asset_checkouts', function (Blueprint $table) {
        $table->dropUnique('asset_checkouts_handover_number_unique');
        $table->dropUnique('asset_checkouts_return_number_unique');
        $table->dropColumn(['handover_number', 'return_number']);
    });

    $user = User::factory()->create();
    $assetId = DB::table('assets')->insertGetId(['asset_tag' => 'IT-LEGACY-001', 'created_at' => now(), 'updated_at' => now()]);
    $base = ['asset_id' => $assetId, 'checked_out_by_user_id' => $user->id, 'checked_out_to_user_id' => $user->id, 'created_at' => '2026-12-01 08:00:00', 'updated_at' => '2026-12-01 08:00:00'];
    $first = DB::table('asset_checkouts')->insertGetId($base + ['checked_out_at' => '2026-12-01 08:00:00', 'checked_in_at' => '2026-12-05 08:00:00']);
    $second = DB::table('asset_checkouts')->insertGetId($base + ['checked_out_at' => '2026-12-03 08:00:00', 'checked_in_at' => '2026-12-06 08:00:00']);

    $migration = require database_path('migrations/2026_12_14_000003_add_it_handover_numbers_to_asset_checkouts.php');
    $migration->up();

    expect(DB::table('asset_checkouts')->where('id', $first)->value('handover_number'))->toBe('No.001/IT/DB/HD/12/2026')
        ->and(DB::table('asset_checkouts')->where('id', $second)->value('handover_number'))->toBe('No.002/IT/DB/HD/12/2026')
        ->and(DB::table('asset_checkouts')->where('id', $second)->value('return_number'))->toBe('No.002/IT/DB/RT/12/2026');
});
