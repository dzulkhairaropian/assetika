@php
    $language ??= \App\Support\HandoverLanguage::English;
    $t = $language->text(...);
@endphp
<!DOCTYPE html>
<html lang="{{ $language->value }}">
<head>
    <meta charset="utf-8">
    <title>{{ $t('ga_heading') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; padding: 10px 20px; line-height: 1.5; }
        .logo { text-align: left; margin-bottom: 5px; }
        .company-slogan { text-align: right; font-size: 10px; margin-top: -30px; }
        .doc-title { text-align: center; font-weight: bold; margin-top: 15px; font-size: 16px; text-transform: uppercase; }
        .doc-number { text-align: center; margin-bottom: 20px; font-size: 12px; color: #4b5563; }
        table.info-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.info-table td { padding: 4px 0; vertical-align: top; }
        .section-title { font-weight: bold; margin-top: 15px; margin-bottom: 5px; font-size: 14px; }
        .spec-table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 20px; }
        .spec-table th, .spec-table td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
        .spec-table th { background-color: #f3f4f6; font-size: 12px; }
        .signature-area { margin-top: 24px; width: 100%; table-layout: fixed; page-break-inside: avoid; }
        .signature-box { text-align: center; vertical-align: top; overflow-wrap: break-word; }
        .signature-name { margin-top: 55px; font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>

    <div class="logo">
        <img src="{{ public_path('images/diastikalogo.png') }}" height="40" alt="Logo">
    </div>
    <div class="company-slogan">
        <b>{{ $t('ga_heading') }}</b>
    </div>

    <div class="doc-title">{{ $t('ga_title') }}</div>
    <div class="doc-number">No. {{ $assignment->handover_number }}</div>

    <p>{{ $t('on') }} <b>{{ $language->date($assignment->assigned_at, 'l, d F Y') }}</b>, {{ $t('ga_intro') }}:</p>

    <table class="info-table">
        <tr>
            <td width="30%"><b>{{ $t('issued_by') }}</b></td>
            <td width="3%">:</td>
            <td>{{ $assignment->checkedOutByUser->name ?? 'Admin GA' }}</td>
        </tr>
        <tr>
            <td>{{ $t('unit') }}</td>
            <td>:</td>
            <td>{{ $t('ga_unit') }}</td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td width="30%"><b>{{ $t('received_by') }}</b></td>
            <td width="3%">:</td>
            <td>{{ $assignment->user->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $t('email_dept') }}</td>
            <td>:</td>
            <td>{{ $assignment->user->email ?? '-' }} ({{ $assignment->user->department->name ?? '-' }})</td>
        </tr>
    </table>

    <p>{{ $t('ga_statement') }}</p>

    <table class="spec-table">
        <thead>
            <tr>
                <th>{{ $t('code') }}</th>
                <th>{{ $t('description') }}</th>
                <th>{{ $t('classification') }}</th>
                <th>{{ $t('plate_serial') }}</th>
                <th>{{ $t('handover_date') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><b>{{ $asset->asset_code }}</b></td>
                <td>{{ $asset->name }} {{ $asset->brand ? '('.$asset->brand.' '.$asset->model.')' : '' }}</td>
                <td>{{ $asset->category->name ?? '-' }} / {{ $asset->subcategory->name ?? '-' }}</td>
                <td>{{ $asset->vehicle->license_plate ?? $asset->serial_number ?? '-' }}</td>
                <td>{{ $language->date($assignment->assigned_at) }}</td>
            </tr>
        </tbody>
    </table>

    @if($assignment->notes)
        <p><b>{{ $t('special_notes') }}:</b> {{ $assignment->notes }}</p>
    @endif

    <p style="font-size: 11px; color: #6b7280; margin-top: 15px;">
        * {{ $t('care') }}
    </p>

    <table class="signature-area"><tr>
        <td class="signature-box">
            <p>{{ $t('issued') }}</p>
            <div class="signature-name">{{ $assignment->checkedOutByUser->name ?? 'Admin GA' }}</div>
            <p style="font-size: 10px; color: #6b7280;">{{ $t('ga_team') }}</p>
        </td>
        <td class="signature-box">
            <p>{{ $t('recipient') }}</p>
            <div class="signature-name">{{ $assignment->user->name ?? $t('recipient_name') }}</div>
            <p style="font-size: 10px; color: #6b7280;">{{ $t('in_use') }}</p>
        </td>
        <td class="signature-box">
            <p>{{ $t('acknowledged') }}</p>
            <div class="signature-name">{{ $t('ga_head') }}</div>
            <p style="font-size: 10px; color: #6b7280;">{{ $t('management') }}</p>
        </td>
    </tr></table>

</body>
</html>
