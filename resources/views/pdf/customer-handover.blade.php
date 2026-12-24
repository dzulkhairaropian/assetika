@php
    $record = $placement->handover_snapshot;
    $isReturn = $return;
    $event = $isReturn ? $placement->returned_at : $placement->placed_at;
    $day = $event->format('l');
    $date = $event->format('d');
    $month = $event->format('F');
    $year = $event->format('Y');

    $witnesses = [];
    if (isset($document)) {
        $signers = $document->parties;
        $employee = static fn (array $person) => [
            'name' => $person['name'],
            'details' => ['Department' => $person['department']],
            'signature' => $person['position'] ?? null,
        ];
        $receiver = $document->kind === 'sales' ? [
            'name' => $signers['receiver']['name'],
            'details' => ['Customer' => $record['customer'], 'Site' => $record['site']],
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
                'Company' => $record['owner'],
            ],
            'signature' => $record['owner'],
        ];
        if ($isReturn) {
            $internal['details']['Internal PIC'] = $record['internal_pic'];
        } else {
            $internal['signature'] = $record['internal_position'] ?? null;
            if (filled($record['internal_department'] ?? null)) {
                $internal['details']['Department'] = $record['internal_department'];
            }
        }
        $customer = [
            'name' => $placement->customer_pic ?? '________________',
            'details' => [
                'Customer' => $record['customer'],
                'Contact' => $placement->contact,
                'Site' => $record['site'],
                'Site Address' => $record['address'],
            ],
            'signature' => $record['customer'],
        ];
        $parties = $isReturn ? [$customer, $internal] : [$internal, $customer];
    }

    // Earlier placements recorded the brand and model in a single field.
    $equipment = $record['model'] ?: $record['tag'];
    $specifications = array_filter([
        'Brand' => $record['brand'] ?? null,
        (filled($record['brand'] ?? null) ? 'Type' : 'Brand / Type') => $record['type'] ?? $record['model'],
        'Asset Tag' => $record['tag'],
        'Specifications' => $record['specification'] ?? null,
        'Serial Number' => $record['serial'],
        'Completeness' => $record['accessories'] ?? null,
        'Device Name' => $record['device_name'] ?? null,
        'Purpose' => \App\Models\AssetPlacement::PURPOSES[$placement->purpose],
    ], 'filled');
    if (isset($document)) {
        $specifications += [
            'Customer' => $record['customer'],
            'Site' => $record['site'],
            'Site Address' => $record['address'],
            'On-site PIC' => $placement->customer_pic,
            'Contact' => $placement->contact,
        ];
    }
    if (filled($placement->instrument)) {
        $specifications['Instrument'] = $placement->instrument;
    }
    if ($isReturn) {
        $specifications['Handover Reference'] = $placement->handover_number;
        $specifications['Return Condition'] = $placement->return_condition;
    } else {
        $specifications['Expected Return'] = $record['due']
            ? \Illuminate\Support\Carbon::parse($record['due'])->format('d M Y')
            : 'Open-ended';
        if (filled($placement->notes)) {
            $specifications['Notes'] = $placement->notes;
        }
    }

    $terms = [
        match ($document->kind ?? null) {
            'sales' => 'The customer representative acknowledges receipt of the equipment and accessories from Sales for use at the specified site.',
            'logistics' => 'The logistics recipient acknowledges receipt of the equipment for delivery to the customer site listed above.',
            'requester' => 'The requester acknowledges receipt of the equipment for the placement described above.',
            default => $isReturn
                ? 'The Second Party confirms receipt of the returned IT asset and accessories in the condition recorded above.'
                : 'The Second Party confirms receipt of the IT asset and accessories listed above for the stated purpose and site.',
        },
        'Ownership of the equipment remains with '.$record['owner'].'.',
    ];
@endphp
@include('pdf.partials.it-handover')
