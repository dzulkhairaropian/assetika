<?php

use App\Models\Company;
use App\Models\License;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'it_admin']);
    $company = Company::create(['name' => 'Diastika', 'code' => 'DB']);
    $admin = User::factory()->create(['is_active' => true, 'company_id' => $company->id]);
    $admin->assignRole('it_admin');
    $this->actingAs($admin);
});

test('licenses receive searchable unique tags', function () {
    $first = License::create(['name' => 'Office Suite', 'seats' => 2]);
    $second = License::create(['name' => 'Design Suite', 'seats' => 1]);

    expect($first->license_tag)->toMatch('/^DB\/LIC\/\d{6}\/\d{3,}$/')
        ->and($first->license_tag)->toStartWith('DB/LIC/'.today()->format('ymd').'/')
        ->and($second->license_tag)->not->toBe($first->license_tag);

    $this->get(route('licenses.index', ['search' => $first->license_tag]))
        ->assertOk()
        ->assertSee($first->license_tag)
        ->assertDontSee($second->license_tag);

    $this->post(route('licenses.store'), [
        'license_tag' => $first->license_tag,
        'company_id' => $first->company_id,
        'name' => 'Duplicate tag',
        'seats' => 1,
    ])->assertSessionHasErrors('license_tag');
});

test('license forms and inventory expose the appropriate actions for each seat state', function () {
    $this->get(route('licenses.create'))->assertOk()->assertSee('Save & Add Another', false);
    $license = License::create(['name' => 'Suite', 'seats' => 1, 'license_email' => 'suite@example.org', 'manufacturer' => 'Acme']);
    $this->get(route('licenses.edit', $license))->assertOk()->assertSee($license->license_tag)->assertDontSee('name="create_another"', false);

    $url = route('licenses.index', ['manufacturer' => 'Acme', 'search' => 'suite@example.org']);
    $detail = route('licenses.show', $license);
    $this->get($url)->assertOk()->assertSee($detail.'#assign-seat')->assertDontSee($detail.'#active-seats');
    $this->post(route('licenses.checkout', $license), ['assigned_to_type' => 'user', 'assigned_to_id' => auth()->id()])
        ->assertSessionHas('success');
    $this->get($url)->assertOk()->assertDontSee($detail.'#assign-seat')->assertSee($detail.'#active-seats')->assertSee($detail.'#history');
});

test('license counts respect the active filters and both renewal boundaries', function () {
    $this->travelTo(today()->setTime(10, 0));
    $company = auth()->user()->company_id;
    $other = Company::create(['name' => 'Second Company', 'code' => 'SC']);
    foreach ([-1, 0, 30, 31, null] as $i => $days) {
        License::create([
            'name' => 'Office '.$i, 'company_id' => $company, 'seats' => 3,
            'manufacturer' => $i % 2 ? 'Acme' : 'Example',
            'expiration_date' => $days === null ? null : today()->addDays($days),
        ]);
    }
    $base = ['company_id' => $company, 'name' => 'Office', 'seats' => 1, 'manufacturer' => 'Acme', 'expiration_date' => today()];
    License::create(['company_id' => $other->id] + $base);
    License::create(['name' => 'Designer'] + $base);
    License::create(['manufacturer' => 'Other'] + $base);

    $filters = [
        'tab' => 'expiring', 'company_id' => [$company], 'manufacturer' => ['Acme', 'Example'],
        'created_from' => today()->toDateString(), 'created_to' => today()->toDateString(),
        'search' => 'Office', 'per_page' => 10, 'sort_by' => 'expiration_date', 'sort_dir' => 'asc',
    ];
    $this->get(route('licenses.index', $filters))->assertOk()
        ->assertViewHas('summary', ['total' => 5, 'today' => 5, 'expiring' => 2, 'expired' => 1])
        ->assertViewHas('licenses', fn ($rows) => $rows->pluck('name')->all() === ['Office 1', 'Office 2'])
        ->assertSee('Due today')->assertSee('30 days left')
        ->assertSee('data-label="Seats"', false)->assertSee('aria-label="Sort records"', false);
    $this->get(route('licenses.index', ['created_to' => today()->subDay()->toDateString()]))
        ->assertOk()->assertSee('No matching results')->assertDontSee('aria-label="Sort records"', false);
});

