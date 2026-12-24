<?php

use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\Category;
use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use App\Models\MasterCategory;
use App\Models\Priority;
use App\Models\Product;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketStatus;
use App\Models\TicketType;
use App\Models\User;
use App\Models\Vendor;
use App\Services\BastService;
use App\Support\HandoverLanguage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->company = Company::create(['name' => 'Acme Corp', 'code' => 'ACM']);
    $this->dept = Department::create(['company_id' => $this->company->id, 'name' => 'IT', 'code' => 'IT']);
    $this->location = Location::create(['company_id' => $this->company->id, 'name' => 'HQ']);

    Role::firstOrCreate(['name' => 'super_admin']);
    $this->admin = User::factory()->create(['company_id' => $this->company->id, 'department_id' => $this->dept->id, 'location_id' => $this->location->id]);
    $this->admin->assignRole('super_admin');
    $this->actingAs($this->admin);

    $this->master = MasterCategory::firstOrCreate(['name' => 'IT Asset', 'code' => 'IT']);
    $cat = Category::create(['master_category_id' => $this->master->id, 'name' => 'Notebook', 'code' => 'NB']);
    $this->product = Product::create(['master_category_id' => $this->master->id, 'category_id' => $cat->id, 'name' => 'ThinkPad T14']);

    $this->statusReady = Status::create(['master_category_id' => $this->master->id, 'name' => 'Ready to Deploy', 'type' => 'deployable']);
    $this->statusDeployed = Status::create(['master_category_id' => $this->master->id, 'name' => 'Deployed', 'type' => 'deployable']);
    $this->statusBroken = Status::create(['master_category_id' => $this->master->id, 'name' => 'Broken', 'type' => 'undeployable']);
    $this->statusService = Status::create(['master_category_id' => $this->master->id, 'name' => 'Service', 'type' => 'undeployable']);
    $this->statusRetired = Status::create(['master_category_id' => $this->master->id, 'name' => 'Retired', 'type' => 'archived']);

    $this->vendor = Vendor::create(['name' => 'Lenovo Authorized Service']);

    TicketType::firstOrCreate(['code' => 'INC'], ['name' => 'Incident']);
    TicketType::firstOrCreate(['code' => 'REQ'], ['name' => 'Request']);
    TicketCategory::firstOrCreate(['name' => 'Hardware'], ['code' => 'HARDWARE', 'is_active' => true]);
    Priority::firstOrCreate(['name' => 'High', 'code' => 'HIGH'], ['level' => 3]);
    Priority::firstOrCreate(['name' => 'Medium', 'code' => 'MED'], ['level' => 2]);
    TicketStatus::firstOrCreate(['name' => 'New', 'code' => 'NEW'], ['is_closed' => false]);
    TicketStatus::firstOrCreate(['name' => 'In Progress', 'code' => 'IN-PROG'], ['is_closed' => false]);
    TicketStatus::firstOrCreate(['name' => 'Resolved', 'code' => 'RESOLVED'], ['is_closed' => true]);
});

test('inventory keeps selection data intact and carries filters across tabs and mobile sorting', function () {
    $asset = Asset::create([
        'asset_tag' => 'ACM/NB/260101/003',
        'serial_number' => 'SN-"Q" & 01',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
    ]);

    $query = ['search' => 'ACM', 'department_id' => [$this->dept->id], 'per_page' => 25];
    $response = $this->get(route('assets.index', $query + ['page' => 1]))->assertOk()
        ->assertSee('Actions for '.$asset->asset_tag)
        ->assertSee('Select '.$asset->asset_tag)
        ->assertSee(route('assets.index', $query + ['tab' => 'today']))
        ->assertSee(route('assets.index', ['sort_by' => 'asset_tag', 'sort_dir' => 'desc'] + $query));

    preg_match('/data-asset="([^"]+)"/', $response->getContent(), $attributes);
    $item = json_decode(html_entity_decode($attributes[1]), true, flags: JSON_THROW_ON_ERROR);
    expect($item)->toMatchArray(['id' => $asset->id, 'tag' => $asset->asset_tag, 'sn' => $asset->serial_number]);
});

