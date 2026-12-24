<?php

use App\Models\Asset;
use App\Models\AssetCheckout;
use App\Models\AssetPlacement;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Models\Department;
use App\Models\MasterCategory;
use App\Models\Position;
use App\Models\Product;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AssetService;
use App\Support\HandoverLanguage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 17)->startOfDay());
    $this->company = Company::create(['name' => 'Owner', 'code' => 'OWN']);
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->user->assignRole(Role::firstOrCreate(['name' => 'it_admin']));
    $this->actingAs($this->user);
    $department = Department::create(['name' => 'IT', 'code' => 'IT', 'company_id' => $this->company->id]);
    $master = MasterCategory::create(['name' => 'IT Asset']);
    $category = Category::create(['master_category_id' => $master->id, 'name' => 'Notebook', 'code' => 'NB']);
    $product = Product::create([
        'master_category_id' => $master->id, 'category_id' => $category->id,
        'brand_id' => Brand::create(['name' => 'Example'])->id, 'name' => 'Notebook N1',
    ]);
    $status = Status::create(['master_category_id' => $master->id, 'name' => 'Ready to Deploy']);
    $this->makeUnit = fn ($tag) => Asset::create([
        'product_id' => $product->id, 'department_id' => $department->id,
        'asset_tag' => $tag, 'status_id' => $status->id, 'release_date' => '2021-01-02',
    ]);
    $this->asset = ($this->makeUnit)('OWN/NB/210102/001');
    $this->post(route('customers.store'), [
        'company_id' => $this->company->id, 'name' => 'Sample Hospital',
        'site' => 'Lab', 'address' => 'West wing',
    ])->assertSessionHas('success');
    $this->customer = Customer::sole();
    $this->site = $this->customer->sites()->sole();
    $this->sender = User::factory()->create(['name' => 'First Sender', 'company_id' => $this->company->id]);
    $this->secondSender = User::factory()->create(['name' => 'Second Sender', 'company_id' => $this->company->id]);
    $this->logistics = User::factory()->create(['name' => 'Logistics Person', 'company_id' => $this->company->id]);
    $this->participants = [
        'requester_it_id' => $this->sender->id, 'internal_pic_id' => $this->user->id,
        'logistics_it_id' => $this->secondSender->id, 'logistics_recipient_id' => $this->logistics->id,
    ];
    $this->payload = [
        ...$this->participants,
        'asset_id' => $this->asset->id, 'customer_site_id' => $this->site->id,
        'customer_pic' => 'Test Contact',
        'contact' => 'pic@example.com', 'purpose' => 'temporary',
        'placed_at' => '2026-12-10', 'expected_return_date' => '2026-12-24',
    ];
    $this->receipt = ['return_sender_id' => $this->logistics->id, 'return_receiver_id' => $this->user->id, 'returned_at' => '2026-12-17', 'return_condition' => 'Good, with charger'];
});

test('the selected handovers control documents, participants and signature counts', function () {
    $requester = ['handovers' => ['requester']] + Arr::except($this->payload, ['logistics_it_id', 'logistics_recipient_id']);
    $this->post(route('placements.store'), $requester)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $original = $placement->handovers()->sole();
    $number = $original->number;
    expect($number)->toBe($placement->handover_number.'-REQ');
    $this->get(route('placements.index'))->assertSee('0/1 signed')->assertDontSee('Logistics PDF');
    $this->get(route('placements.document', [$placement, 'logistics']))->assertNotFound();

    $edit = Arr::except($this->payload, 'asset_id');
    $sales = ['sales_sender_id' => $this->sender->id, 'sales_customer_pic' => 'Site Receiver', 'sales_legal_witness_id' => $this->user->id];
    $this->put(route('placements.update', $placement), ['handovers' => ['sales', 'logistics', 'requester']] + $sales + $edit)
        ->assertSessionHas('success');
    $this->put(route('placements.update', $placement), [
        'issued_handovers' => (string) $original->id, 'handovers' => ['requester'],
    ] + $edit)->assertSessionHasErrors('handovers');
    expect($placement->handovers()->where('kind', 'requester')->sole()->number)->toBe($number);
    $this->get(route('placements.index', ['search' => 'Site Receiver']))->assertSee('0/3 signed')->assertSee('Sales PDF');
    $this->get(route('asset-transactions.index'))->assertSee(route('placements.document', [$placement, 'sales']));
    $this->put(route('placements.update', $placement), ['handovers' => ['sales', 'requester']] + $sales + $edit)
        ->assertSessionHas('success');
    $this->get(route('placements.document', [$placement, 'logistics']))->assertNotFound();
    expect($placement->handovers()->count())->toBe(2)->and($placement->tickets()->count())->toBe(1);
});

test('sales can hand over directly to an external PIC and signed copies cannot be removed or edited', function () {
    Storage::fake('local');
    $data = [
        'handovers' => ['sales'], 'sales_sender_id' => $this->sender->id, 'sales_customer_pic' => 'Site Receiver',
        'sales_finance_witness_id' => $this->logistics->id, 'sales_legal_witness_id' => $this->secondSender->id,
    ] + Arr::except($this->payload, ['customer_pic', 'contact', 'requester_it_id', 'logistics_it_id', 'logistics_recipient_id']);
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $doc = $placement->handovers()->sole();
    expect($doc->number)->toBe($placement->handover_number.'-SAL')
        ->and($doc->parties['receiver'])->toBe(['name' => 'Site Receiver'])
        ->and($placement->tickets()->sole()->requester_user_id)->toBe($this->user->id);
    $html = view('pdf.customer-handover', [
        'placement' => $placement, 'document' => $doc, 'number' => $doc->number, 'return' => false,
    ])->render();
    expect($html)->toContain('(First Sender)', '(Site Receiver)', 'Sample Hospital', '(Logistics Person)', '(Second Sender)');
    $this->get(route('placements.document', [$placement, 'sales']))->assertDownload('HANDOVER-CUST-2026-0001-SAL.pdf');
    $this->get(route('placements.document', [$placement, 'sales', 'lang' => 'id']))->assertDownload('HANDOVER-CUST-2026-0001-SAL-ID.pdf');
    $this->get(route('placements.document', [$placement, 'sales', 'lang' => 'fr']))->assertStatus(422);
    $this->get(route('placements.show', $placement))->assertSee('English')->assertSee('Bahasa Indonesia')
        ->assertSee(route('placements.document', [$placement, 'sales', 'lang' => 'id']));
    $this->post(route('placements.upload', [$placement, 'sales']), [
        'signed' => UploadedFile::fake()->create('sales.pdf', 10, 'application/pdf'),
    ])->assertSessionHas('success');
    $this->get(route('placements.signed', [$placement, 'sales']))->assertDownload('Signed-HANDOVER-CUST-2026-0001-SAL.pdf');
    $this->get(route('placements.signed', [$placement, 'sales', 'lang' => 'id']))->assertDownload('Signed-HANDOVER-CUST-2026-0001-SAL.pdf');
    $this->get(route('placements.index', ['unsigned' => 1]))->assertDontSee($placement->handover_number);
    $this->get(route('placements.edit', $placement))->assertOk()->assertDontSee('name="sales_sender_id"', false);
    $edit = Arr::except($this->payload, 'asset_id');
    $this->put(route('placements.update', $placement), ['handovers' => ['requester']] + $edit)
        ->assertSessionHasErrors('handovers');
    $this->put(route('placements.update', $placement), ['handovers' => ['sales'], 'sales_customer_pic' => 'Changed'] + $edit)
        ->assertSessionHasErrors('sales_customer_pic');
    $this->put(route('placements.update', $placement), ['handovers' => ['requester', 'sales']] + $edit)
        ->assertSessionHas('success');
    expect($doc->fresh()->parties)->toBe($doc->parties)
        ->and($placement->refresh()->forDocument('sales')->customer_pic)->toBeNull();
    $this->get(route('placements.index', ['unsigned' => 1]))->assertSee('1/2 signed');
});