test('partial seats allow both actions and expired assignments can still be checked in', function () {
    $license = License::create(['name' => 'Test Suite', 'seats' => 2, 'expiration_date' => today()]);
    $license->seats()->create(['assigned_to_type' => User::class, 'assigned_to_id' => auth()->id(), 'checked_out_at' => now()]);
    $url = route('licenses.show', $license);
    $this->get(route('licenses.index'))->assertOk()
        ->assertSee('1 available')->assertSee($url.'#assign-seat')->assertSee($url.'#active-seats');

    $license->update(['expiration_date' => today()->subDay()]);
    $this->get(route('licenses.index'))->assertOk()
        ->assertSee('1 unused')->assertDontSee($url.'#assign-seat')->assertSee($url.'#active-seats');
});

test('changing the owning company regenerates an automatic license tag', function () {
    $license = License::create([
        'name' => 'Office Suite',
        'company_id' => Company::where('code', 'DB')->value('id'),
        'purchase_date' => '2026-12-15',
        'seats' => 1,
    ]);
    $other = Company::create(['name' => 'Other Company', 'code' => 'OC']);

    expect($license->license_tag)->toBe('DB/LIC/261215/001');

    $license->update(['company_id' => $other->id]);

    expect($license->fresh()->license_tag)->toBe('OC/LIC/261215/001');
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
        'company_id' => $license->company_id,
        'name' => $license->name,
        'seats' => 1,
    ])->assertSessionHasErrors('seats');

    expect($license->fresh()->seats)->toBe(2);
});

test('license detail supports checkout and keeps check-in history', function () {
    $license = License::create(['name' => 'Office Suite', 'seats' => 1]);
    $recipient = User::factory()->create(['name' => 'Seat Holder']);

    $this->get(route('licenses.show', $license))
        ->assertOk()
        ->assertSee('Check Out Seat')
        ->assertSee('No active checkouts');

    $this->post(route('licenses.checkout', $license), [
        'assigned_to_type' => 'user',
        'assigned_to_id' => $recipient->id,
        'notes' => 'Primary account',
    ])->assertSessionHas('success');

    $seat = $license->activeSeats()->firstOrFail();
    expect($license->fresh()->availableSeats())->toBe(0);

    $this->get(route('licenses.show', $license))
        ->assertOk()
        ->assertSee('Seat Holder')
        ->assertSee('Primary account')
        ->assertSee('Check In');

    $this->post(route('licenses.checkin', ['license' => $license, 'seat' => $seat]))
        ->assertSessionHas('success');

    expect($seat->fresh()->checked_in_at)->not->toBeNull()
        ->and($license->fresh()->availableSeats())->toBe(1);

    $this->get(route('licenses.show', $license))
        ->assertOk()
        ->assertSee('Check-in History (1)')
        ->assertSee('Seat Holder');

    $this->post(route('licenses.checkin', ['license' => $license, 'seat' => $seat]))->assertNotFound();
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

test('license keys are disclosed individually to authorized staff and stay hidden on forms', function () {
    $license = License::create(['name' => 'Test Suite', 'seats' => 1, 'product_key' => 'SAMPLE-PRIVATE-0001']);
    $other = License::create(['name' => 'Other Suite', 'seats' => 1, 'product_key' => 'SAMPLE-PRIVATE-0002']);
    $url = route('licenses.product-key', $license);
    $this->get(route('licenses.index'))->assertOk()
        ->assertViewHas('licenses', fn ($rows) => $rows->every(
            fn ($row) => $row->has_product_key && ! array_key_exists('product_key', $row->getAttributes())
        ));

    foreach ([route('licenses.index'), route('licenses.show', $license)] as $page) {
        $this->get($page)->assertOk()->assertSee($url)->assertSee('Show product key')
            ->assertDontSee($license->product_key)->assertDontSee($other->product_key);
    }
    foreach ([route('licenses.create'), route('licenses.edit', $license)] as $page) {
        $this->get($page)->assertOk()->assertSee('id="product_key" type="password"', false);
    }
    $this->getJson($url)->assertOk()->assertExactJson(['product_key' => $license->product_key])
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
});

test('CSV license previews mask key columns independently and keep normal fields readable', function () {
    $file = UploadedFile::fake()->createWithContent('license.csv', "License Name,License Key,product_key\nTest software,ABC-123,XYZ-456\n");
    $response = $this->post(route('import.preview'), ['type' => 'licenses', 'file' => $file])
        ->assertOk()->assertSee('Test software')->assertSee('Show product key');
    expect(substr_count($response->getContent(), 'aria-label="Hidden product key"'))->toBe(2);
});
