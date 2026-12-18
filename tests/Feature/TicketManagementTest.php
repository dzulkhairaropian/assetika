<?php

use App\Exports\TicketsExport;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketStatus;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;

test('it_staff_can_take_ticket_and_transition_to_in_progress', function () {
    Role::firstOrCreate(['name' => 'it_admin']);
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('it_admin');

    $requester = User::factory()->create(['is_active' => true]);

    $newStatus = TicketStatus::firstOrCreate(['name' => 'New', 'code' => 'NEW'], ['is_closed' => false]);
    $inProgStatus = TicketStatus::firstOrCreate(['name' => 'In Progress', 'code' => 'IN-PROGRESS'], ['is_closed' => false]);

    $ticket = Ticket::create([
        'request_id' => 'REQ-TEST-001',
        'subject' => 'Monitor flickers constantly',
        'problem_description' => 'HDMI cable or monitor port issue',
        'requester_user_id' => $requester->id,
        'requester_name' => $requester->name,
        'status_id' => $newStatus->id,
    ]);

    $this->actingAs($staff);
    $response = $this->post(route('tickets.take', $ticket));

    $response->assertRedirect();
    $this->assertEquals($staff->id, $ticket->fresh()->assigned_to_id);
    $this->assertEquals($inProgStatus->id, $ticket->fresh()->status_id);
});

test('non_staff_cannot_take_ticket_or_update_status', function () {
    $requester = User::factory()->create(['is_active' => true]);
    $otherUser = User::factory()->create(['is_active' => true]);

    $newStatus = TicketStatus::firstOrCreate(['name' => 'New', 'code' => 'NEW'], ['is_closed' => false]);
    $closedStatus = TicketStatus::firstOrCreate(['name' => 'Closed', 'code' => 'CLOSED'], ['is_closed' => true]);

    $ticket = Ticket::create([
        'request_id' => 'REQ-TEST-002',
        'subject' => 'Printer offline',
        'problem_description' => 'Cannot print document',
        'requester_user_id' => $requester->id,
        'status_id' => $newStatus->id,
    ]);

    $this->actingAs($otherUser);

    // Non-staff take ticket should fail
    $takeResponse = $this->post(route('tickets.take', $ticket));
    $takeResponse->assertSessionHas('error');
    $this->assertNull($ticket->fresh()->assigned_to_id);

    // Non-staff update status should fail
    $statusResponse = $this->post(route('tickets.update-status', $ticket), [
        'status_id' => $closedStatus->id,
    ]);
    $statusResponse->assertSessionHas('error');
    $this->assertEquals($newStatus->id, $ticket->fresh()->status_id);
});

test('ticket_search_matches_subject', function () {
    Role::firstOrCreate(['name' => 'super_admin']);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('super_admin');
    $this->actingAs($admin);

    $ticket = Ticket::create([
        'request_id' => 'REQ-TEST-003',
        'subject' => 'MacBook Kernel Panic Crash',
        'problem_description' => 'Unrelated text body without title keywords',
        'requester_name' => 'Alice Test',
        'requester_user_id' => $admin->id,
    ]);

    $response = $this->get(route('tickets.index', ['search' => 'Kernel Panic']));
    $response->assertOk();
    $response->assertSee('MacBook Kernel Panic Crash');
});

