<?php

use App\Models\Asset;
use App\Models\Location;
use App\Models\Status;
use App\Models\StockCount;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($this->admin);
    $this->site = Location::create(['name' => 'West Office']);
    $this->details = ['name' => 'Quarterly audit', 'location_id' => $this->site->id, 'start_date' => today()->toDateString()];
    $this->audit = StockCount::create($this->details + ['created_by_user_id' => $this->admin->id])->refresh();
    $this->asset = fn ($tag, $data = []) => Asset::create($data + [
        'asset_tag' => $tag,
        'location_id' => $this->site->id,
        'device_name' => 'Test device',
    ]);
});

test('audit creation, editing and tab counts respect search and page size', function () {
    $this->get(route('stock-counts.create'))->assertOk()->assertSee('West Office');
    $this->post(route('stock-counts.store'), ['name' => 'Other audit'] + $this->details)->assertSessionHasNoErrors()->assertRedirect();
    $audit = StockCount::where('name', 'Other audit')->firstOrFail();
    $this->get(route('stock-counts.edit', $audit))->assertOk()->assertSee('Other audit');
    $this->put(route('stock-counts.update', $audit), ['name' => 'Monthly audit', 'location_id' => null] + $this->details)
        ->assertRedirect(route('stock-counts.show', $audit));
    expect($audit->refresh()->location_id)->toBeNull();
    $audit->forceFill(['created_at' => today()->subDay()])->save();
    $this->get(route('stock-counts.index', ['tab' => 'today', 'search' => 'audit', 'per_page' => 10]))
        ->assertOk()->assertSee('Quarterly audit')->assertDontSee('Monthly audit')
        ->assertViewHas('summary', fn ($counts) => $counts['today'] === 1 && $counts['draft'] == 2)
        ->assertViewHas('stockCounts', fn ($rows) => $rows->perPage() === 10);
    $this->get(route('stock-counts.index', ['tab' => 'draft', 'search' => 'West Office']))
        ->assertOk()->assertSee('Quarterly audit')->assertDontSee('Monthly audit');
});

test('asset choices and writes enforce the audit location and reject duplicate or stale selections', function () {
    $local = ($this->asset)('WEST-01', ['status_id' => Status::firstOrCreate(['name' => 'Maintenance'])->id]);
    $other = Location::create(['name' => 'East Office']);
    $remote = ($this->asset)('EAST-01', ['location_id' => $other->id]);
    $select = route('stock-counts.add-assets', $this->audit);
    $submit = route('stock-counts.process-add-assets', $this->audit);
    $this->get($select.'?per_page=10&search=WEST')->assertOk()->assertSee('WEST-01')->assertSee('Maintenance')
        ->assertViewHas('assets', fn ($assets) => $assets->perPage() === 10);
    $this->get($select)->assertDontSee('EAST-01');
    $this->post($submit, ['asset_ids' => [$local->id, $remote->id]])->assertSessionHasErrors('asset_ids');
    $this->post($submit, ['asset_ids' => [$local->id, $local->id]])->assertSessionHasErrors('asset_ids.0');
    expect($this->audit->items()->count())->toBe(0);
    $this->post($submit, ['asset_ids' => [$local->id]])->assertSessionHasNoErrors();
    expect($this->audit->refresh()->status)->toBe('in_progress')
        ->and($this->audit->items()->sole()->expected_status)->toBe('maintenance');
    $this->get($select)->assertOk()->assertDontSee('WEST-01');
    $this->post($submit, ['asset_ids' => [$local->id]])->assertSessionHasErrors('asset_ids');
    $this->put(route('stock-counts.update', $this->audit), ['location_id' => $other->id] + $this->details)->assertSessionHasErrors('location_id');
    expect($this->audit->items()->count())->toBe(1);
});

