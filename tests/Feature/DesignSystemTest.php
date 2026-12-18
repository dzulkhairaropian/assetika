<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

test('the design system follows system settings access', function () {
    $url = route('settings.design-system');
    $this->get($url)->assertRedirect();
    $user = User::factory()->create();
    $this->actingAs($user)->get($url)->assertForbidden();
    $user->assignRole(Role::firstOrCreate(['name' => 'group_admin']));
    $this->get($url)->assertForbidden();
});

test('settings administrators can inspect the live components and isolated sample records', function (string $role) {
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => $role]));
    $this->actingAs($admin);
    $this->get(route('settings.index'))->assertOk()->assertSee('Design System Preview');
    $this->get(route('settings.design-system'))->assertOk()
        ->assertSee('Color palette')->assertSee('Typography')->assertSee('Copy brand 500 color');
    $this->get(route('settings.design-system', ['section' => 'components']))->assertOk()
        ->assertSee('Open modal')->assertSee('aria-invalid="true"', false)
        ->assertSee('ui-button-primary')->assertSee('role="alert"', false);
    $this->get(route('settings.design-system', ['section' => 'data', 'page' => 2]))->assertOk()
        ->assertSee('MX Keys Mini')->assertDontSee('ThinkPad T14')->assertSee('name="section" value="data"', false);
    $this->get(route('settings.design-system', ['section' => 'data', 'per_page' => 10]))->assertOk()
        ->assertSee('ThinkPad T14')->assertSee('OptiPlex 7010');
    $this->get(route('settings.design-system', ['section' => 'unlisted']))->assertOk()->assertSee('Typography');
})->with(['it_admin', 'super_admin']);

test('custom badge colors use the accessible theme palette', function () {
    $this->blade('<x-ui.badge color="#fff" variant="solid">Ready</x-ui.badge>')
        ->assertSee('--color-on-brand: #101828')->assertSee('--color-brand-500: #ffffff');
    $this->blade('<x-ui.badge color="#000000;display:none">Ready</x-ui.badge>')
        ->assertDontSee('display:none');
});
