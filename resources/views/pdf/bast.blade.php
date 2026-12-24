@php
    $language ??= \App\Support\HandoverLanguage::English;
    $t = $language->text(...);
    $isReturn = $isReturn ?? false;
    $event = $isReturn ? $checkout->checked_in_at : ($checkout->checked_out_at ?? $checkout->created_at);
    $giverPosition = $giver->position?->name ?? $giver_position;
    $receiverPosition = $receiver->position?->name ?? $receiver_position;
    $giverDepartment = $giver->department?->name;
    $receiverDepartment = $receiver->department?->name;
    $parties = [
        [
            'name' => $giver->name,
            'details' => [
                'position' => $giverPosition,
                'department' => $isReturn ? ($checkout->department?->name ?? $giverDepartment) : ($giverDepartment ?? $t('it_department')),
            ],
            'signature' => $giverPosition,
        ],
        [
            'name' => $receiver->name,
            'details' => [
                'position' => $receiverPosition,
                'department' => $isReturn ? ($receiverDepartment ?? $t('it_department')) : ($checkout->department?->name ?? $receiverDepartment),
            ],
            'signature' => $receiverPosition,
        ],
    ];

    $number = $isReturn ? $checkout->return_number : $checkout->handover_number;
    $equipment = $asset->product->name ?? $t('asset');
    $specifications = [
        'brand' => $asset->product->brand->name ?? null,
        'type' => $asset->product->name ?? null,
        'tag' => $asset->asset_tag,
        'specifications' => $asset->specification,
        'serial' => $asset->serial_number,
        'accessories' => $asset->accessories,
        'condition' => $language->condition($isReturn ? ($checkout->condition_report ?? 'Returned') : ($asset->condition_report ?? 'Good')),
        'device' => $asset->device_name,
    ];
    if ($isReturn) {
        if (filled($checkout->checkin_notes)) {
            $specifications['return_notes'] = $checkout->checkin_notes;
        }
    } else {
        $parties[1]['details']['location'] = $checkout->location?->name ?? $asset->location?->name;
        if ($checkout->expected_return_date) {
            $specifications['due'] = $language->date($checkout->expected_return_date);
        }
        if (filled($checkout->checkout_notes)) {
            $specifications['notes'] = $checkout->checkout_notes;
        }
    }

    $terms = $isReturn
        ? [$t('it_returned'), $t('it_custody'), $t('it_inspection'), $t('it_access')]
        : [$t('it_received'), $t('it_use'), $t('it_report'), $t('it_return')];
@endphp
@include('pdf.partials.it-handover')