test('handover selection validates kinds and the Sales sender company before issuing any document', function () {
    $this->post(route('placements.store'), ['handovers' => []] + $this->payload)->assertSessionHasErrors('handovers');
    foreach ([['return'], ['sales', 'sales'], ['unknown']] as $kinds) {
        $this->post(route('placements.store'), ['handovers' => $kinds] + $this->payload)->assertSessionHasErrors('handovers.0');
    }
    $data = ['handovers' => ['sales']] + $this->payload;
    $this->post(route('placements.store'), $data)->assertSessionHasErrors(['sales_sender_id', 'sales_customer_pic']);
    $outside = User::factory()->create(['company_id' => Company::create(['name' => 'External', 'code' => 'EXT'])->id]);
    $this->post(route('placements.store'), $data + ['sales_sender_id' => $outside->id, 'sales_customer_pic' => 'Site Receiver'])
        ->assertSessionHasErrors('sales_sender_id');
    expect(AssetPlacement::count())->toBe(0);
});

test('Sales senders can be inactive without reactivating their account or relaxing other signer rules', function () {
    $this->sender->update(['is_active' => false]);
    $data = [
        'handovers' => ['sales'], 'sales_sender_id' => $this->sender->id,
        'sales_customer_pic' => 'Site Receiver',
    ] + $this->payload;
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))->assertOk()
        ->assertViewHas('people', fn ($people) => $people->firstWhere('id', $this->sender->id)['text'] === 'Inactive · First Sender');
    $this->post(route('placements.store'), ['internal_pic_id' => $this->sender->id] + $data)->assertSessionHasErrors('internal_pic_id');
    $this->post(route('placements.store'), $data + ['sales_witness_id' => $this->sender->id])->assertSessionHasErrors('sales_witness_id');
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    expect($placement->handovers()->sole()->parties['sender']['id'])->toBe($this->sender->id);

    $this->secondSender->update(['is_active' => false]);
    $this->put(route('placements.update', $placement), [
        'sales_sender_id' => $this->secondSender->id,
    ] + Arr::except($data, 'asset_id'))->assertSessionHas('success');
    expect($placement->handovers()->sole()->parties['sender']['name'])->toBe('Second Sender')
        ->and($this->sender->fresh()->is_active)->toBeFalse()
        ->and($this->secondSender->fresh()->is_active)->toBeFalse();
});

test('a replacement can use a different handover selection from its original unit', function () {
    $this->post(route('placements.store'), ['handovers' => ['requester']] + $this->payload)->assertSessionHas('success');
    $first = AssetPlacement::sole();
    $spare = ($this->makeUnit)('NEW-UNIT');
    $swap = $this->receipt + ['replacement_asset_id' => $spare->id, 'replacement' => [
        'handovers' => ['sales'], 'sales_sender_id' => $this->sender->id, 'internal_pic_id' => $this->user->id,
    ]];
    $this->post(route('placements.return', $first), $swap)->assertSessionHasErrors('replacement.sales_customer_pic');
    expect($first->refresh()->active)->toBeTrue();
    $swap['replacement']['sales_customer_pic'] = 'New Receiver';
    $this->post(route('placements.return', $first), $swap)->assertSessionHas('success');
    expect(AssetPlacement::active()->sole()->handovers()->sole()->kind)->toBe('sales')
        ->and($first->handovers()->sole()->kind)->toBe('requester')
        ->and($first->documents()->where('kind', 'return')->count())->toBe(1);
});

test('transactions combine employee and customer records without confusing overlapping IDs or actions', function () {
    $loan = ($this->makeUnit)('EMPLOYEE-UNIT');
    $checkout = AssetCheckout::create([
        'asset_id' => $loan->id, 'checked_out_to_user_id' => $this->user->id,
        'checked_out_by_user_id' => $this->sender->id, 'department_id' => $loan->department_id,
        'checked_out_at' => '2026-12-09 10:30:00', 'expected_return_date' => '2026-12-16',
    ]);
    $loan->update(['current_checkout_id' => $checkout->id]);
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $placement = AssetPlacement::sole();

    $this->get(route('asset-transactions.index'))->assertOk()
        ->assertViewHas('transactions', fn ($rows) => $rows->total() === 2)
        ->assertSee('Actions')->assertSee('Sample Hospital')->assertSee('Employee checkout')
        ->assertSee(route('assets.checkin', $loan))->assertSee(route('assets.bast.edit', [$loan, $checkout]))
        ->assertDontSee(route('assets.checkin', $this->asset))
        ->assertSee(route('placements.show', $placement).'#placement-return')
        ->assertSee(route('placements.edit', $placement))
        ->assertSee(route('placements.document', [$placement, 'requester']))
        ->assertSee(route('placements.document', [$placement, 'logistics']));
    $this->get(route('asset-transactions.index', ['tab' => 'overdue']))->assertOk()
        ->assertSee('EMPLOYEE-UNIT')->assertDontSee('Sample Hospital');
    $this->get(route('asset-transactions.index', ['search' => 'Sample Hospital']))->assertOk()
        ->assertSee('Customer placement')->assertDontSee('EMPLOYEE-UNIT');
    $this->get(route('asset-transactions.index', ['tab' => 'customer', 'department_id' => [$loan->department_id]]))
        ->assertOk()->assertSee($this->asset->asset_tag)->assertDontSee('EMPLOYEE-UNIT');
    $this->get(route('asset-transactions.index', ['department_id' => [99999]]))
        ->assertViewHas('transactions', fn ($rows) => $rows->total() === 0);
});

test('customer replacements link both movements and create one resolved support ticket for the swap', function () {
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $first = AssetPlacement::sole();
    $spare = ($this->makeUnit)('SPARE-UNIT');
    $this->post(route('placements.return', $first), $this->receipt + [
        'replacement_asset_id' => $spare->id, 'replacement' => $this->participants,
    ])->assertSessionHas('success');
    $next = AssetPlacement::active()->sole();
    $ticket = $next->tickets()->sole();
    expect($ticket->placement_event)->toBe('replacement')
        ->and($ticket->status->is_closed)->toBeTrue()
        ->and($ticket->asset_id)->toBe($spare->id)
        ->and($ticket->requester_user_id)->toBe($this->user->id)
        ->and($ticket->subject)->toContain('SPARE-UNIT', $this->asset->asset_tag)
        ->and(Ticket::count())->toBe(2);

    $this->get(route('tickets.index', ['search' => 'Sample Hospital', 'tab' => 'closed']))->assertOk()
        ->assertSee($ticket->request_id)->assertSee('Customer replacement')->assertSee('Customer placement');
    $this->get(route('tickets.show', $ticket))->assertOk()->assertSee(route('placements.show', $next));
    $this->get(route('tickets.index', ['tab' => 'open']))->assertOk()->assertDontSee($ticket->request_id);
    $this->get(route('asset-transactions.index', ['tab' => 'today']))->assertOk()
        ->assertSee('Replaces')->assertSee('Replaced by')->assertSee('SPARE-UNIT')
        ->assertSee(route('tickets.show', $ticket))->assertSee(route('placements.document', [$first, 'return']))
        ->assertDontSee(route('placements.edit', $first))->assertSee(route('placements.edit', $next))
        ->assertViewHas('summary', fn ($counts) => $counts['customer'] === 2 && $counts['active'] === 1 && $counts['returned'] === 1);
    $filter = ['start_date' => '2026-12-17', 'end_date' => '2026-12-17', 'date_type' => 'in_date'];
    $this->get(route('asset-transactions.index', $filter))->assertOk()
        ->assertViewHas('transactions', fn ($rows) => $rows->total() === 1 && $rows->first()->placement->is($first));
    $export = $this->get(route('asset-transactions.export', $filter))->assertDownload();
    $sheet = IOFactory::load($export->baseResponse->getFile()->getPathname())->getActiveSheet();
    expect($sheet->getHighestDataRow())->toBe(2)
        ->and($sheet->getCell('A2')->getValue())->toBe($this->asset->asset_tag)
        ->and($sheet->getCell('E2')->getValue())->toBe('Sample Hospital')
        ->and($sheet->getCell('V2')->getValue())->toBe('SPARE-UNIT');

    $this->post(route('placements.return', $next), $this->receipt)->assertSessionHas('success');
    expect($next->tickets()->where('placement_event', 'return')->sole()->asset_id)->toBe($spare->id);
    $migration = require database_path('migrations/2026_12_23_000004_record_existing_customer_placement_tickets.php');
    Ticket::whereIn('asset_placement_id', [$first->id, $next->id])->forceDelete();
    $migration->up();
    $migration->up();
    expect(Ticket::count())->toBe(3)
        ->and($first->tickets()->sole()->request_date->toDateString())->toBe('2026-12-10');
});