test('asset forms preserve save options and display hardware context before confirmation', function () {
    $asset = Asset::create([
        'asset_tag' => 'ACM/NB/260101/004',
        'serial_number' => 'SN-004',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
    ]);

    $this->get(route('assets.create'))->assertOk()
        ->assertSeeInOrder(['Purchase Date', 'Save Asset', 'Save & Add Another', 'Save as Draft']);
    $this->get(route('assets.edit', $asset))->assertOk()
        ->assertSeeInOrder(['SN-004', 'Purchase Date', 'Update Asset', 'Save as Draft']);
    $this->get(route('assets.bulk-checkout', ['ids' => [$asset->id]]))->assertOk()->assertSee($asset->asset_tag);
    foreach (['assets.checkout', 'assets.maintenance'] as $route) {
        $this->get(route($route, $asset))->assertOk()
            ->assertSeeInOrder([$asset->asset_tag, 'SN-004', $this->company->name, 'Confirmation']);
    }
});

test('asset entry retains the component state, warranty and sale details after validation fails', function () {
    $entry = [
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'status_id' => $this->statusReady->id,
        'release_date' => '2025-01-15',
        'warranty_expiry_date' => '2028-01-15',
        'is_components_stripped' => '1',
        'accessories' => 'Laptop bag',
        'sale_price' => '0',
        'sale_date' => '2026-04-09',
    ];

    $this->from(route('assets.create'))->post(route('assets.store'), $entry)
        ->assertRedirect(route('assets.create'))->assertSessionHasErrors('serial_number');

    $response = $this->get(route('assets.create'))->assertOk()
        ->assertSee('Asset summary')->assertSee('Laptop bag')
        ->assertSee('2028-01-15')->assertSee('2026-04-09');
    expect($response->getContent())
        ->toMatch('/<details\b[^>]*\bopen\b/')
        ->toMatch('/name="is_components_stripped" value="1"[^>]*\bchecked\b/');

    $this->post(route('assets.store'), $entry + ['serial_number' => 'SN-RETRY', 'create_another' => '1'])
        ->assertRedirect(route('assets.create'))->assertSessionHasNoErrors();
    $asset = Asset::where('serial_number', 'SN-RETRY')->sole();
    expect($asset->is_components_stripped)->toBeTrue()
        ->and($asset->warranty_expiry_date->toDateString())->toBe('2028-01-15');
});

test('asset lifecycle flow handles ready -> broken -> maintenance -> successful completion and blocks checkout while broken or in service', function () {
    $asset = Asset::create([
        'asset_tag' => 'ACM/NB/260101/001',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
    ]);

    // 1. Mark Ready asset as Broken -> creates open incident ticket & blocks checkout
    $this->post(route('assets.broken.process', $asset), [
        'description' => 'Keyboard keys unresponsive',
        'priority' => 'High',
        'save_to_notes' => '1',
    ])->assertRedirect(route('assets.show', $asset));

    $asset->refresh();
    expect($asset->status_id)->toBe($this->statusBroken->id);

    // Checkout must be blocked while Broken
    $this->get(route('assets.checkout', $asset))->assertRedirect(route('assets.show', $asset));
    $this->post(route('assets.checkout.process', $asset), [
        'checked_out_to_user_id' => $this->admin->id,
        'location_id' => $this->location->id,
        'department_id' => $this->dept->id,
        'checked_out_at' => now()->toDateString(),
    ])->assertSessionHas('error');

    // 2. Send Broken asset to Maintenance -> transitions Broken ticket to In Progress & creates Service ticket
    $this->post(route('assets.maintenance.process', $asset), [
        'service_provider' => $this->vendor->name,
        'description' => 'Replace keyboard assembly',
        'cost' => 500000,
        'start_date' => now()->toDateString(),
    ])->assertRedirect(route('assets.show', $asset));

    $asset->refresh();
    $maintenance = AssetMaintenance::where('asset_id', $asset->id)->first();
    expect($asset->status_id)->toBe($this->statusService->id);
    expect($maintenance)->not->toBeNull();
    expect($maintenance->description)->toBe('Replace keyboard assembly');

    // Complete Maintenance page loads cleanly with statuses dropdown
    $this->get(route('assets.maintenance.complete', [$asset, $maintenance]))
        ->assertOk()
        ->assertSee('Ready to Deploy')
        ->assertSee('Broken')
        ->assertSee('Replace keyboard assembly');

    // 3. Complete Maintenance successfully -> Ready to Deploy & closes open service/broken tickets
    $this->post(route('assets.maintenance.complete.process', [$asset, $maintenance]), [
        'completion_date' => now()->toDateString(),
        'cost' => 650000,
        'status_id' => $this->statusReady->id,
        'notes' => 'Keyboard replaced and tested OK',
    ])->assertRedirect(route('assets.show', $asset));

    $asset->refresh();
    $maintenance->refresh();
    expect($asset->status_id)->toBe($this->statusReady->id);
    expect((float) $maintenance->cost)->toBe(650000.0);

    $openTicketsCount = Ticket::where('asset_id', $asset->id)
        ->whereHas('status', fn ($q) => $q->where('is_closed', false))
        ->count();
    expect($openTicketsCount)->toBe(0);
});

