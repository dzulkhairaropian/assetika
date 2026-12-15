<?php

use App\Enums\ConsumableRequestStatus;
use App\Models\AssetRequest;
use App\Models\Category;
use App\Models\ConsumableRequest;
use App\Models\License;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('request queues show users only their own requests and reserve processing for staff', function () {
    Role::firstOrCreate(['name' => 'it_admin']);
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('it_admin');
    $requester = User::factory()->create(['is_active' => true]);
    $other = User::factory()->create(['is_active' => true]);

    foreach ([$requester, $other] as $index => $user) {
        AssetRequest::create([
            'user_id' => $user->id,
            'requestable_type' => Category::class,
            'requestable_id' => 100 + $index,
            'status' => 'pending',
            'notes' => $index === 0 ? 'Requester asset need' : 'Other user asset need',
        ]);
        ConsumableRequest::create([
            'request_number' => 'CR-TEST-'.$index,
            'requester_id' => $user->id,
            'status' => ConsumableRequestStatus::PENDING,
        ]);
    }

    $this->actingAs($requester);
    License::create(['name' => 'Office Suite', 'product_key' => 'PRIVATE-LICENSE-KEY', 'seats' => 2]);
    $this->get(route('requestable-assets.catalog'))
        ->assertOk()
        ->assertSee('Office Suite')
        ->assertDontSee('PRIVATE-LICENSE-KEY');
    $this->post(route('asset-requests.store'), [
        'requestable_type' => 'category',
        'requestable_id' => 999999,
    ])->assertSessionHasErrors('requestable_id');
    $this->get(route('asset-requests.index'))
        ->assertOk()
        ->assertViewHas('requests', fn ($requests) => $requests->total() === 1)
        ->assertDontSee('Other user asset need')
        ->assertDontSee('name="action"', false);
    $this->get(route('asset-requests.index', ['search' => 'Requester asset need']))
        ->assertOk()
        ->assertViewHas('requests', fn ($requests) => $requests->total() === 1);
    $this->get(route('consumable-requests.index'))
        ->assertOk()
        ->assertViewHas('requests', fn ($requests) => $requests->total() === 1)
        ->assertDontSee('CR-TEST-1')
        ->assertDontSee('name="action"', false);

    $this->actingAs($staff);
    $this->get(route('asset-requests.index'))
        ->assertOk()
        ->assertViewHas('requests', fn ($requests) => $requests->total() === 2)
        ->assertSee('name="action"', false);
    $this->get(route('consumable-requests.index', ['status' => 'pending', 'per_page' => 10]))
        ->assertOk()
        ->assertViewHas('requests', fn ($requests) => $requests->total() === 2 && $requests->perPage() === 10)
        ->assertSee('name="action"', false);
});
