@php
    $isReturn = $isReturn ?? false;
    $giverPosition = $giver->position?->name ?? $giver_position;
    $receiverPosition = $receiver->position?->name ?? $receiver_position;
    $giverDepartment = $giver->department?->name;
    $receiverDepartment = $receiver->department?->name;
    $parties = [
        [
            'name' => $giver->name,
            'details' => [
                'Position' => $giverPosition,
                'Department' => $isReturn ? ($checkout->department?->name ?? $giverDepartment) : ($giverDepartment ?? 'IT Department'),
            ],
            'signature' => $giverPosition,
        ],
        [
            'name' => $receiver->name,
            'details' => [
                'Position' => $receiverPosition,
                'Department' => $isReturn ? ($receiverDepartment ?? 'IT Department') : ($checkout->department?->name ?? $receiverDepartment),
            ],
            'signature' => $receiverPosition,
        ],
    ];

    $number = $isReturn ? $checkout->return_number : $checkout->handover_number;
    $equipment = $asset->product->name ?? 'Asset';
    $specifications = [
        'Brand' => $asset->product->brand->name ?? null,
        'Type' => $asset->product->name ?? null,
        'Asset Tag' => $asset->asset_tag,
        'Specifications' => $asset->specification,
        'Serial Number' => $asset->serial_number,
        'Completeness' => $asset->accessories,
        'Condition' => $isReturn ? ($checkout->condition_report ?? 'Returned') : ($asset->condition_report ?? 'Good'),
        'Device Name' => $asset->device_name,
    ];
    if ($isReturn) {
        if (filled($checkout->checkin_notes)) {
            $specifications['Return Notes'] = $checkout->checkin_notes;
        }
    } else {
        $parties[1]['details']['Location'] = $checkout->location?->name ?? $asset->location?->name;
        if ($checkout->expected_return_date) {
            $specifications['Expected Return'] = $checkout->expected_return_date->format('d M Y');
        }
        if (filled($checkout->checkout_notes)) {
            $specifications['Notes'] = $checkout->checkout_notes;
        }
    }

    $terms = $isReturn ? [
        'The Second Party confirms receipt of the returned IT asset and all listed completeness/accessories in the stated condition.',
        'Custody and operational responsibility for the asset are officially transferred back from the First Party to IT Support upon signing.',
        'Any hardware damage, malfunction, or missing accessories identified upon inspection are recorded in the condition and notes above.',
        'Corporate data, credentials, and access associated with the asset shall be decommissioned or reassigned according to IT security policy.',
    ] : [
        'The Second Party confirms receipt of the above IT asset and all listed completeness/accessories in good working condition.',
        'The asset shall be used strictly for official company operations and must not be transferred or lent to third parties without IT approval.',
        'Any hardware damage, malfunction, or loss occurring during custody must be reported immediately to IT Support.',
        'The asset and all accessories must be returned to IT Support upon role transfer, employment termination, or hardware replacement.',
    ];
@endphp
@include('pdf.partials.it-handover')