test('status distribution counts active placements exactly once and follows swaps between categories', function () {
    $master = MasterCategory::where('name', 'IT Asset')->sole();
    $category = Category::create(['master_category_id' => $master->id, 'name' => 'Monitor', 'code' => 'MON']);
    $monitor = Product::create(['master_category_id' => $master->id, 'category_id' => $category->id, 'name' => 'Monitor A']);
    $spare = ($this->makeUnit)('MONITOR-UNIT');
    $spare->update(['product_id' => $monitor->id]);
    $notebook = $this->asset->product->category_id;
    $check = function ($ready, $laptops, $monitors) use ($category, $notebook) {
        $response = $this->get(route('dashboard'))->assertOk()->assertViewHas('readyToDeploy', $ready);
        $series = $response->viewData('chartDataByCategory');
        foreach (['all' => $laptops + $monitors, $notebook => $laptops, $category->id => $monitors] as $key => $placed) {
            $counts = array_combine($series[$key]['labels'], $series[$key]['data']);
            expect($counts['Placed at Customer'])->toBe($placed)
                ->and(array_sum($counts))->toBe($key === 'all' ? 2 : 1)
                ->and($counts['Ready to Deploy'])->toBe(($key === 'all' ? 2 : 1) - $placed);
        }
    };
    $check(2, 0, 0);
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $check(1, 1, 0);
    $this->post(route('placements.return', AssetPlacement::active()->sole()), $this->receipt + [
        'replacement_asset_id' => $spare->id, 'replacement' => $this->participants,
    ])->assertSessionHas('success');
    $check(1, 0, 1);
    $this->post(route('placements.return', AssetPlacement::active()->sole()), $this->receipt)->assertSessionHas('success');
    $check(2, 0, 0);
});

test('asset selection lists only eligible inventory and preserves the filtered result when switching units', function () {
    $other = ($this->makeUnit)('OTHER');
    $other->update(['serial_number' => 'SERIAL-002']);
    ($this->makeUnit)('RETIRED')->update(['retired_at' => today()]);
    $this->get(route('placements.create', ['search' => 'N1', 'per_page' => 25]))
        ->assertOk()->assertSee('SERIAL-002')->assertSee('Replacement due')->assertDontSee('RETIRED')
        ->assertViewHas('assets', fn ($assets) => $assets->total() === 2 && $assets->perPage() === 25);
    $this->get(route('placements.create', ['search' => 'SERIAL-002']))
        ->assertOk()->assertSee('OTHER')->assertDontSee($this->asset->asset_tag);
    $this->get(route('placements.create', ['asset_id' => $other->id, 'search' => 'SERIAL-002']))
        ->assertOk()->assertSee(route('placements.create', ['search' => 'SERIAL-002']))
        ->assertSee('Sample Hospital')->assertSee('West wing')->assertSee('New customer');
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))
        ->assertRedirect(route('placements.create'))->assertSessionHas('error');
    $this->get(route('placements.index', ['unsigned' => 1, 'purpose' => 'temporary']))->assertOk()->assertSee('HANDOVER-CUST');
    $this->get(route('placements.index', ['purpose' => 'contract']))->assertOk()->assertDontSee('HANDOVER-CUST');
});

test('the first customer, site and handover are saved together without leaving the form', function () {
    $this->site->delete();
    $this->customer->delete();
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))->assertOk()
        ->assertSee('Customer name')->assertSee('Site address')->assertSee('On-site PIC')
        ->assertSee('IT to requester')->assertSee('IT to logistics')
        ->assertSee('Knowing · IT (optional)')->assertSee('Knowing · Requester (optional)')->assertSee('Knowing · Logistics (optional)')
        ->assertSee('Placement date')->assertSee('Place &amp; Create Handovers', false);
    $data = [
        'destination' => 'customer', 'customer_name' => 'Regional Hospital',
        'site_name' => 'Lab B', 'site_address' => 'South wing',
    ] + $this->payload;
    unset($data['customer_site_id']);
    $this->post(route('placements.store'), ['site_address' => ''] + $data)->assertSessionHasErrors('site_address');
    $this->post(route('placements.store'), ['internal_pic_id' => 999999] + $data)->assertSessionHasErrors();
    expect(Customer::count())->toBe(0)->and(CustomerSite::count())->toBe(0);
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    expect($placement->site->customer->company_id)->toBe($this->company->id)
        ->and($placement->handover_snapshot['customer'])->toBe('Regional Hospital')
        ->and($placement->handover_snapshot['address'])->toBe('South wing');
    $this->get(route('placements.document', [$placement, 'requester']))->assertDownload();
});

test('the customer directory groups sites and filters addresses within the accessible companies', function () {
    $this->customer->sites()->create(['name' => 'Office', 'address' => 'South wing']);
    $other = Company::create(['name' => 'Other company', 'code' => 'OT']);
    $outside = Customer::create(['company_id' => $other->id, 'name' => 'Other clinic']);
    $outside->sites()->create(['name' => 'First floor', 'address' => 'South wing']);
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');

    $this->get(route('customers.index', ['search' => 'South wing', 'per_page' => 10]))->assertOk()
        ->assertSee('Customers & Sites')->assertDontSee('Customers &amp; Sites')
        ->assertSee('Sample Hospital')->assertSee('South wing')->assertDontSee('Other clinic')
        ->assertSee(route('placements.index', ['site_id' => $this->site->id, 'tab' => 'active']))
        ->assertSee(route('placements.index', ['site_id' => $this->site->id]))
        ->assertViewHas('customers', fn ($customers) => $customers->perPage() === 10
            && $customers->total() === 1 && $customers->first()->sites->sum('active_count') === 1);
    $this->get(route('customers.index', ['company_id' => $other->id]))->assertOk()
        ->assertSee('No matching customers')->assertDontSee('Other clinic');

    $this->user->assignRole(Role::firstOrCreate(['name' => 'super_admin']));
    $this->get(route('customers.index', ['company_id' => $other->id]))->assertOk()
        ->assertSee('Other clinic')->assertDontSee('Sample Hospital');
});

test('searching and creating sites preserves the selected asset and its company', function () {
    $context = ['asset_id' => $this->asset->id, 'per_page' => 10];
    $this->get(route('customers.index', $context + ['search' => 'missing']))->assertOk()
        ->assertSee('No matching customers')->assertSee(route('customers.index', $context));
    $this->get(route('customers.index', $context))->assertOk()->assertSee('Select Site')
        ->assertSee(route('placements.create', ['asset_id' => $this->asset->id, 'site_id' => $this->site->id]))
        ->assertSee(route('placements.create', ['asset_id' => $this->asset->id]));
    $response = $this->post(route('customers.sites.store', $this->customer), [
        'asset_id' => $this->asset->id, 'site' => 'Annex', 'address' => 'North wing',
    ]);
    $site = $this->customer->sites()->where('name', 'Annex')->sole();
    $response->assertRedirect(route('placements.create', ['asset_id' => $this->asset->id, 'site_id' => $site->id]));
});

