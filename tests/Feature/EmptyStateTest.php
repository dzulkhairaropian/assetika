<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($admin);
});

test('empty lists use contextual illustrations and clear filters without changing page size', function () {
    $this->get(route('licenses.index', ['per_page' => 25, 'sort_by' => 'name']))
        ->assertOk()->assertSee('data-empty-state="records"', false)
        ->assertSee('Import CSV')->assertSee('No licenses yet')->assertSee('Connection lost');
    $this->get(route('licenses.index', ['search' => 'missing', 'per_page' => 25, 'page' => 2]))
        ->assertOk()->assertSee('data-empty-state="search"', false)->assertSee('Clear Filters')
        ->assertSee('href="'.route('licenses.index', ['per_page' => 25]).'"', false)
        ->assertDontSee('No licenses yet');
    $this->get(route('groups.index'))->assertOk()->assertSee('data-empty-state="people"', false);
    $this->get(route('tickets.index'))->assertOk()->assertSee('data-empty-state="activity"', false);
    $this->get(route('projects.index'))->assertOk()->assertSee('No projects yet');
    $this->get(route('sla-policies.index'))->assertOk()->assertSee('No ticket priorities');
    $this->get(route('requestable-assets.catalog'))->assertOk()->assertSee('No hardware categories');
});
