<?php

use App\Models\MasterCategory;
use App\Models\Product;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->actingAs($admin);
});

test('list pages use the requested size for the paginator and selector', function (string $route, string $key) {
    $this->get(route($route, ['per_page' => 10]))
        ->assertOk()
        ->assertViewHas($key, fn ($rows) => $rows->perPage() === 10)
        ->assertSee('id="table-page-size" name="per_page"', false)
        ->assertSee('<option value="10" selected>10</option>', false);
})->with([
    ['admin.labels.index', 'items'],
    ['admin.priorities.index', 'items'],
    ['admin.sla-statuses.index', 'items'],
    ['admin.sources.index', 'items'],
    ['admin.ticket-categories.index', 'categories'],
    ['admin.ticket-statuses.index', 'items'],
    ['admin.ticket-types.index', 'items'],
    ['asset-requests.index', 'requests'],
    ['asset-transactions.index', 'transactions'],
    ['asset-transfers.index', 'transfers'],
    ['assets.index', 'assets'],
    ['assets.my-assets', 'assets'],
    ['assets.replacements', 'assets'],
    ['brands.index', 'brands'],
    ['categories.index', 'categories'],
    ['companies.index', 'companies'],
    ['components.index', 'components'],
    ['consumable-requests.index', 'requests'],
    ['consumable-transactions.index', 'transactions'],
    ['consumables.index', 'consumables'],
    ['departments.index', 'departments'],
    ['depreciations.index', 'depreciations'],
    ['ga-assets.index', 'assets'],
    ['ga-categories.index', 'categories'],
    ['ga-subcategories.index', 'subcategories'],
    ['groups.index', 'groups'],
    ['kb.index', 'articles'],
    ['kits.index', 'kits'],
    ['licenses.index', 'licenses'],
    ['locations.index', 'locations'],
    ['maintenance-types.index', 'maintenanceTypes'],
    ['master-categories.index', 'masterCategories'],
    ['operating-systems.index', 'operatingSystems'],
    ['positions.index', 'positions'],
    ['products.index', 'products'],
    ['projects.index', 'projects'],
    ['renewals.index', 'renewals'],
    ['roles.index', 'roles'],
    ['statuses.index', 'statuses'],
    ['stock-counts.index', 'stockCounts'],
    ['tickets.index', 'tickets'],
    ['users.index', 'users'],
    ['vendors.index', 'vendors'],
]);

test('size changes retain filters and reset the page when submitted', function () {
    $master = MasterCategory::firstOrCreate(['name' => 'IT Consumable']);
    foreach (range(1, 14) as $n) {
        Product::create(['name' => 'Black & white '.$n, 'master_category_id' => $master->id]);
    }

    $params = ['search' => 'Black & white', 'sort_by' => 'name', 'page' => 2, 'per_page' => 10];
    $response = $this->get(route('products.index', $params))->assertOk()
        ->assertViewHas('products', fn ($rows) => $rows->count() === 4 && $rows->total() === 14);
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    $form = $xpath->query('//select[@id="table-page-size"]/ancestor::form')->item(0);
    $inputs = [];
    foreach ($xpath->query('.//input', $form) as $field) {
        $inputs[$field->getAttribute('name')] = $field->getAttribute('value');
    }
    expect($inputs)->toHaveKey('search', $params['search'])->toHaveKey('sort_by', 'name')->not->toHaveKey('page');
    $this->get($form->getAttribute('action').'?'.http_build_query($inputs + ['per_page' => 25]))
        ->assertOk()->assertViewHas('products', fn ($rows) => $rows->count() === 14 && $rows->currentPage() === 1 && $rows->perPage() === 25);
});
