<?php

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($this->admin);
    $this->auditor = Role::create(['name' => 'asset_auditor']);
    $this->staff = Role::create(['name' => 'staff']);
    $this->employee = User::factory()->create(['name' => 'Example Employee', 'is_active' => true]);
    $this->employee->assignRole([$this->auditor, $this->staff]);
});

test('user tabs, role filters and membership links keep the correct accounts', function () {
    $other = User::factory()->create(['name' => 'Other Employee', 'is_active' => false]);
    $other->assignRole($this->staff);
    $params = ['role' => ['staff'], 'tab' => 'inactive', 'search' => 'Employee', 'per_page' => 10];
    $this->get(route('users.index', $params))->assertOk()->assertSee($other->email)->assertDontSee($this->employee->email)
        ->assertViewHas('summary', fn ($counts) => $counts['total'] === 2 && $counts['inactive'] === 1);
    $this->get(route('users.index', ['is_active' => '0']))->assertOk()->assertSee($other->email)->assertDontSee($this->employee->email);
    Role::create(['name' => 'unused']);
    $this->get(route('roles.index', ['tab' => 'assigned', 'sort_by' => 'users_count', 'sort_dir' => 'desc']))
        ->assertOk()->assertSee(route('users.index', ['role' => ['staff']]))->assertDontSee('Unused')
        ->assertViewHas('roles', fn ($roles) => $roles->first()->name === 'staff');
    $this->get(route('roles.index', ['tab' => 'unassigned']))->assertOk()->assertSee('Unused')->assertDontSee('Asset Auditor');
});

test('only authorized administrators can create an account from user management', function () {
    $data = [
        'name' => 'Test Employee',
        'email' => 'new-employee@example.com',
        'roles' => [$this->staff->id],
        'password' => 'correct-password',
        'password_confirmation' => 'correct-password',
    ];

    $this->actingAs($this->employee)->post(route('users.store'), $data)->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => $data['email']]);

    $this->actingAs($this->admin)->post(route('users.store'), $data)
        ->assertRedirect(route('users.index'))->assertSessionHas('success');
    expect(User::where('email', $data['email'])->sole()->hasRole('staff'))->toBeTrue();
});

test('user forms render every selected role and keep them through a profile edit', function () {
    $this->get(route('users.create'))->assertOk()->assertSee('Save &amp; Add Another', false);
    $page = $this->get(route('users.edit', $this->employee))->assertOk();
    $form = new DOMDocument;
    @$form->loadHTML($page->getContent());
    $checked = (new DOMXPath($form))->query('//input[@name="roles[]" and @checked]');
    $ids = collect($checked)->map(fn ($input) => $input->getAttribute('value'))->all();
    expect($ids)->toHaveCount(2);
    $this->put(route('users.update', $this->employee), [
        'name' => 'Updated Employee', 'email' => $this->employee->email, 'roles' => $ids, 'is_active' => '1',
    ])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));
    expect($this->employee->fresh()->hasAllRoles(['staff', 'asset_auditor']))->toBeTrue();
});

test('role form posts permission ids and rejects invalid selections without clearing grants', function () {
    $view = Permission::create(['name' => 'assets.view']);
    $edit = Permission::create(['name' => 'assets.edit']);
    $this->get(route('roles.create'))->assertOk()->assertSee('Find a module');
    $this->post(route('roles.store'), ['name' => 'operator', 'permissions' => [$view->id]])->assertSessionHasNoErrors();
    $role = Role::findByName('operator');
    $page = $this->get(route('roles.edit', $role))->assertOk()->assertSee('Access summary');
    $form = new DOMDocument;
    @$form->loadHTML($page->getContent());
    $checks = (new DOMXPath($form))->query('//input[@name="permissions[]" and @checked]');
    expect($checks)->toHaveCount(1)->and($checks->item(0)->getAttribute('value'))->toBe((string) $view->id);
    $this->put(route('roles.update', $role), ['name' => 'operator', 'permissions' => ['assets.edit']])->assertSessionHasErrors('permissions.0');
    expect($role->fresh()->hasPermissionTo($view))->toBeTrue();
    $this->put(route('roles.update', $role), ['name' => 'operator', 'permissions' => [$edit->id]])->assertSessionHasNoErrors();
    expect($role->fresh()->permissions->modelKeys())->toBe([$edit->id]);
    $this->put(route('roles.update', $role), ['name' => 'operator'])->assertSessionHasNoErrors();
    expect($role->fresh()->permissions)->toBeEmpty();
});

test('only super administrators see role management navigation', function () {
    $this->employee->assignRole(Role::create(['name' => 'it_admin']));
    $this->actingAs($this->employee)->get(route('users.index'))->assertOk()->assertDontSee('aria-label="Users and roles"', false);
    $this->get(route('roles.index'))->assertForbidden();
    $this->get(route('roles.edit', $this->staff))->assertForbidden();
});