test('failed maintenance honors chosen broken or retired status instead of forcing ready to deploy', function () {
    $asset = Asset::create([
        'asset_tag' => 'ACM/NB/260101/002',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
    ]);

    // Send to Maintenance
    $this->post(route('assets.maintenance.process', $asset), [
        'service_provider' => $this->vendor->name,
        'description' => 'No power after liquid spill',
        'cost' => 0,
        'start_date' => now()->toDateString(),
    ])->assertRedirect(route('assets.show', $asset));

    $maintenance = AssetMaintenance::where('asset_id', $asset->id)->first();

    // Complete Maintenance with Broken outcome (unrepairable, components stripped)
    $this->post(route('assets.maintenance.complete.process', [$asset, $maintenance]), [
        'completion_date' => now()->toDateString(),
        'cost' => 150000,
        'status_id' => $this->statusBroken->id,
        'notes' => 'Mainboard corroded beyond repair',
        'is_components_stripped' => '1',
    ])->assertRedirect(route('assets.show', $asset));

    $asset->refresh();
    expect($asset->status_id)->toBe($this->statusBroken->id);
    expect($asset->is_components_stripped)->toBeTrue();

    // An open Asset Broken ticket should exist for follow-up / disposal
    $openBrokenTicket = Ticket::where('asset_id', $asset->id)
        ->where('subject', 'like', 'Asset Broken:%')
        ->whereHas('status', fn ($q) => $q->where('is_closed', false))
        ->first();
    expect($openBrokenTicket)->not->toBeNull();

    // Now test completing maintenance directly as Retired on a second asset
    $asset2 = Asset::create([
        'asset_tag' => 'ACM/NB/260101/003',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
    ]);

    $this->post(route('assets.maintenance.process', $asset2), [
        'service_provider' => $this->vendor->name,
        'description' => 'Chassis cracked',
        'start_date' => now()->toDateString(),
    ]);
    $maint2 = AssetMaintenance::where('asset_id', $asset2->id)->first();

    $this->post(route('assets.maintenance.complete.process', [$asset2, $maint2]), [
        'completion_date' => now()->toDateString(),
        'cost' => 0,
        'status_id' => $this->statusRetired->id,
        'notes' => 'Decommissioned directly after vendor inspection',
    ])->assertRedirect(route('assets.show', $asset2));

    $asset2->refresh();
    expect($asset2->status_id)->toBe($this->statusRetired->id);
    expect($asset2->retired_at)->not->toBeNull();
    expect(Ticket::where('asset_id', $asset2->id)->whereHas('status', fn ($q) => $q->where('is_closed', false))->count())->toBe(0);
});

test('empty asset tabs show one illustrated state each and only available actions', function () {
    Role::firstOrCreate(['name' => 'it_admin']);
    $asset = Asset::withoutEvents(fn () => Asset::create([
        'asset_tag' => 'ACM/NB/261201/099',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
    ]));

    $response = $this->get(route('assets.show', [$asset, 'tab' => 'history']))->assertOk()
        ->assertSee('No components installed')->assertSee(route('components.index', ['tab' => 'ready']))
        ->assertSee('No movement yet')->assertSee(route('asset-transfers.create', ['asset_id' => $asset->id]))
        ->assertSee('No maintenance records yet')->assertSee('Start Maintenance')
        ->assertSee('No tickets linked')->assertSee(route('tickets.create', ['asset_id' => $asset->id]))
        ->assertSee('No activity yet')
        ->assertDontSee('No matching results')->assertDontSee('No custody events recorded yet.');
    expect(substr_count($response->getContent(), 'data-empty-state="activity"'))->toBe(5);

    $this->get(route('tickets.create', ['asset_id' => $asset->id]))->assertOk()
        ->assertSee('currentAssetId: '.$asset->id.',', false);

    $viewer = User::factory()->create(['company_id' => $this->company->id]);
    $this->actingAs($viewer)->get(route('assets.show', $asset))->assertOk()
        ->assertDontSee('Browse Components')->assertDontSee('Create Transfer')->assertDontSee('Start Maintenance')
        ->assertDontSee(route('tickets.create', ['asset_id' => $asset->id]));

    $asset->update(['assigned_to_user_id' => $viewer->id]);
    $this->get(route('assets.show', $asset))->assertOk()
        ->assertSee(route('tickets.create', ['asset_id' => $asset->id]));
});

