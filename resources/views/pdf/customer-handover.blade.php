@php
    $record = $placement->handover_snapshot;
    $isReturn = $return;
    $event = $isReturn ? $placement->returned_at : $placement->placed_at;
    $day = $event->format('l');
    $date = $event->format('d');
    $month = $event->format('F');
    $year = $event->format('Y');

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
        'name' => $placement->customer_pic,
        'details' => [
            'Customer' => $record['customer'],
            'Contact' => $placement->contact,
            'Site' => $record['site'],
            'Site Address' => $record['address'],
        ],
        'signature' => $record['customer'],
    ];
    $parties = $isReturn ? [$customer, $internal] : [$internal, $customer];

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
    if (filled($placement->instrument)) {
        $specifications['Instrument'] = $placement->instrument;
    }
    if ($isReturn) {
        $specifications['Original Handover'] = $placement->handover_number;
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
        $isReturn
            ? 'The Second Party confirms receipt of the returned IT asset and accessories in the condition recorded above.'
            : 'The Second Party confirms receipt of the IT asset and accessories listed above for the stated purpose and site.',
        'Ownership of the equipment remains with '.$record['owner'].'.',
    ];
@endphp
@include('pdf.partials.it-handover')
