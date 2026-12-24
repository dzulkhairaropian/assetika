@php
    $language ??= \App\Support\HandoverLanguage::English;
    $t = $language->text(...);
@endphp
<!DOCTYPE html>
<html lang="{{ $language->value }}">

<head>
    <meta charset="utf-8">
    <title>{{ $t('ga_return') }}</title>
    <style>
        @page {
            margin: 12mm 14mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        .logo {
            text-align: left;
            margin-bottom: 2px;
        }

        .company-slogan {
            text-align: right;
            font-size: 9px;
            margin-top: -24px;
        }

        .doc-title {
            text-align: center;
            font-weight: bold;
            margin-top: 8px;
            font-size: 14px;
            text-transform: uppercase;
        }

        .doc-number {
            text-align: center;
            margin-bottom: 10px;
            font-size: 11px;
        }

        table.info-table td {
            padding: 2px 4px 2px 0;
            line-height: 1.35;
        }

        .section-title {
            margin: 5px 0;
            font-weight: bold;
        }

        .spec-table {
            width: 100%;
            border-collapse: collapse;
        }

        .spec-table td {
            padding: 2px 4px 2px 0;
            line-height: 1.35;
            vertical-align: top;
        }

        table.info-table, .signature-area {
            width: 100%;
            border-collapse: collapse;
        }

        table.info-table td:first-child { width: 115px; }
        .spec-table td:first-child { width: 24px; }
        .spec-table td:nth-child(2) { width: 150px; }
        .signature-area { margin-top: 16px; table-layout: fixed; }
        .signature-area td { text-align: center; vertical-align: top; }
        .signature-name { margin-top: 58px; font-weight: bold; text-decoration: underline; }
        td { overflow-wrap: break-word; }

        p {
            margin: 6px 0;
        }

        .no-break {
            page-break-inside: avoid;
        }

        footer {
            margin-top: 20px;
            font-size: 9px;
            line-height: 1.3;
        }
    </style>
</head>

<body>

    <div class="logo">
        <img src="{{ public_path('images/diastikalogo.png') }}" height="82px" />
        <div class="company-slogan">
            Your Partner for Best Solution
        </div>
    </div>

    <div class="doc-title">{{ $t('ga_return') }}</div>
    <div class="doc-number">{{ $t('handover_ref') }} · {{ $assignment->handover_number }}</div>

    <p class="no-break">
        {{ $t('on') }} <strong>{{ $language->date($assignment->returned_at, 'l, d F Y') }}</strong>,
        {{ $t('return_intro') }} <strong>{{ $asset->name }}</strong>.
    </p>

    <table class="info-table">
        <tr>
            <td>{{ $t('name') }}</td>
            <td>: {{ $assignment->user?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $t('position') }}</td>
            <td>: {{ $assignment->user?->position?->name ?? '-' }}</td>
        </tr>
    </table>
    <div class="section-title">{{ $t('first_return') }}</div>

    <div class="section-title">{{ $t('with') }}</div>
    <table class="info-table">
        <tr>
            <td>{{ $t('name') }}</td>
            <td>: {{ $assignment->checkedInByUser?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $t('position') }}</td>
            <td>: {{ $assignment->checkedInByUser?->position?->name ?? '-' }}</td>
        </tr>
    </table>
    <div class="section-title">{{ $t('second_return') }}</div>

    @php
        $specNo = 1;
        $vehicle = $asset->vehicle;
    @endphp
    <div class="section-title" style="margin-top: 8px">{{ $t('asset_specs') }}:</div>
    <table class="spec-table no-break">
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('asset_name') }}</td>
            <td>: {{ $asset->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('quantity') }}</td>
            <td>: {{ $asset->qty ?? 1 }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('category') }}</td>
            <td>: {{ $asset->category->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('model') }}</td>
            <td>: {{ $asset->brand ?? '-' }} / {{ $asset->model ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('code') }}</td>
            <td>: {{ $asset->asset_code ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('inventory_number') }}</td>
            <td>: {{ $asset->inventory_number ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('serial') }}</td>
            <td>: {{ $asset->serial_number ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>{{ $t('condition_returned') }}</td>
            <td>: {{ $language->condition($assignment->condition_on_return) ?? '-' }}</td>
        </tr>
        @if($vehicle)
            @if($vehicle->license_plate)
                <tr>
                    <td>{{ $specNo++ }}.</td>
                    <td>{{ $t('plate') }}</td>
                    <td>: {{ $vehicle->license_plate }}</td>
                </tr>
            @endif
            @if($vehicle->chassis_number)
                <tr>
                    <td>{{ $specNo++ }}.</td>
                    <td>{{ $t('chassis') }}</td>
                    <td>: {{ $vehicle->chassis_number }}</td>
                </tr>
            @endif
            @if($vehicle->engine_number)
                <tr>
                    <td>{{ $specNo++ }}.</td>
                    <td>{{ $t('engine') }}</td>
                    <td>: {{ $vehicle->engine_number }}</td>
                </tr>
            @endif
            @if($vehicle->bpkb_number)
                <tr>
                    <td>{{ $specNo++ }}.</td>
                    <td>{{ $t('bpkb') }}</td>
                    <td>: {{ $vehicle->bpkb_number }}</td>
                </tr>
            @endif
            @if($vehicle->stnk_number)
                <tr>
                    <td>{{ $specNo++ }}.</td>
                    <td>{{ $t('stnk') }}</td>
                    <td>: {{ $vehicle->stnk_number }}</td>
                </tr>
            @endif
            @if($vehicle->tax_due_date)
                <tr>
                    <td>{{ $specNo++ }}.</td>
                    <td>{{ $t('tax_due') }}</td>
                    <td>: {{ $language->date($vehicle->tax_due_date) }}</td>
                </tr>
            @endif
        @endif
    </table>

    @if($assignment->checkin_notes)
        <p class="no-break"><strong>{{ $t('additional_notes') }}:</strong> {{ $assignment->checkin_notes }}</p>
    @endif

    <p>{{ $t('ga_received') }}</p>

    <table class="signature-area no-break">
        <tr>
            <td>
                {{ $t('returner') }}
                <div class="signature-name">({{ $assignment->user?->name ?? '-' }})</div>
            </td>
            <td>{{ $t('knowing') }}</td>
            <td>
                {{ $t('receiver') }}
                <div class="signature-name">({{ $assignment->checkedInByUser?->name ?? '-' }})</div>
            </td>
        </tr>
    </table>

    <footer class="no-break">
        Jalan Rawa Gelam V Blok L, Kav 11-13, Gedung Etana Lantai 3,<br>
        Kelurahan Jatinegara, Kecamatan Cakung, Jakarta Timur,<br>
        DKI Jakarta, 13930<br>
        T: (+62) 21 38865038 - 38865045 - 38865047<br>
        E: customer.service@diastika.co.id &nbsp;&nbsp; www.diastika.co.id
    </footer>

</body>

</html>