test('ticket filters, tab counts and the downloaded workbook agree across multiple selections', function () {
    $staff = User::factory()->create();
    $staff->assignRole(Role::firstOrCreate(['name' => 'it_admin']));
    $this->actingAs($staff);
    $new = TicketStatus::create(['name' => 'New', 'code' => 'NEW', 'is_closed' => false]);
    $pending = TicketStatus::create(['name' => 'Pending', 'code' => 'PENDING', 'is_closed' => false]);
    $closed = TicketStatus::create(['name' => 'Closed', 'code' => 'CLOSED', 'is_closed' => true]);
    $network = TicketCategory::create(['name' => 'Network', 'code' => 'NET']);
    $other = TicketCategory::create(['name' => 'Software', 'code' => 'SW']);

    $defaults = ['subject' => 'VPN access', 'status_id' => $new->id, 'assigned_to_id' => $staff->id];
    Ticket::create(['request_id' => 'REQ-GENERAL'] + $defaults);
    Ticket::create(['request_id' => 'REQ-NET', 'ticket_category_id' => $network->id, 'status_id' => $pending->id] + $defaults);
    Ticket::create(['request_id' => 'REQ-OTHER', 'ticket_category_id' => $other->id] + $defaults);
    Ticket::create(['request_id' => 'REQ-CLOSED', 'status_id' => $closed->id] + $defaults);
    Ticket::create(['request_id' => 'REQ-FREE', 'assigned_to_id' => null] + $defaults);
    Ticket::create(['request_id' => 'REQ-PRINTER', 'subject' => 'Printer repair'] + $defaults);

    $filters = [
        'status_id' => [$new->id, $pending->id],
        'ticket_category_id' => ['general', $network->id],
        'search' => 'VPN', 'tab' => 'assigned_to_me', 'per_page' => 10,
    ];
    $page = $this->get(route('tickets.index', $filters))->assertOk()
        ->assertSee('aria-current="page"', false)->assertSee('data-label="SLA"', false)
        ->assertSee('Actions for ticket #REQ-NET')->assertSee('Actions for ticket #REQ-GENERAL')
        ->assertDontSee('Actions for ticket #REQ-FREE');
    expect($page->viewData('ticketSummary'))->toMatchArray(['total' => 3, 'assigned_to_me' => 2, 'unassigned' => 1])
        ->and($page->viewData('tickets')->pluck('request_id')->all())->toEqualCanonicalizing(['REQ-NET', 'REQ-GENERAL']);

    $response = $this->get(route('tickets.export', $filters))->assertOk()->assertDownload();
    $path = $response->baseResponse->getFile()->getPathname();
    try {
        $rows = IOFactory::load($path)->getActiveSheet()->toArray();
        expect(array_column(array_slice($rows, 1), 0))->toEqualCanonicalizing(['REQ-NET', 'REQ-GENERAL']);
    } finally {
        unlink($path);
    }
});

test('either date requires a complete match within the range and preserves ticket visibility', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $defaults = ['requester_user_id' => $user->id, 'request_date' => '2026-04-01', 'created_at' => '2026-04-30'];
    Ticket::create(['request_id' => 'REQ-OUTSIDE'] + $defaults);
    Ticket::create(['request_id' => 'REQ-REQUEST', 'request_date' => '2026-04-10'] + $defaults);
    Ticket::create(['request_id' => 'REQ-CREATED', 'created_at' => '2026-04-20'] + $defaults);
    Ticket::create(['request_id' => 'REQ-PRIVATE', 'request_date' => '2026-04-15']);
    $filters = ['date_type' => 'both', 'start_date' => '2026-04-10', 'end_date' => '2026-04-20'];
    $page = $this->get(route('tickets.index', $filters))->assertOk();
    expect($page->viewData('tickets')->pluck('request_id')->all())->toEqualCanonicalizing(['REQ-REQUEST', 'REQ-CREATED'])
        ->and((new TicketsExport($filters))->query()->pluck('request_id')->all())->toEqualCanonicalizing(['REQ-REQUEST', 'REQ-CREATED']);

    $this->get(route('tickets.index', ['search' => 'REQ-PRIVATE']))->assertOk()
        ->assertSee('No matching results')->assertSee('Clear Filters')->assertDontSee('No tickets yet');
});