test('verification tracks notes, exceptions and progress then locks the completed audit', function () {
    $first = ($this->asset)('TEST-01');
    $second = ($this->asset)('TEST-02', ['assigned_to_user_id' => $this->admin->id]);
    $audit = $this->audit;
    $show = route('stock-counts.show', $audit);
    $add = route('stock-counts.process-add-assets', $audit);
    $this->post(route('stock-counts.complete', $audit))->assertSessionHasErrors('audit');
    $this->post($add, ['asset_ids' => [$first->id, $second->id]])->assertSessionHasNoErrors();
    $this->post(route('stock-counts.complete', $audit))->assertSessionHasErrors('audit');
    $verify = route('stock-counts.items.verify', [$audit, $audit->items()->where('asset_id', $first->id)->first()]);
    $last = $audit->items()->where('asset_id', $second->id)->first();
    expect($last->expected_status)->toBe('checked_out');
    $this->get($show)->assertOk()->assertSee('TEST-01')->assertSee('TEST-02')
        ->assertViewHas('counts', fn ($counts) => $counts->get('') == 2);
    $this->post($verify, ['found_status' => 'unknown'])->assertSessionHasErrors('found_status');
    $this->post($verify, ['found_status' => 'missing', 'notes' => 'Check the storage cabinet'])->assertSessionHasNoErrors();
    $this->get($show.'?result=pending&per_page=10')->assertOk()->assertSee('TEST-02')->assertDontSee('TEST-01')
        ->assertSee('Save & Complete Audit')->assertViewHas('items', fn ($items) => $items->perPage() === 10);
    $this->get($show.'?result=missing&search=TEST-01')->assertOk()->assertSee('Check the storage cabinet')
        ->assertViewHas('stockCount', fn ($audit) => $audit->verified_count == 1 && $audit->flagged_count == 1 && $audit->items_count == 2);
    $this->post($verify, ['found_status' => 'transferred', 'notes' => 'Moved to East Office'])->assertSessionHasNoErrors();
    $this->post(route('stock-counts.items.verify', [$audit, $last]), ['found_status' => 'found'])->assertSessionHasNoErrors();
    expect($audit->refresh()->isComplete())->toBeTrue()
        ->and($audit->end_date->isToday())->toBeTrue()
        ->and($last->refresh()->verified_by_user_id)->toEqual($this->admin->id);
    $this->get($show)->assertOk()->assertSee('Audit Results')->assertSee('Moved to East Office')->assertDontSee('Save Result');
    $this->get(route('stock-counts.edit', $audit))->assertRedirect($show);
    $this->get(route('stock-counts.add-assets', $audit))->assertRedirect($show);
    $this->post($add, ['asset_ids' => [$first->id]])->assertSessionHasErrors('audit');
    $this->put(route('stock-counts.update', $audit), $this->details)->assertSessionHasErrors('audit');
    $this->post($verify, ['found_status' => 'damaged'])->assertSessionHasErrors('audit');
    $this->get(route('stock-counts.index', ['tab' => 'completed']))->assertOk()->assertSee('Quarterly audit');
});

test('verification belongs to its parent audit and pagination recovers after the last pending row on a page', function () {
    $other = StockCount::create($this->details + ['created_by_user_id' => $this->admin->id]);
    foreach (range(1, 11) as $number) {
        $row = $this->audit->items()->create(['asset_id' => ($this->asset)("TEST-$number")->id]);
    }
    $this->post(route('stock-counts.items.verify', [$other, $row]), ['found_status' => 'found'])->assertNotFound();
    $url = route('stock-counts.show', $this->audit).'?result=pending&per_page=10&page=2';
    $this->get($url)->assertOk()->assertSee('TEST-11');
    $this->post(route('stock-counts.items.verify', [$this->audit, $row]), ['found_status' => 'damaged'])->assertSessionHasNoErrors();
    $this->followingRedirects()->get($url)->assertOk()->assertSee('TEST-1')->assertDontSee('TEST-11');
});
