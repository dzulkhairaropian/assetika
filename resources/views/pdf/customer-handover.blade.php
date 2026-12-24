@php
    $language ??= \App\Support\HandoverLanguage::English;
    $t = $language->text(...);
    $record = $placement->handover_snapshot;
    $isReturn = $return;
    $event = $isReturn ? $placement->returned_at : $placement->placed_at;

    $witnesses = [];
    if (isset($document)) {
        $signers = $document->parties;
        $employee = static fn (array $person) => [
            'name' => $person['name'],
            'details' => ['department' => $person['department']],
            'signature' => $person['position'] ?? null,
        ];
        $receiver = $document->kind === 'sales' ? [
            'name' => $signers['receiver']['name'],
            'details' => ['customer' => $record['customer'], 'site' => $record['site']],
            'signature' => $record['customer'],
        ] : $employee($signers['receiver']);
        $parties = [$employee($signers['sender']), $receiver];
        $selected = array_intersect_key(App\Models\PlacementDocument::WITNESS_SIDES, $signers);
        if ($selected) {
            // Keep the original left and right slots unless additional witnesses are selected.
            $sides = ['witness', 'receiver_witness'];
            $roles = array_keys($selected);
            if (!array_diff($roles, $sides)) {
                $roles = $sides;
            }
            foreach ($roles as $role) {
                $witnesses[] = [$signers[$role]['name'] ?? null, $signers[$role]['position'] ?? null];
            }
        }
    } else {
        // Historical customer documents retain the names recorded when they were issued.
        $internal = [
            'name' => $isReturn ? $placement->received_by : $record['internal_pic'],
            'details' => [
                'company' => $record['owner'],
            ],
            'signature' => $record['owner'],
        ];
        if ($isReturn) {
            $internal['details']['internal_pic'] = $record['internal_pic'];
        } else {
            $internal['signature'] = $record['internal_position'] ?? null;
            if (filled($record['internal_department'] ?? null)) {
                $internal['details']['department'] = $record['internal_department'];
            }
        }
        $customer = [
            'name' => $placement->customer_pic ?? '________________',
            'details' => [
                'customer' => $record['customer'],
                'contact' => $placement->contact,
                'site' => $record['site'],
                'site_address' => $record['address'],
            ],
            'signature' => $record['customer'],
        ];
        $parties = $isReturn ? [$customer, $internal] : [$internal, $customer];
    }

    // Earlier placements recorded the brand and model in a single field.
    $equipment = $record['model'] ?: $record['tag'];
    $specifications = array_filter([
        'brand' => $record['brand'] ?? null,
        (filled($record['brand'] ?? null) ? 'type' : 'brand_type') => $record['type'] ?? $record['model'],
        'tag' => $record['tag'],
        'specifications' => $record['specification'] ?? null,
        'serial' => $record['serial'],
        'accessories' => $record['accessories'] ?? null,
        'device' => $record['device_name'] ?? null,
        'purpose' => $t('purpose_'.$placement->purpose),
    ], 'filled');
    if (isset($document)) {
        $specifications += [
            'customer' => $record['customer'],
            'site' => $record['site'],
            'site_address' => $record['address'],
            'pic' => $placement->customer_pic,
            'contact' => $placement->contact,
        ];
    }
    if (filled($placement->instrument)) {
        $specifications['instrument'] = $placement->instrument;
    }
    if ($isReturn) {
        $specifications['handover_ref'] = $placement->handover_number;
        $specifications['return_condition'] = $placement->return_condition;
    } else {
        $specifications['due'] = $record['due']
            ? $language->date(\Illuminate\Support\Carbon::parse($record['due']))
            : $t('open');
        if (filled($placement->notes)) {
            $specifications['notes'] = $placement->notes;
        }
    }

    $terms = [
        $t($isReturn ? 'customer_return' : ($document->kind ?? 'customer_handover')),
        $t('owner', ['owner' => $record['owner']]),
    ];
@endphp
@include('pdf.partials.it-handover')