test('site validation keeps the correct editor and pending address without updating the original record', function () {
    $site = $this->customer->sites()->create(['name' => 'Office', 'address' => 'Original address']);
    $url = route('customers.sites.update', [$this->customer, $site]);
    $index = route('customers.index', ['search' => 'Hospital']);
    $this->from($index)->patch($url, [
        'editor' => 'edit-'.$site->id, 'site' => $this->site->name, 'address' => 'Updated address',
    ])->assertRedirect($index)->assertSessionHasErrors('site')
        ->assertSessionHasInput('editor', 'edit-'.$site->id)
        ->assertSessionHasInput('address', 'Updated address');
    expect($site->refresh()->address)->toBe('Original address');
    $this->withCookie(config('session.cookie'), session()->getId())->get($index)
        ->assertOk()->assertSee('Updated address')->assertSee('error-site');
    $this->patch($url, ['site' => 'New office', 'address' => 'Updated address'])->assertSessionHas('success');
    expect($site->refresh()->name)->toBe('New office')->and($site->address)->toBe('Updated address');
});

test('adding a site checks the owning company and prevents duplicate names', function () {
    $company = Company::create(['name' => 'External', 'code' => 'EXT']);
    $outside = Customer::create(['name' => 'External customer', 'company_id' => $company->id]);
    $data = [
        'destination' => 'site', 'customer_id' => $this->customer->id,
        'site_name' => 'Lab B', 'site_address' => 'South wing',
    ] + $this->payload;
    unset($data['customer_site_id']);
    $this->post(route('placements.store'), ['customer_id' => $outside->id] + $data)->assertSessionHasErrors('customer_id');
    $this->post(route('placements.store'), ['site_name' => 'Lab'] + $data)->assertSessionHasErrors('site_name');
    $this->post(route('placements.store'), ['destination' => 'customer', 'customer_name' => 'Sample Hospital'] + $data)
        ->assertSessionHasErrors('customer_name');
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    expect(AssetPlacement::sole()->site->name)->toBe('Lab B')->and($this->customer->sites()->count())->toBe(2);
});

test('placement has a stable handover, private signed copy, extension and return', function () {
    Storage::fake('local');
    $this->get(route('customers.index'))->assertOk()->assertSee('Sample Hospital');
    $this->get(route('placements.create'))->assertOk();
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))->assertOk()->assertSee('Place &amp; Create Handover', false);
    $this->get(route('assets.index'))->assertOk()->assertSee('Place at Customer');
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $p = AssetPlacement::sole();
    expect($p->handover_number)->toBe('HANDOVER-CUST/2026/0001')
        ->and($p->state)->toBe('Due Soon')
        ->and($this->asset->refresh()->isAvailable())->toBeFalse()
        ->and($this->asset->assigned_to_user_id)->toBeNull();
    $this->get(route('placements.show', $p))->assertOk()->assertSee($p->handover_number);
    $this->get(route('placements.index', ['tab' => 'due', 'search' => 'Hospital']))->assertOk()->assertSee($p->handover_number);
    $this->get(route('assets.index', ['tab' => 'placed']))->assertOk()->assertSee('View Placement')->assertDontSee('Place at Customer');
    $this->get(route('assets.show', $this->asset))->assertOk()->assertSee('Sample Hospital')->assertDontSee('Check-out Asset');
    $this->get(route('api.calendar.events'))->assertOk()->assertJsonFragment(['id' => 'placement_due_'.$p->id]);
    $this->get(route('placements.document', [$p, 'return']))->assertNotFound();
    $this->get(route('placements.document', [$p, 'handover']))->assertNotFound();
    foreach (['requester' => 'REQ', 'logistics' => 'LOG'] as $kind => $suffix) {
        $this->get(route('placements.document', [$p, $kind]))->assertDownload("HANDOVER-CUST-2026-0001-{$suffix}.pdf");
        $this->get(route('placements.signed', [$p, $kind]))->assertNotFound();
        $this->get(route('placements.index', ['unsigned' => 1]))->assertSee($p->handover_number);
        $upload = route('placements.upload', [$p, $kind]);
        $this->post($upload, ['signed' => UploadedFile::fake()->create('signed.pdf', 10, 'application/pdf')])->assertSessionHas('success');
        $this->post($upload, ['signed' => UploadedFile::fake()->create('again.pdf', 10, 'application/pdf')])->assertSessionHasErrors('signed');
        $this->get(route('placements.signed', [$p, $kind]))->assertDownload("Signed-HANDOVER-CUST-2026-0001-{$suffix}.pdf");
    }
    $paths = $p->handovers()->pluck('signed_path')->unique();
    expect($paths)->toHaveCount(2);
    Storage::disk('local')->assertExists($paths->all());
    $this->get(route('placements.index', ['unsigned' => 1]))->assertDontSee($p->handover_number);
    $this->get(route('placements.index', ['search' => $p->handover_number.'-LOG']))->assertSee($p->handover_number);
    $this->patch(route('placements.extend', $p), ['expected_return_date' => '2026-12-21'])->assertSessionHasErrors('expected_return_date');
    $this->patch(route('placements.extend', $p), ['expected_return_date' => '2027-03-01'])->assertSessionHas('success');
    $this->patch(route('customers.update', $this->customer), ['name' => 'New name'])->assertSessionHas('success');
    expect($p->refresh()->handover_snapshot['customer'])->toBe('Sample Hospital')
        ->and($p->handover_snapshot['due'])->toBe('2026-12-24')
        ->and($p->state)->toBe('Active');
    $this->post(route('placements.return', $p), $this->receipt)->assertSessionHas('success');
    $this->get(route('placements.document', [$p, 'return']))->assertDownload('RETURN-CUST-2026-0001.pdf');
    $this->get(route('placements.show', $p))->assertOk()->assertSee('RETURN-CUST');
    $this->post(route('placements.return', $p), $this->receipt)->assertSessionHasErrors('placement');
    expect($p->refresh()->state)->toBe('Returned')->and(Asset::placeable()->count())->toBe(1);
});

test('active placement blocks conflicting custody and stock even when replacement is due', function () {
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $this->post(route('placements.store'), $this->payload)->assertSessionHasErrors('asset_id');
    expect(Asset::availableForCheckout()->count())->toBe(0)
        ->and(Asset::eligibleForReplacement()->count())->toBe(1)
        ->and(fn () => app(AssetService::class)->processCheckout($this->asset, $this->user, []))->toThrow(RuntimeException::class);
    $this->get(route('assets.replacements'))->assertOk()->assertSee('Sample Hospital')
        ->assertViewHas('replacementStockOptions', fn ($options) => $options->isEmpty());
    $this->post(route('asset-transfers.store'), ['asset_id' => $this->asset->id, 'to_company_id' => $this->company->id])
        ->assertSessionHasErrors('asset_id');
    $this->delete(route('assets.destroy', $this->asset))->assertSessionHasErrors('asset_id');
});

test('the 30 day window includes both boundaries and excludes completed returns', function () {
    $this->payload['expected_return_date'] = today()->addDays(30)->toDateString();
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    expect(AssetPlacement::forTab('due')->count())->toBe(1);
    $this->travel(30)->days();
    expect($placement->state)->toBe('Due Soon')->and(AssetPlacement::forTab('due')->count())->toBe(1);
    $this->travel(1)->day();
    expect($placement->state)->toBe('Overdue')->and(AssetPlacement::forTab('overdue')->count())->toBe(1);
    $this->post(route('placements.return', $placement), ['returned_at' => today()->toDateString()] + $this->receipt)->assertSessionHas('success');
    expect(AssetPlacement::forTab('overdue')->count())->toBe(0);
});

