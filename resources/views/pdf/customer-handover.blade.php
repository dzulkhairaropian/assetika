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
        $employee = static fn (array $person, string $role) => [
            'name' => $person['name'],
            'details' => [
                'Role' => $role,
                'Position' => $person['position'],
                'Department' => $person['department'],
            ],
            'signature' => $person['position'] ?: $role,
        ];
        $parties = [
            $employee($signers['sender'], $isReturn ? 'Returned by' : 'IT sender'),
            $employee($signers['receiver'], match ($document->kind) {
                'requester' => 'Requester',
                'logistics' => 'Logistics recipient',
                'return' => 'IT receiver',
            }),
        ];
        if (isset($signers['witness'])) {
            $witnesses = [[$signers['witness']['name'], $signers['witness']['position']], [null, null]];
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
            $internal['details']['Position'] = $record['internal_position'] ?? 'Internal PIC';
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
