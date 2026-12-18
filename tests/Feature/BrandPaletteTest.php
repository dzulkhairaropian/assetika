<?php

use App\Helpers\AppSetting;
use App\Models\User;
use App\Support\BrandPalette;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

test('the dashboard palette matches the theme and primary labels meet AA contrast', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    preg_match_all('/--color-([\w-]+): (#[a-f0-9]{6});/i', $css, $matches);
    $colors = array_combine($matches[1], $matches[2]);
    expect($colors['brand-500'])->toBe(config('app.brand_color'));

    $luminance = function (string $hex): float {
        [$red, $green, $blue] = array_map(function ($part) {
            $channel = hexdec($part) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    };

    $palettes = [$colors];
    foreach (['#ffffff', '#000000', '#777777', '#ffeb00', '#f96300', '#0f766e', '#008800'] as $hex) {
        $custom = BrandPalette::variables($hex);
        expect($custom['brand-500'])->toBe($hex);
        $palettes[] = $custom + $colors;
    }
    foreach ($palettes as $palette) {
        foreach ([
            ['brand-500', 'on-brand'],
            ['brand-hover', 'on-brand'],
            ['white', 'brand-600'],
            ['brand-50', 'brand-600'],
            ['brand-400', 'gray-800'],
            ['brand-400', 'gray-900'],
        ] as [$first, $second]) {
            $a = $luminance($palette[$first]) + 0.05;
            $b = $luminance($palette[$second]) + 0.05;
            expect(max($a, $b) / min($a, $b))->toBeGreaterThanOrEqual(4.5);
        }
    }
});

describe('system brand color', function () {
    beforeEach(function () {
        $storage = Storage::fake('brand-settings');
        $storage->makeDirectory('app');
        $this->app->useStoragePath($storage->path(''));
        config(['services.ldap.enabled' => false]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
        $this->actingAs($admin);
    });

    test('a new color reaches settings, chart data and sign in without rebuilding assets', function () {
        $this->get(route('settings.index'))->assertOk()->assertSee('Primary Color')->assertSee('Reset to default')
            ->assertSee('form="branding-settings"', false);
        AppSetting::set(['logo_light' => '/images/custom-logo.png', 'company_name' => 'West Office']);
        $this->post(route('settings.update'), ['app_name' => 'Assetika', 'brand_color' => '#0F766E'])
            ->assertSessionHasNoErrors()->assertRedirect(route('settings.index'));

        expect(AppSetting::get('brand_color'))->toBe('#0f766e')
            ->and(AppSetting::get('company_name'))->toBe('West Office')
            ->and(AppSetting::get('logo_light'))->toBe('/images/custom-logo.png');
        $this->get(route('settings.index'))->assertOk()->assertSee('value="#0F766E"', false)
            ->assertSee('--color-brand-500: #0f766e;')->assertSee('--color-on-brand: #ffffff;');
        $this->get(route('finance-dashboard'))->assertOk()
            ->assertSee('--color-brand-500: #0f766e;')
            ->assertSee('data-timeline="bar"', false);
        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('--color-brand-500: #0f766e;');
    });

    test('old settings, invalid colors and reset keep a safe palette', function () {
        expect(AppSetting::get('brand_color'))->toBe('#465fff');
        $this->get(route('settings.index'))->assertOk()->assertSee('TailAdmin Indigo (default)')
            ->assertSee('value="#465FFF"', false)->assertSee('Assetika Orange');
        AppSetting::set(['brand_color' => '#f96300']);
        $this->get(route('settings.index'))->assertOk()->assertSee('--color-brand-500: #f96300;');
        $this->post(route('settings.update'), ['app_name' => 'Assetika'])->assertSessionHasNoErrors();
        foreach (['#abc', 'invalid', '#ffffff; color: red', '', ['#ffffff']] as $color) {
            $this->post(route('settings.update'), ['app_name' => 'Assetika', 'brand_color' => $color])
                ->assertSessionHasErrors('brand_color');
        }
        expect(AppSetting::get('brand_color'))->toBe('#f96300');
        $this->post(route('settings.update'), ['app_name' => 'Assetika', 'brand_color' => config('app.brand_color')])
            ->assertSessionHasNoErrors();
        $this->get(route('settings.index'))->assertOk()->assertSee('value="#465FFF"', false)->assertDontSee('--color-brand-500:');
        AppSetting::set(['brand_color' => '#000000; color: red']);
        expect(AppSetting::get('brand_color'))->toBe(config('app.brand_color'));
    });
});