test('customer handover and return use the IT minutes and keep their original parties and specifications', function () {
    $this->user->update(['name' => 'Original PIC']);
    $this->asset->update([
        'serial_number' => 'SN-1234', 'device_name' => 'OWNNBIT-011',
        'specification' => '16 GB RAM', 'accessories' => 'Power adapter',
    ]);
    $this->post(route('placements.store'), $this->payload + ['notes' => 'Unit and bag'])->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $this->asset->update(['specification' => '32 GB RAM', 'accessories' => 'Dock']);
    $this->user->update(['name' => 'Return Officer']);
    $this->patch(route('placements.extend', $placement), ['expected_return_date' => '2027-01-15'])->assertSessionHas('success');
    $this->post(route('placements.return', $placement), $this->receipt)->assertSessionHas('success');
    $placement->refresh();

    expect($placement->documents)->toHaveCount(3);
    foreach ($placement->documents as $document) {
        $kind = $document->kind;
        $return = $kind === 'return';
        $number = $document->number;
        $html = view('pdf.customer-handover', compact('placement', 'document', 'return', 'number'))->render();
        expect($html)->toContain('diastikalogo.png', $return ? 'MINUTES OF RETURN' : 'MINUTES OF HANDOVER', $number,
            'As a FIRST PARTY', 'As a SECOND PARTY', 'Asset Specifications', 'Test Contact',
            'Example', 'Notebook N1', 'SN-1234', '16 GB RAM', 'Power adapter', 'OWNNBIT-011',
            'Sample Hospital', 'West wing', 'pic@example.com')
            ->not->toContain('32 GB RAM', '2027-01-15', 'employment termination');
        $id = view('pdf.customer-handover', compact('placement', 'document', 'return', 'number') + [
            'language' => HandoverLanguage::Indonesian,
        ])->render();
        expect($id)->toContain($number, 'Spesifikasi Aset', 'Peminjaman sementara', 'Sample Hospital', '16 GB RAM',
            $return ? 'BERITA ACARA PENGEMBALIAN ASET' : 'BERITA ACARA SERAH TERIMA ASET',
            $return ? 'Kamis, 17 Desember 2026' : 'Kamis, 10 Desember 2026')
            ->not->toContain('32 GB RAM', 'MINUTES OF', 'handover.');
        $this->get(route('placements.document', [$placement, $kind, 'lang' => 'id']))
            ->assertDownload(str_replace('/', '-', $number).'-ID.pdf');
        $signatures = strstr($html, '<div class="signature-area">');
        [$sender, $recipient] = match ($kind) {
            'return' => ['Logistics Person', 'Return Officer'],
            'requester' => ['First Sender', 'Original PIC'],
            'logistics' => ['Second Sender', 'Logistics Person'],
        };
        expect($signatures)->toContain("($sender)", "($recipient)")->not->toContain('(Test Contact)', 'Afrizal Rajab', 'Knowing', 'Logistics recipient', 'IT sender', 'IT receiver', 'Returned by', 'Requester');
        expect(strpos($signatures, "($sender)"))->toBeLessThan(strpos($signatures, "($recipient)"));
        if ($return) {
            expect($html)->toContain('Good, with charger', $placement->handover_number, '17 December 2026');
        } else {
            expect($html)->toContain('24 Dec 2026', 'Unit and bag', '10 December 2026')
                ->not->toContain('Return Officer', '15 Jan 2027', 'Good, with charger');
        }
        expect($this->get(route('placements.document', [$placement, $kind]))->assertOk()->getContent())
            ->toMatch('/\/Type\s*\/Pages\b[\s\S]*?\/Count\s+1\b/');
    }
});

test('previously issued open-ended placements can still print from their original snapshot', function () {
    $this->post(route('placements.store'), array_replace($this->payload, [
        'purpose' => 'instrument', 'instrument' => 'Lab analyzer', 'expected_return_date' => null,
    ]))->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $placement->documents()->delete();
    $placement->handover_snapshot = Arr::only($placement->handover_snapshot, [
        'owner', 'tag', 'serial', 'model', 'customer', 'site', 'address', 'internal_pic', 'issued_by', 'due',
    ]);
    $placement->save();
    $this->asset->update(['serial_number' => 'NEW-SERIAL', 'specification' => 'New hardware']);
    $html = view('pdf.customer-handover', [
        'placement' => $placement, 'number' => $placement->handover_number, 'return' => false,
    ])->render();
    expect($html)->toContain('MINUTES OF HANDOVER', 'Brand / Type', 'Example Notebook N1', 'Instrument support', 'Lab analyzer', 'Open-ended')
        ->not->toContain('NEW-SERIAL', 'New hardware');
    $this->get(route('placements.document', [$placement, 'handover']))->assertDownload('HANDOVER-CUST-2026-0001.pdf');
    $this->get(route('placements.document', [$placement, 'handover', 'lang' => 'id']))->assertDownload('HANDOVER-CUST-2026-0001-ID.pdf');
    Storage::fake('local');
    $this->post(route('placements.upload', $placement), ['signed' => UploadedFile::fake()->create('original.pdf', 10, 'application/pdf')])->assertSessionHas('success');
    $original = $placement->refresh()->signed_path;
    $this->get(route('placements.show', $placement))->assertOk()->assertSee('Create Selected Handovers');
    $this->post(route('placements.handovers', $placement), $this->participants)->assertSessionHas('success');
    $this->post(route('placements.handovers', $placement), $this->participants)->assertSessionHasErrors('placement');
    expect($placement->refresh()->signed_path)->toBe($original)->and($placement->handovers)->toHaveCount(2);
    $this->get(route('placements.signed', $placement))->assertDownload('Signed-HANDOVER-CUST-2026-0001.pdf');
    $this->get(route('placements.signed', [$placement, 'requester']))->assertNotFound();
    $this->get(route('placements.document', [$placement, 'logistics']))->assertDownload();
});

test('instrument and contract swaps issue linked handovers and failed swaps roll back', function () {
    $this->payload['expected_return_date'] = null;
    $this->post(route('placements.store'), $this->payload)->assertSessionHasErrors('expected_return_date');
    $this->payload['purpose'] = 'instrument';
    $this->post(route('placements.store'), $this->payload)->assertSessionHasErrors('instrument');
    $this->post(route('placements.store'), $this->payload + ['instrument' => 'Analyzer'])->assertSessionHas('success');
    $p = AssetPlacement::sole();
    $spare = ($this->makeUnit)('SPARE');
    $spare->update(['retired_at' => today()]);
    $swap = $this->receipt + ['replacement_asset_id' => $spare->id, 'return_receiver_witness_id' => $this->sender->id];
    $this->post(route('placements.return', $p), $swap)->assertSessionHasErrors('replacement.requester_it_id');
    $swap['replacement'] = [
        'requester_it_id' => $this->secondSender->id,
        'requester_receiver_witness_id' => $this->logistics->id,
        'requester_legal_witness_id' => $this->sender->id,
    ] + $this->participants;
    $this->post(route('placements.return', $p), $swap)->assertSessionHasErrors('asset_id');
    expect($p->refresh()->active)->toBeTrue()->and($p->return_number)->toBeNull();
    expect(Ticket::count())->toBe(1);
    $spare->update(['retired_at' => null]);
    $this->post(route('placements.return', $p), $swap)->assertSessionHas('success');
    $next = AssetPlacement::active()->sole();
    expect($next->asset_id)->toBe($spare->id)->and($next->replaces_id)->toBe($p->id)
        ->and($next->handover_number)->toBe('HANDOVER-CUST/2026/0002')
        ->and($next->instrument)->toBe('Analyzer')
        ->and($next->handovers)->toHaveCount(2)
        ->and($p->documents()->where('kind', 'return')->sole()->parties['receiver_witness']['id'])->toBe($this->sender->id)
        ->and($next->handovers->firstWhere('kind', 'requester')->parties['receiver_witness']['id'])->toBe($this->logistics->id)
        ->and($next->handovers->firstWhere('kind', 'requester')->parties['legal_witness']['id'])->toBe($this->sender->id)
        ->and($next->handovers->firstWhere('kind', 'requester')->parties['sender']['id'])->toBe($this->secondSender->id);
    $this->payload['purpose'] = 'contract';
    $this->post(route('placements.store'), $this->payload)->assertSessionHasErrors('asset_id');
    $this->payload['placed_at'] = today()->toDateString();
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
});

