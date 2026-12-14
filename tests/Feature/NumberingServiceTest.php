<?php

use App\Services\NumberingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('ticket numbers continue beyond existing rows and advance without reuse', function () {
    DB::table('tickets')->insert([
        ['request_id' => 'REQ-261214-001'],
        ['request_id' => 'REQ-261214-004'],
    ]);

    $numbering = app(NumberingService::class);

    expect($numbering->next('ticket', 'REQ-261214-', 'tickets', 'request_id', 'REQ-261214-'))->toBe('REQ-261214-005')
        ->and($numbering->next('ticket', 'REQ-261214-', 'tickets', 'request_id', 'REQ-261214-'))->toBe('REQ-261214-006')
        ->and($numbering->next('ticket', 'REQ-261215-', 'tickets', 'request_id', 'REQ-261215-'))->toBe('REQ-261215-001');
});

test('asset tags keep one annual sequence across different days', function () {
    DB::table('assets')->insert([
        ['asset_tag' => 'DB/NB/261201/002'],
        ['asset_tag' => 'DB/NB/261210/007'],
    ]);

    $numbering = app(NumberingService::class);
    expect($numbering->next('asset_tag', 'DB/NB/26', 'assets', 'asset_tag', 'DB/NB/261214/', 'DB/NB/26'))
        ->toBe('DB/NB/261214/008');
});