test('it_staff_can_create_and_resolve_ticket_directly', function () {
    Role::firstOrCreate(['name' => 'it_admin']);
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('it_admin');

    $requester = User::factory()->create(['is_active' => true]);
    $resolvedStatus = TicketStatus::firstOrCreate(['name' => 'Resolved', 'code' => 'RESOLVED'], ['is_closed' => true]);

    $this->actingAs($staff);
    $response = $this->post(route('tickets.store'), [
        'subject' => 'Fixed Wi-Fi connection in Meeting Room',
        'problem_description' => 'User reported no internet, restarted access point',
        'requester_user_id' => $requester->id,
        'status_id' => $resolvedStatus->id,
        'resolution_notes' => 'Power cycled Ubiquiti AP',
        'actual_hours' => 0.5,
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('tickets.index'));

    $ticket = Ticket::where('subject', 'Fixed Wi-Fi connection in Meeting Room')->first();
    $this->assertNotNull($ticket);
    $this->assertEquals($resolvedStatus->id, $ticket->status_id);
    $this->assertNotNull($ticket->completed_date);
    $this->assertEquals('Power cycled Ubiquiti AP', $ticket->resolution_notes);
});

test('standard_user_can_submit_self_service_ticket_and_only_view_own_tickets', function () {
    $userA = User::factory()->create(['is_active' => true]);
    $userB = User::factory()->create(['is_active' => true]);

    $newStatus = TicketStatus::firstOrCreate(['name' => 'New', 'code' => 'NEW'], ['is_closed' => false]);

    $this->actingAs($userA);
    $response = $this->post(route('tickets.store'), [
        'subject' => 'Need second monitor for accounting spreadsheet',
        'problem_description' => 'Dual monitor setup request',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect(route('tickets.index'));

    $ticketA = Ticket::where('subject', 'Need second monitor for accounting spreadsheet')->first();
    $this->assertNotNull($ticketA);
    $this->assertEquals($userA->id, $ticketA->requester_user_id);
    $this->assertEquals($newStatus->id, $ticketA->status_id);
    $this->assertNull($ticketA->assigned_to_id);

    // User A can view own ticket
    $this->get(route('tickets.show', $ticketA))->assertOk();

    // User B cannot view User A's ticket
    $this->actingAs($userB);
    $this->get(route('tickets.show', $ticketA))->assertForbidden();
});

test('ticket list only offers bulk deletion to staff and detail surfaces SLA state', function () {
    Role::firstOrCreate(['name' => 'it_admin']);
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('it_admin');
    $requester = User::factory()->create(['is_active' => true]);
    $status = TicketStatus::firstOrCreate(['name' => 'New', 'code' => 'NEW'], ['is_closed' => false]);

    $ticket = Ticket::create([
        'request_id' => 'REQ-VIEW-001',
        'subject' => 'Laptop will not boot',
        'problem_description' => 'Power light turns on but the screen stays black.',
        'requester_user_id' => $requester->id,
        'requester_name' => $requester->name,
        'status_id' => $status->id,
        'sla_due_at' => now()->addDay(),
    ]);

    $this->actingAs($requester);
    $this->get(route('tickets.index'))
        ->assertOk()
        ->assertDontSee('Delete Selected')
        ->assertDontSee('Select all tickets')
        ->assertDontSee('Export Excel')
        ->assertDontSee('Update Status')
        ->assertSee('My Support Tickets')
        ->assertSee(route('tickets.show', $ticket).'#reply')
        ->assertSee('Laptop will not boot');
    $this->get(route('tickets.show', $ticket))->assertOk()->assertSee('SLA On Track');

    $this->actingAs($staff);
    $this->get(route('tickets.index'))
        ->assertOk()
        ->assertSee('Delete Selected')
        ->assertSee('Select all tickets')
        ->assertSee('Export Excel')
        ->assertSee('Update Status');
});

test('ticket replies isolate internal notes and navigation and track public responses', function () {
    $staff = User::factory()->create();
    $staff->assignRole(Role::firstOrCreate(['name' => 'it_admin']));
    $requester = User::factory()->create();
    $status = TicketStatus::firstOrCreate(['name' => 'New', 'code' => 'NEW'], ['is_closed' => false]);
    $create = fn ($id, $user) => Ticket::create([
        'request_id' => $id, 'subject' => 'Monitor issue',
        'problem_description' => 'Screen flickers', 'status_id' => $status->id,
        'requester_user_id' => $user->id, 'requester_name' => $user->name,
    ]);

    $ticket = $create('TEST-A', $requester);
    $private = $create('TEST-B', $staff);
    $next = $create('TEST-C', $requester);
    $show = route('tickets.show', $ticket);
    $reply = route('tickets.comment', $ticket);

    $this->actingAs($staff)->post($reply, ['comment' => 'Internal diagnosis', 'is_internal' => 1])
        ->assertRedirect($show.'#reply');
    expect($ticket->refresh()->first_responded_at)->toBeNull();
    $this->get($show)->assertOk()->assertSee('Ticket Reply')->assertSee('Internal diagnosis')
        ->assertSee(route('tickets.show', $private));
    $this->post($reply, ['comment' => 'Try a new cable'])->assertRedirect($show.'#reply');
    expect($ticket->refresh()->first_responded_at)->not->toBeNull();
    $this->actingAs($requester)->get($show)->assertOk()
        ->assertSeeInOrder(['Screen flickers', 'Try a new cable', 'Your reply'])
        ->assertDontSee('Internal diagnosis')->assertDontSee('Internal note added.')
        ->assertDontSee('name="is_internal"', false)
        ->assertSee(route('tickets.show', $next))->assertDontSee(route('tickets.show', $private));
    $this->post($reply, ['comment' => 'Private', 'is_internal' => 1])->assertSessionHasErrors('is_internal');
    $this->post($reply, ['comment' => 'Thanks'])->assertRedirect($show.'#reply');
    $this->post(route('tickets.comment', $private), ['comment' => 'Test'])->assertForbidden();
});