test('managers can only use their company sites, people and documents', function () {
    $other = Company::create(['name' => 'Other', 'code' => 'OTH']);
    $person = User::factory()->create(['company_id' => $other->id]);
    $site = Customer::create(['name' => 'Another', 'company_id' => $other->id])->sites()->create(['name' => 'Remote', 'address' => 'City']);
    foreach (['internal_pic_id' => $person->id, 'customer_site_id' => $site->id, 'logistics_it_id' => $person->id, 'requester_witness_id' => $person->id, 'logistics_receiver_witness_id' => $person->id] as $field => $id) {
        $this->post(route('placements.store'), [$field => $id] + $this->payload)->assertSessionHasErrors($field);
    }
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $p = AssetPlacement::sole();
    $edit = Arr::except($this->payload, 'asset_id');
    foreach (['internal_pic_id' => $person->id, 'customer_site_id' => $site->id, 'asset_id' => $this->asset->id, 'company_id' => $other->id] as $field => $id) {
        $this->put(route('placements.update', $p), [$field => $id] + $edit)->assertSessionHasErrors($field);
    }

    $this->actingAs(User::factory()->create(['company_id' => $this->company->id]))->get(route('placements.show', $p))->assertForbidden();
    $this->get(route('placements.edit', $p))->assertForbidden();
    $this->put(route('placements.update', $p), $edit)->assertForbidden();
    $person->assignRole('it_admin');
    $this->actingAs($person)->get(route('placements.document', [$p, 'requester']))->assertNotFound();
    $this->get(route('placements.edit', $p))->assertNotFound();
    $this->put(route('placements.update', $p), $edit)->assertNotFound();
    $this->get(route('placements.document', [$p, 'logistics']))->assertNotFound();
    $this->post(route('placements.handovers', $p), $this->participants)->assertNotFound();
    $this->get(route('placements.signed', $p))->assertNotFound();
    $this->post(route('placements.return', $p), $this->receipt)->assertNotFound();
    $this->get(route('placements.index'))->assertOk()->assertDontSee($p->handover_number);
    $this->get(route('asset-transactions.index'))->assertOk()
        ->assertViewHas('summary', fn ($counts) => $counts['total'] === 0)
        ->assertDontSee('Sample Hospital');
    $export = $this->get(route('asset-transactions.export'))->assertDownload();
    $sheet = IOFactory::load($export->baseResponse->getFile()->getPathname())->getActiveSheet();
    expect($sheet->getHighestDataRow())->toBe(1);
});

test('signers require explicit choices and knowing parties are optional per document', function () {
    $this->post(route('placements.store'), Arr::except($this->payload, array_keys($this->participants)))
        ->assertSessionHasErrors(array_keys($this->participants));
    $this->post(route('placements.store'), ['logistics_it_id' => $this->logistics->id] + $this->payload)
        ->assertSessionHasErrors('logistics_recipient_id');
    expect(AssetPlacement::count())->toBe(0);
    $witness = User::factory()->create(['company_id' => $this->company->id, 'is_active' => false, 'name' => 'Selected Witness']);
    $data = $this->payload + ['requester_witness_id' => $witness->id];
    foreach (['requester_it_id', 'internal_pic_id', 'logistics_it_id', 'logistics_recipient_id'] as $field) {
        $this->post(route('placements.store'), [$field => $witness->id] + $this->payload)->assertSessionHasErrors($field);
    }
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $witness->update(['name' => 'Changed Name']);
    foreach ($placement->handovers as $document) {
        $html = view('pdf.customer-handover', [
            'placement' => $placement, 'document' => $document, 'number' => $document->number, 'return' => false,
        ])->render();
        expect(str_contains($html, 'Selected Witness'))->toBe($document->kind === 'requester');
        expect($html)->not->toContain('Changed Name', 'Afrizal Rajab');
    }
    $this->post(route('placements.return', $placement), Arr::except($this->receipt, ['return_receiver_id']))
        ->assertSessionHasErrors('return_receiver_id');
    expect($placement->refresh()->active)->toBeTrue();
});

test('knowing lists and accepts inactive staff only from the asset company across handover, edit and return', function () {
    $department = Department::create(['name' => 'Field Service', 'code' => 'FS', 'company_id' => $this->company->id]);
    $witness = User::factory()->create([
        'company_id' => $this->company->id, 'name' => 'Example Witness', 'is_active' => false,
        'department_id' => $department->id, 'email' => 'witness@example.test',
        'position_id' => Position::create(['name' => 'Service Manager'])->id,
    ]);
    $other = User::factory()->create([
        'company_id' => Company::create(['name' => 'Other', 'code' => 'OTH'])->id,
        'name' => 'External Witness', 'is_active' => false,
    ]);
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))->assertOk()
        ->assertViewHas('people', function ($people) use ($witness, $other) {
            $entry = $people->firstWhere('id', $witness->id);

            return ! $entry['active'] && $entry['text'] === 'Inactive · Example Witness · Service Manager'
                && $entry['description'] === 'Field Service · witness@example.test'
                && ! $people->contains('id', $other->id);
        });
    $this->post(route('placements.store'), $this->payload + ['logistics_receiver_witness_id' => $other->id])
        ->assertSessionHasErrors('logistics_receiver_witness_id');
    $this->post(route('placements.store'), $this->payload + ['logistics_receiver_witness_id' => $witness->id])
        ->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $logistics = $placement->handovers->firstWhere('kind', 'logistics');
    expect($logistics->parties['receiver_witness']['name'])->toBe('Example Witness');
    $edit = Arr::except($this->payload, 'asset_id');
    $this->put(route('placements.update', $placement), ['requester_witness_id' => $witness->id] + $edit)->assertSessionHas('success');
    expect($placement->refresh()->handovers->firstWhere('kind', 'requester')->parties['witness']['id'])->toBe($witness->id);
    $this->post(route('placements.return', $placement), ['return_sender_id' => $witness->id] + $this->receipt)
        ->assertSessionHasErrors('return_sender_id');
    $this->post(route('placements.return', $placement), $this->receipt + ['return_receiver_witness_id' => $witness->id])
        ->assertSessionHas('success');
    expect($placement->documents()->where('kind', 'return')->sole()->parties['receiver_witness']['position'])->toBe('Service Manager')
        ->and($witness->fresh()->is_active)->toBeFalse();
});