test('asset show page displays comprehensive last user details after checkin and supports legacy holder fallback', function () {
    $holder = User::factory()->create([
        'name' => 'Rina Accounting',
        'email' => 'rina@example.com',
        'company_id' => $this->company->id,
        'department_id' => $this->dept->id,
    ]);

    $asset = Asset::create([
        'asset_tag' => 'ACM/NB/201201/017',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
    ]);

    $this->post(route('assets.checkout.process', $asset), [
        'checked_out_to_user_id' => $holder->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'checked_out_at' => now()->subDays(12)->toDateString(),
    ])->assertRedirect(route('assets.show', $asset));

    $this->post(route('assets.checkin.process', $asset), [
        'checked_in_at' => now()->toDateString(),
        'status_id' => $this->statusBroken->id,
        'condition_report' => 'LCD flickering and hinge cracked',
        'checkin_notes' => 'Returned by user before replacement',
    ])->assertRedirect(route('assets.show', $asset));

    $showResponse = $this->get(route('assets.show', $asset));
    $showResponse->assertOk();
    $showResponse->assertDontSee('No movement yet')->assertDontSee('No custody events recorded yet.');
    $showResponse->assertSee('Last User');
    $showResponse->assertSee('Rina Accounting');
    $showResponse->assertSee('rina@example.com');
    $showResponse->assertSee('LCD flickering and hinge cracked');
    $showResponse->assertSee('Returned by user before replacement');
    $showResponse->assertSee('Last Return PDF')->assertSee('Bahasa Indonesia')->assertSee('English');
    $showResponse->assertSee($this->admin->name);

    // Fallback when asset has legacy user_name set without checkout history
    $legacyAsset = Asset::create([
        'asset_tag' => 'ACM/NB/201201/018',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusBroken->id,
        'user_name' => 'Legacy Finance Staff',
        'notes' => 'Previous holder: Alex & Sam',
    ]);

    $legacyResponse = $this->get(route('assets.show', $legacyAsset));
    $legacyResponse->assertOk();
    $legacyResponse->assertSee('Recorded Holder');
    $legacyResponse->assertSee('Legacy Finance Staff');
    $legacyResponse->assertSeeTextInOrder(['Internal Notes', 'Previous Holder', 'Alex & Sam']);

    $legacyAsset->update(['notes' => "Previous holder: Alex\nCheck the <adapter>"]);
    $this->get(route('assets.show', $legacyAsset))->assertOk()
        ->assertSee($legacyAsset->notes)
        ->assertDontSee('<adapter>', false);
});

