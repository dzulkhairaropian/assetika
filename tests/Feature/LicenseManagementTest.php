<?php

use App\Models\License;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'it_admin']);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('it_admin');
    $this->actingAs($admin);
});

test('licenses receive searchable unique tags', function () {
    $first = License::create(['name' => 'Office Suite', 'seats' => 2]);
    $second = License::create(['name' => 'Design Suite', 'seats' => 1]);

    expect($first->license_tag)->toMatch('/^LIC-\d{3,}$/')
        ->and($second->license_tag)->not->toBe($first->license_tag);

    $this->get(route('licenses.index', ['search' => $first->license_tag]))
        ->assertOk()
        ->assertSee($first->license_tag)
        ->assertDontSee($second->license_tag);

    $this->post(route('licenses.store'), [
        'license_tag' => $first->license_tag,
        'name' => 'Duplicate tag',
        'seats' => 1,
    ])->assertSessionHasErrors('license_tag');
});

test('assigned seats cannot exceed a reduced license capacity', function () {
    $license = License::create(['name' => 'Office Suite', 'seats' => 2]);
    foreach (User::factory()->count(2)->create() as $recipient) {
        $this->post(route('licenses.checkout', $license), [
            'assigned_to_type' => 'user',
            'assigned_to_id' => $recipient->id,
        ])->assertSessionHasNoErrors();
    }

    $this->put(route('licenses.update', $license), [
        'license_tag' => $license->license_tag,
        'name' => $license->name,
        'seats' => 1,
    ])->assertSessionHasErrors('seats');

    expect($license->fresh()->seats)->toBe(2);
});

test('an expired license cannot allocate a seat', function () {
    $license = License::create([
        'name' => 'Expired Suite',
        'seats' => 1,
        'expiration_date' => today()->subDay(),
    ]);

    $this->post(route('licenses.checkout', $license), [
        'assigned_to_type' => 'user',
        'assigned_to_id' => User::factory()->create()->id,
    ])->assertSessionHas('error', 'Expired licenses cannot be assigned.');

    expect($license->seats()->count())->toBe(0);
});

test('expired licenses cannot be requested through a direct submission', function () {
    $license = License::create([
        'name' => 'Expired Suite',
        'seats' => 1,
        'expiration_date' => today()->subDay(),
    ]);

    $this->post(route('asset-requests.store'), [
        'requestable_type' => 'license',
        'requestable_id' => $license->id,
        'qty' => 1,
    ])->assertSessionHasErrors('requestable_id');
});