test('each side can select a different witness and signatures use the recorded job positions only', function () {
    $this->user->update(['name' => "Jessica O'Conner"]);
    $staff = [
        [$this->secondSender, 'IT Support'],
        [$this->logistics, 'Logistics Officer'],
        [$this->sender, 'IT Manager'],
        [$this->user, 'Supply Chain Manager'],
    ];
    foreach ($staff as [$employee, $title]) {
        $employee->update(['position_id' => Position::create(['name' => $title])->id]);
    }
    $data = $this->payload + [
        'logistics_witness_id' => $this->sender->id,
        'logistics_receiver_witness_id' => $this->user->id,
        'requester_receiver_witness_id' => $this->logistics->id,
    ];
    foreach ([$this->sender, $this->logistics] as $duplicate) {
        $this->post(route('placements.store'), ['logistics_receiver_witness_id' => $duplicate->id] + $data)
            ->assertSessionHasErrors('logistics_receiver_witness_id');
    }
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $this->get(route('placements.edit', $placement))->assertOk()->assertSee('name="logistics_receiver_witness_id"', false);
    $this->get(route('placements.show', $placement))->assertOk()->assertSee('Knowing · Logistics')->assertSee('Knowing · Requester');
    $this->user->position->update(['name' => 'New Job Title']);

    $document = $placement->handovers->firstWhere('kind', 'logistics');
    $html = view('pdf.customer-handover', [
        'placement' => $placement, 'document' => $document, 'number' => $document->number, 'return' => false,
    ])->render();
    [$identity, $signatures] = explode('<div class="signature-area">', $html);
    expect($identity)->toContain('Department')->not->toContain('Role', 'Position', 'IT Support', 'Logistics Officer');
    expect($signatures)->toContain('Knowing')->not->toContain('New Job Title', 'IT sender', 'Logistics recipient', 'Afrizal Rajab');
    foreach ($staff as [$employee, $title]) {
        expect($signatures)->toContain('('.e($employee->name).')', $title);
    }
    expect(strpos($signatures, '(First Sender)'))->toBeLessThan(strpos($signatures, '('.e($this->user->name).')'));
    $this->get(route('placements.document', [$placement, 'logistics']))->assertDownload();

    $edit = Arr::except($data, 'asset_id');
    $this->put(route('placements.update', $placement), ['logistics_receiver_witness_id' => ''] + $edit)->assertSessionHas('success');
    expect($document->refresh()->parties)->toHaveKey('witness')->not->toHaveKey('receiver_witness');
    $requester = $placement->handovers()->where('kind', 'requester')->sole();
    expect($requester->parties)->not->toHaveKey('witness');
    expect($requester->parties['receiver_witness']['id'])->toBe($this->logistics->id);
});

test('Finance can be chosen independently for both handovers and is recorded alongside the other witnesses', function () {
    $finance = User::factory()->create([
        'company_id' => $this->company->id, 'name' => 'Finance Reviewer', 'is_active' => false,
        'position_id' => Position::create(['name' => 'Finance Manager'])->id,
    ]);
    $other = User::factory()->create(['company_id' => Company::create(['name' => 'Other', 'code' => 'OTH'])->id]);
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))->assertOk()
        ->assertSee('Knowing · Finance (optional)')
        ->assertSee('name="requester_finance_witness_id"', false)->assertSee('name="logistics_finance_witness_id"', false);

    $data = $this->payload + [
        'requester_finance_witness_id' => $this->logistics->id,
        'logistics_witness_id' => $this->sender->id,
        'logistics_receiver_witness_id' => $this->user->id,
        'logistics_finance_witness_id' => $finance->id,
    ];
    foreach ([$other, $this->user, $this->logistics] as $invalid) {
        $this->post(route('placements.store'), ['logistics_finance_witness_id' => $invalid->id] + $data)
            ->assertSessionHasErrors('logistics_finance_witness_id');
    }
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $requester = $placement->handovers->firstWhere('kind', 'requester');
    $logistics = $placement->handovers->firstWhere('kind', 'logistics');
    expect($requester->parties['finance_witness']['id'])->toBe($this->logistics->id)
        ->and($logistics->parties['finance_witness']['id'])->toBe($finance->id);
    $this->get(route('placements.show', $placement))->assertOk()
        ->assertSee('Knowing · Finance &middot; Finance Reviewer', false)
        ->assertDontSee('name="return_finance_witness_id"', false);

    $finance->position->update(['name' => 'Changed Title']);
    $html = view('pdf.customer-handover', [
        'placement' => $placement, 'document' => $logistics, 'number' => $logistics->number, 'return' => false,
    ])->render();
    $signatures = strstr($html, '<div class="signature-area">');
    expect($signatures)->toContain('(First Sender)', '('.e($this->user->name).')', '(Finance Reviewer)', 'Finance Manager')
        ->not->toContain('Changed Title');
    foreach (['requester', 'logistics'] as $kind) {
        $this->get(route('placements.document', [$placement, $kind]))->assertDownload();
    }

    $this->put(route('placements.update', $placement), ['logistics_finance_witness_id' => ''] + Arr::except($data, 'asset_id'))
        ->assertSessionHas('success');
    expect($logistics->refresh()->parties)->not->toHaveKey('finance_witness');
    expect($requester->refresh()->parties['finance_witness']['id'])->toBe($this->logistics->id);
});

test('Legal is optional per handover and prints alone or alongside IT, Logistics and Finance', function () {
    $legal = User::factory()->create([
        'company_id' => $this->company->id, 'name' => 'Legal Reviewer', 'is_active' => false,
        'position_id' => Position::create(['name' => 'Legal Counsel'])->id,
    ]);
    $finance = User::factory()->create(['company_id' => $this->company->id, 'name' => 'Finance Reviewer']);
    $other = User::factory()->create(['company_id' => Company::create(['name' => 'Other', 'code' => 'OTH'])->id]);
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))->assertOk()
        ->assertSee('Knowing · Legal (optional)')
        ->assertSee('name="requester_legal_witness_id"', false)
        ->assertSee('name="logistics_legal_witness_id"', false);

    $data = $this->payload + [
        'requester_legal_witness_id' => $this->secondSender->id,
        'logistics_witness_id' => $this->sender->id,
        'logistics_receiver_witness_id' => $this->user->id,
        'logistics_finance_witness_id' => $finance->id,
        'logistics_legal_witness_id' => $legal->id,
    ];
    foreach ([$other, $finance] as $invalid) {
        $this->post(route('placements.store'), ['logistics_legal_witness_id' => $invalid->id] + $data)
            ->assertSessionHasErrors('logistics_legal_witness_id');
    }
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $placement = AssetPlacement::sole();
    $this->get(route('placements.show', $placement))->assertOk()
        ->assertSee('Knowing · Legal &middot; Legal Reviewer', false)
        ->assertSee('name="replacement[requester_legal_witness_id]"', false)
        ->assertSee('name="replacement[logistics_legal_witness_id]"', false)
        ->assertDontSee('name="return_legal_witness_id"', false);

    $legal->position->update(['name' => 'New Position']);
    foreach ($placement->handovers as $document) {
        $html = view('pdf.customer-handover', [
            'placement' => $placement, 'document' => $document, 'number' => $document->number, 'return' => false,
        ])->render();
        $knowing = strstr($html, '>Knowing</strong>');
        if ($document->kind === 'requester') {
            expect($knowing)->toContain('(Second Sender)')->not->toContain('Legal Reviewer');
        } else {
            expect($knowing)->toContain('(First Sender)', '('.e($this->user->name).')', '(Finance Reviewer)', '(Legal Reviewer)', 'Legal Counsel')
                ->not->toContain('New Position');
        }
    }

    $this->put(route('placements.update', $placement), ['logistics_legal_witness_id' => ''] + Arr::except($data, 'asset_id'))
        ->assertSessionHas('success');
    $handovers = $placement->handovers()->get()->keyBy('kind');
    expect($handovers['logistics']->parties)->not->toHaveKey('legal_witness');
    expect($handovers['logistics']->parties['finance_witness']['id'])->toBe($finance->id)
        ->and($handovers['requester']->parties['legal_witness']['id'])->toBe($this->secondSender->id);
});