test('equipment loan form pdf can be downloaded blank, with selected assets, and for an existing checkout', function () {
    $holder = User::factory()->create([
        'name' => 'Andi Borrower',
        'email' => 'andi@example.com',
        'company_id' => $this->company->id,
        'department_id' => $this->dept->id,
    ]);

    $asset = Asset::create([
        'asset_tag' => 'ACM/NB/260501/001',
        'product_id' => $this->product->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'status_id' => $this->statusReady->id,
        'serial_number' => 'SN-LOAN-001',
    ]);

    // 1. Blank loan form PDF download
    $blankResponse = $this->get(route('assets.loan-form.download'));
    $blankResponse->assertOk();
    $blankResponse->assertHeader('content-type', 'application/pdf');
    expect($blankResponse->headers->get('content-disposition'))->toContain('attachment;');

    // 2. Pre-filled loan form PDF download with selected asset and borrower metadata
    $selectedResponse = $this->get(route('assets.loan-form.download', [
        'asset_ids' => [$asset->id],
        'borrower_name' => 'Andi Borrower',
        'department' => 'IT',
        'loan_date' => now()->toDateString(),
        'return_date' => now()->addDays(7)->toDateString(),
        'purpose' => 'Client presentation',
    ]));
    $selectedResponse->assertOk();
    $selectedResponse->assertHeader('content-type', 'application/pdf');

    // 3. Checkout-specific loan form PDF download
    $this->post(route('assets.checkout.process', $asset), [
        'checked_out_to_user_id' => $holder->id,
        'department_id' => $this->dept->id,
        'location_id' => $this->location->id,
        'checked_out_at' => now()->toDateString(),
        'expected_return_date' => now()->addDays(5)->toDateString(),
    ])->assertRedirect(route('assets.show', $asset));

    $checkout = $asset->fresh()->currentCheckout;
    $this->get(route('assets.checkin', $asset))->assertOk()
        ->assertSee('Current Assignment')->assertSee($holder->name)->assertSee('Return due');
    $checkoutLoanResponse = $this->get(route('assets.loan-form.checkout', [$asset, $checkout]));
    $checkoutLoanResponse->assertOk();
    $checkoutLoanResponse->assertHeader('content-type', 'application/pdf');
    expect($checkoutLoanResponse->headers->get('content-disposition'))->toContain('Andi-Borrower');

    // 4. Verify UI links on index, transactions, and show pages
    $this->get(route('assets.index'))->assertOk()->assertSee('Loan Form');
    $this->get(route('asset-transactions.index'))->assertOk()->assertSee('Download Loan Form');
    $this->get(route('assets.show', $asset))->assertOk()->assertSee('Loan Form');

    // 5. Verify loan_form blade omits / Administrator, / Supervisor, and address footer
    $html = view('pdf.loan_form', [
        'document_number' => 'LOAN-IT/2026/11/0001',
        'borrower_name' => 'Andi Borrower',
        'borrower_contact' => 'andi@example.com',
        'department' => 'IT',
        'location' => 'HQ',
        'loan_date' => '30 Nov 2026',
        'return_date' => '05 Dec 2026',
        'purpose' => 'Client Demo',
        'issued_by' => 'Dzul Khair Aropian',
        'supervisor_name' => '',
        'supervisor_position' => '',
        'it_manager_name' => 'Afrizal Rajab',
        'returned_at' => '',
        'returned_by' => '',
        'return_notes' => '',
        'items' => [],
    ])->render();

    expect($html)->toContain('IT Support');
    expect($html)->toContain('IT Manager');
    expect($html)->not->toContain('/ Administrator');
    expect($html)->not->toContain('/ Supervisor');
    expect($html)->not->toContain('Jalan Rawa Gelam');

    // 6. Verify BAST checkout PDF downloads cleanly with recommended filename (both with and without filename URL slug)
    $bastResponse = $this->get(route('assets.bast', [$asset, $checkout, BastService::bastUrlSlug($asset, $checkout)]));
    $bastResponse->assertOk();
    $bastResponse->assertHeader('content-type', 'application/pdf');
    $expectedPrefix = sprintf('ACM-HD-%s-%s-001-Andi-Borrower.pdf', now()->format('m'), now()->format('Y'));
    expect($bastResponse->headers->get('content-disposition'))->toContain($expectedPrefix);
    $this->get(route('assets.bast.edit', [$asset, $checkout]))->assertOk()->assertSee('Bahasa Indonesia');
    $this->get(route('assets.bast', [$asset, $checkout, 'lang' => 'id']))
        ->assertDownload(str_replace('.pdf', '-ID.pdf', $expectedPrefix));

    $bastHtml = view('pdf.bast', [
        'asset' => $asset->load(['product.brand', 'product.category', 'location']),
        'checkout' => $checkout->load(['department', 'location', 'checkedOutByUser.position', 'checkedOutByUser.department', 'checkedOutToUser.position', 'checkedOutToUser.department']),
        'sequence_number' => '001',
        'company_code' => 'ACM',
        'day' => 'Monday',
        'date' => '30',
        'month' => 'November',
        'year' => '2026',
        'giver' => $this->admin,
        'giver_position' => 'IT Support',
        'receiver' => $holder,
        'receiver_position' => 'Staff',
        'it_manager_name' => 'Afrizal Rajab',
        'it_manager_position' => 'IT Manager',
        'supervisor_name' => null,
        'supervisor_position' => null,
    ])->render();

    expect($bastHtml)->toContain('TERMS &amp; HANDOVER AGREEMENT');
    expect($bastHtml)->toContain($checkout->handover_number);
    expect($bastHtml)->not->toContain('Operating System');
    expect($bastHtml)->not->toContain('Jalan Rawa Gelam');

    // Verify BAST return (checkin) aligns Returner's Supervisor on left and Receiver's IT Manager on right
    $checkout->update(['checked_in_at' => now(), 'checked_in_by' => $this->admin->id]);
    $bastReturnHtml = view('pdf.bast_checkin', [
        'asset' => $asset->load(['product.brand', 'product.category', 'location']),
        'checkout' => $checkout->fresh(['department', 'location', 'checkedOutByUser.position', 'checkedOutToUser.position']),
        'sequence_number' => '040',
        'company_code' => 'ACM',
        'day' => 'Thursday',
        'date' => '03',
        'month' => 'December',
        'year' => '2026',
        'user' => $holder,
        'user_position' => 'Staff',
        'admin' => $this->admin,
        'admin_position' => 'IT Support',
        'it_manager_name' => 'Afrizal Rajab',
        'it_manager_position' => 'IT Manager',
        'supervisor_name' => 'Reza',
        'supervisor_position' => 'Supervisor',
    ])->render();

    $knowingSection = strstr($bastReturnHtml, 'Knowing');
    expect($knowingSection)->not->toBeFalse();
    expect(strpos($knowingSection, 'Reza'))->toBeLessThan(strpos($knowingSection, 'Afrizal Rajab'));
    expect($bastReturnHtml)->toContain('TERMS &amp; RETURN AGREEMENT');
    expect($bastReturnHtml)->toContain($checkout->return_number);
    expect($bastReturnHtml)->not->toContain('Operating System');
    expect($bastReturnHtml)->not->toContain('Jalan Rawa Gelam');

    $bastReturnResponse = $this->get(route('assets.bast', [$asset, $checkout->fresh(), BastService::bastUrlSlug($asset, $checkout->fresh())]));
    $bastReturnResponse->assertOk();
    $bastReturnResponse->assertHeader('content-type', 'application/pdf');
    $this->get(route('assets.bast', [$asset, $checkout, 'lang' => 'id']))
        ->assertDownload(HandoverLanguage::Indonesian->filename(BastService::bastUrlSlug($asset, $checkout->fresh())));
    expect($bastReturnResponse->getContent())->toMatch('/\/Type\s*\/Pages\b[\s\S]*?\/Count\s+1\b/');
});

test('asset Windows and Office keys can be revealed independently by asset editors', function () {
    $asset = Asset::create([
        'asset_tag' => 'ACM/NB/260101/099', 'product_id' => $this->product->id,
        'department_id' => $this->dept->id, 'status_id' => $this->statusReady->id,
        'license_windows' => 'SAMPLE-WINDOWS', 'license_office' => 'SAMPLE-OFFICE',
    ]);
    $this->get(route('assets.show', $asset))->assertOk()
        ->assertSee('Show Windows license key')->assertSee('Show Office license key')
        ->assertDontSee('SAMPLE-WINDOWS')->assertDontSee('SAMPLE-OFFICE');
    foreach (['windows' => 'SAMPLE-WINDOWS', 'office' => 'SAMPLE-OFFICE'] as $product => $key) {
        $this->getJson(route('assets.product-key', [$asset, $product]))->assertOk()
            ->assertExactJson(['product_key' => $key])->assertHeader('Cache-Control', 'no-store, private');
    }
    foreach ([route('assets.create'), route('assets.create', ['clone_from' => $asset->id]), route('assets.edit', $asset)] as $url) {
        $this->get($url)->assertOk()->assertSee('id="license_windows" type="password"', false)
            ->assertSee('id="license_office" type="password"', false);
    }
    $this->getJson(route('assets.product-key', [$asset, 'other']))->assertNotFound();
    $viewer = User::factory()->create(['company_id' => $this->company->id, 'department_id' => $this->dept->id]);
    $this->actingAs($viewer)->get(route('assets.show', $asset))->assertOk()
        ->assertDontSee('Show Windows license key')->assertDontSee('SAMPLE-OFFICE');
    $this->getJson(route('assets.product-key', [$asset, 'office']))->assertForbidden();
    $this->actingAs(User::factory()->create())->getJson(route('assets.product-key', [$asset, 'office']))->assertNotFound();
});