test('on-site name and contact are independently optional on create and edit', function () {
    $data = Arr::except($this->payload, ['customer_pic', 'contact']);
    $this->get(route('placements.create', ['asset_id' => $this->asset->id]))->assertOk()
        ->assertDontSee('On-site PIC *')->assertDontSee('Phone or email *');
    $this->post(route('placements.store'), $data)->assertSessionHas('success');
    $p = AssetPlacement::sole();
    expect($p->customer_pic)->toBeNull()->and($p->contact)->toBeNull();
    $this->get(route('placements.show', $p))->assertOk()->assertSee('<dt>On-site PIC</dt><dd>—</dd>', false);
    $this->get(route('placements.document', [$p, 'requester']))->assertDownload();

    $edit = Arr::except($data, 'asset_id');
    foreach ([['Site manager', ''], ['', 'lab@example.com'], ['', '']] as [$name, $contact]) {
        $this->put(route('placements.update', $p), $edit + ['customer_pic' => $name, 'contact' => $contact])
            ->assertSessionHas('success');
        expect($p->refresh()->customer_pic)->toBe($name ?: null)->and($p->contact)->toBe($contact ?: null);
        $this->get(route('placements.index'))->assertOk()->assertSee($name ?: ($contact ?: '—'));
    }
    $this->put(route('placements.update', $p), $edit + ['customer_pic' => str_repeat('a', 101), 'contact' => str_repeat('b', 101)])
        ->assertSessionHasErrors(['customer_pic', 'contact']);
});

test('active placements can be edited from row actions without reissuing the handovers', function () {
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $p = AssetPlacement::sole();
    $ticket = $p->tickets()->sole();
    $numbers = $p->handovers()->pluck('number', 'id')->all();
    $edit = route('placements.edit', $p);
    $this->get(route('placements.index'))->assertOk()->assertSee('Actions for '.$this->asset->asset_tag)
        ->assertSee($edit)->assertSee('Edit Placement')->assertSee('Handover Documents')->assertSee('Return or Replace');
    $this->get(route('placements.show', $p))->assertOk()->assertSee($edit);
    $this->get($edit)->assertOk()->assertSee('Test Contact')->assertSee('Save Changes')
        ->assertSee('2026-12-10')->assertDontSee('Change asset');

    $data = [
        'destination' => 'site', 'customer_id' => $this->customer->id, 'site_name' => 'New lab', 'site_address' => 'East wing',
        'customer_pic' => 'New contact', 'contact' => 'lab@example.com', 'notes' => 'With charger',
        'internal_pic_id' => $this->secondSender->id, 'requester_witness_id' => $this->user->id,
        'purpose' => 'instrument', 'instrument' => 'Analyzer', 'placed_at' => '2026-12-12', 'expected_return_date' => null,
    ] + Arr::except($this->payload, ['asset_id', 'customer_site_id']);
    $this->put(route('placements.update', $p), ['logistics_recipient_id' => $this->secondSender->id] + $data)
        ->assertSessionHasErrors('logistics_recipient_id');
    expect(CustomerSite::count())->toBe(1);
    $this->put(route('placements.update', $p), $data)->assertRedirect(route('placements.show', $p))->assertSessionHas('success');

    expect($p->tickets()->sole()->is($ticket))->toBeTrue()
        ->and($ticket->refresh()->requester_user_id)->toBe($this->secondSender->id)
        ->and($ticket->problem_description)->toContain('New lab');
    expect($p->refresh()->site->name)->toBe('New lab')
        ->and($p->customer_pic)->toBe('New contact')->and($p->contact)->toBe('lab@example.com')
        ->and($p->internal_pic_id)->toBe($this->secondSender->id)
        ->and($p->handover_snapshot)->toMatchArray(['site' => 'New lab', 'address' => 'East wing', 'internal_pic' => 'Second Sender', 'due' => null])
        ->and($p->expected_return_date)->toBeNull()->and($p->instrument)->toBe('Analyzer')
        ->and($p->placed_at->toDateString())->toBe('2026-12-12')->and($p->notes)->toBe('With charger')
        ->and($p->handovers->firstWhere('kind', 'requester')->parties['witness']['id'])->toBe($this->user->id)
        ->and($p->handovers()->pluck('number', 'id')->all())->toBe($numbers)
        ->and($p->asset_id)->toBe($this->asset->id);
    $this->get(route('placements.index', ['search' => 'New contact']))->assertSee('New lab');
});

test('editing keeps signed handovers intact while unsigned documents reflect corrections', function () {
    Storage::fake('local');
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $p = AssetPlacement::sole();
    $this->post(route('placements.upload', [$p, 'requester']), [
        'signed' => UploadedFile::fake()->create('signed.pdf', 10, 'application/pdf'),
    ])->assertSessionHas('success');
    $signed = $p->handovers()->where('kind', 'requester')->sole();
    $this->get(route('placements.edit', $p))->assertOk()->assertDontSee('name="requester_it_id"', false)
        ->assertSee('name="logistics_it_id"', false);
    $data = ['customer_pic' => 'Corrected contact', 'logistics_it_id' => $this->sender->id, 'placed_at' => '2026-12-11']
        + Arr::except($this->payload, ['asset_id', 'internal_pic_id', 'requester_it_id']);
    $this->put(route('placements.update', $p), [
        'internal_pic_id' => $this->secondSender->id, 'requester_receiver_witness_id' => $this->logistics->id,
        'requester_finance_witness_id' => $this->secondSender->id, 'requester_legal_witness_id' => $this->user->id,
    ] + $data)->assertSessionHasErrors(['internal_pic_id', 'requester_receiver_witness_id', 'requester_finance_witness_id', 'requester_legal_witness_id']);
    $this->put(route('placements.update', $p), $data)->assertSessionHas('success');
    $this->put(route('placements.update', $p), ['notes' => 'Updated again'] + $data)->assertSessionHas('success');

    expect($p->refresh()->forDocument('requester')->customer_pic)->toBe('Test Contact')
        ->and($p->forDocument('requester')->placed_at->toDateString())->toBe('2026-12-10')
        ->and($p->forDocument('requester')->notes)->toBeNull()
        ->and($p->forDocument('logistics')->customer_pic)->toBe('Corrected contact')
        ->and($p->handovers->firstWhere('kind', 'logistics')->parties['sender']['id'])->toBe($this->sender->id)
        ->and($signed->fresh()->parties)->toBe($signed->parties)
        ->and($signed->fresh()->signed_path)->toBe($signed->signed_path);
    Storage::disk('local')->assertExists($signed->signed_path);
    $this->get(route('placements.document', [$p, 'requester']))->assertDownload();
});

test('a single original handover can be edited without assigning logistics or creating new documents', function () {
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $p = AssetPlacement::sole();
    $p->documents()->delete();
    $p->update(['handover_snapshot' => Arr::except($p->handover_snapshot, 'split_handovers')]);
    $this->get(route('placements.edit', $p))->assertOk()->assertSee('Internal PIC')->assertDontSee('Logistics recipient');
    $data = ['internal_pic_id' => $this->sender->id, 'customer_pic' => 'Site contact']
        + Arr::except($this->payload, ['asset_id', ...array_keys($this->participants)]);
    $this->put(route('placements.update', $p), $data)->assertSessionHas('success');
    expect($p->refresh()->customer_pic)->toBe('Site contact')
        ->and($p->handover_snapshot['internal_pic'])->toBe('First Sender')
        ->and($p->handovers)->toBeEmpty();
    $this->get(route('placements.document', [$p, 'handover']))->assertDownload('HANDOVER-CUST-2026-0001.pdf');
});

test('returned placements remain read-only and edits cannot overlap a previous placement', function () {
    $this->post(route('placements.store'), $this->payload)->assertSessionHas('success');
    $p = AssetPlacement::sole();
    $data = Arr::except($this->payload, 'asset_id');
    $this->post(route('placements.return', $p), $this->receipt)->assertSessionHas('success');
    $this->get(route('placements.index'))->assertOk()->assertSee('View Details')->assertDontSee(route('placements.edit', $p));
    $this->get(route('placements.edit', $p))->assertNotFound();
    $this->put(route('placements.update', $p), $data)->assertNotFound();
    $this->post(route('placements.store'), ['placed_at' => '2026-12-17'] + $this->payload)->assertSessionHas('success');
    $current = AssetPlacement::active()->sole();
    $this->put(route('placements.update', $current), $data)->assertSessionHasErrors('placed_at');
    expect($current->fresh()->placed_at->toDateString())->toBe('2026-12-17');
});
