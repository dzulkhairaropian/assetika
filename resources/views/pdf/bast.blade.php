<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Minutes of Handover</title>
    <style>
        @page {
            margin: 26px 34px 26px 34px;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #111827;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        /* Letterhead */
        .letterhead {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #111827;
            margin-bottom: 14px;
        }
        .letterhead td {
            vertical-align: bottom;
            padding-bottom: 8px;
        }
        .company-block {
            text-align: right;
        }
        .company-name {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #111827;
            text-transform: uppercase;
        }
        .company-dept {
            font-size: 9px;
            color: #4b5563;
            margin-top: 2px;
        }

        /* Document Title */
        .title-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .title-row td {
            vertical-align: middle;
        }
        .doc-title {
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #111827;
        }
        .doc-subtitle {
            font-size: 9px;
            color: #4b5563;
            margin-top: 1px;
        }
        .doc-meta-box {
            text-align: right;
            font-size: 9.5px;
            color: #111827;
        }
        .doc-no-value {
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
            font-size: 10px;
        }

        .intro-text {
            font-size: 9.5px;
            color: #1f2937;
            margin: 0 0 10px 0;
            line-height: 1.45;
        }

        /* Section Label */
        .section-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #111827;
            border-bottom: 1px solid #111827;
            padding-bottom: 3px;
            margin: 11px 0 6px 0;
        }

        /* Standard Corporate Grid Tables */
        .form-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .form-grid td {
            border: 1px solid #9ca3af;
            padding: 5px 7px;
            font-size: 9.5px;
            vertical-align: top;
        }
        .form-grid td.label-cell {
            width: 17%;
            background-color: #f3f4f6;
            color: #374151;
            font-weight: bold;
        }
        .form-grid td.val-cell {
            width: 33%;
            color: #111827;
        }

        /* Asset Summary Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .items-table th {
            border: 1px solid #6b7280;
            background-color: #f3f4f6;
            color: #111827;
            font-size: 8.8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 6px;
            text-align: left;
        }
        .items-table td {
            border: 1px solid #9ca3af;
            padding: 6px;
            font-size: 9.5px;
            color: #111827;
            vertical-align: middle;
        }
        .text-center {
            text-align: center;
        }
        .mono {
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
        }

        /* Terms */
        .terms-list {
            margin: 4px 0 10px 0;
            padding-left: 16px;
        }
        .terms-list li {
            font-size: 9px;
            color: #374151;
            margin-bottom: 2px;
            line-height: 1.38;
        }

        /* Classic Corporate Signatures */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .sig-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 4px 12px;
        }
        .sig-role {
            font-size: 9.5px;
            color: #374151;
            margin-bottom: 46px;
        }
        .sig-knowing-heading {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #111827;
            padding-top: 12px;
            padding-bottom: 4px;
        }
        .sig-name {
            font-size: 10px;
            font-weight: bold;
            color: #111827;
            text-decoration: underline;
        }
        .sig-title {
            font-size: 8.8px;
            color: #4b5563;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    @php
        $handoverDate = $checkout->checked_out_at ?? $checkout->created_at ?? now();
        $docSeqNo = 'No.'.$sequence_number.'/IT/'.$company_code.'/HD/'.$handoverDate->format('m').'/'.$handoverDate->format('Y');
        $giverDept = $giver->department?->name ?? 'IT Department';
        $receiverDept = $checkout->department?->name ?? $receiver->department?->name ?? '—';
        $handoverLocation = $checkout->location?->name ?? $asset->location?->name ?? '—';
    @endphp

    <!-- Letterhead -->
    <table class="letterhead">
        <tr>
            <td style="width: 45%;">
                @if(file_exists(public_path('images/diastikalogo.png')))
                    <img src="{{ public_path('images/diastikalogo.png') }}" height="44" alt="Company Logo">
                @else
                    <strong style="font-size: 14px;">ASSETIKA</strong>
                @endif
            </td>
            <td style="width: 55%;" class="company-block">
                <div class="company-name">PT. Diastika Biotekindo Tbk</div>
                <div class="company-dept">IT Asset Management &bull; Your Partner for Best Solution</div>
            </td>
        </tr>
    </table>

    <!-- Document Title & Reference -->
    <table class="title-row">
        <tr>
            <td style="width: 56%;">
                <div class="doc-title">Minutes of Handover</div>
                <div class="doc-subtitle">Berita Acara Serah Terima Aset IT (BAST Checkout)</div>
            </td>
            <td style="width: 44%;" class="doc-meta-box">
                <div>Document No: <span class="doc-no-value">{{ $docSeqNo }}</span></div>
                <div style="font-size: 8.8px; color: #4b5563; margin-top: 2px;">Handover Date: {{ $handoverDate->format('d M Y, H:i') }}</div>
            </td>
        </tr>
    </table>

    <p class="intro-text">
        On <strong>{{ $day }}</strong>, <strong>{{ $date }} {{ $month }} {{ $year }}</strong>, an official IT asset handover for
        <strong>{{ trim(($asset->product?->brand?->name ?? '').' '.($asset->product?->model ?? $asset->product?->name ?? 'IT Asset')) }}</strong>
        has been executed between the following parties:
    </p>

    <!-- 1. Parties -->
    <div class="section-label">Parties Involved</div>
    <table class="form-grid">
        <tr>
            <td class="label-cell">First Party (Giver)</td>
            <td class="val-cell"><strong>{{ $giver->name }}</strong></td>
            <td class="label-cell">Second Party (Receiver)</td>
            <td class="val-cell"><strong>{{ $receiver->name }}</strong></td>
        </tr>
        <tr>
            <td class="label-cell">Position</td>
            <td class="val-cell">{{ $giver->position?->name ?? $giver_position }}</td>
            <td class="label-cell">Position</td>
            <td class="val-cell">{{ $receiver->position?->name ?? $receiver_position }}</td>
        </tr>
        <tr>
            <td class="label-cell">Department</td>
            <td class="val-cell">{{ $giverDept }}</td>
            <td class="label-cell">Department</td>
            <td class="val-cell">{{ $receiverDept }}</td>
        </tr>
        <tr>
            <td class="label-cell">Email</td>
            <td class="val-cell">{{ $giver->email ?? '—' }}</td>
            <td class="label-cell">Email / Location</td>
            <td class="val-cell">{{ $receiver->email ?? '—' }} &bull; {{ $handoverLocation }}</td>
        </tr>
    </table>

    <!-- 2. Asset Summary & Technical Specifications -->
    <div class="section-label">Handed Over Equipment Details</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 22%;">Asset Tag</th>
                <th style="width: 28%;">Brand &amp; Model</th>
                <th style="width: 14%;">Category</th>
                <th style="width: 20%;">Serial Number (S/N)</th>
                <th style="width: 6%;" class="text-center">Qty</th>
                <th style="width: 10%;">Condition</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="mono">{{ $asset->asset_tag }}</td>
                <td>{{ trim(($asset->product?->brand?->name ?? '').' '.($asset->product?->model ?? $asset->product?->name ?? '—')) }}</td>
                <td>{{ $asset->product?->category?->name ?? '—' }}</td>
                <td class="mono">{{ $asset->serial_number ?: '—' }}</td>
                <td class="text-center">1</td>
                <td>{{ $asset->condition_report ?? 'Good' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="form-grid">
        <tr>
            <td class="label-cell">Device Hostname</td>
            <td class="val-cell mono">{{ $asset->device_name ?: '—' }}</td>
            <td class="label-cell">Operating System</td>
            <td class="val-cell">{{ $asset->operatingSystem?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Specifications</td>
            <td class="val-cell" colspan="3">{{ $asset->specification ?: '—' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Completeness / Acc.</td>
            <td class="val-cell">{{ $asset->accessories ?: '—' }}</td>
            <td class="label-cell">Assignment Term</td>
            <td class="val-cell">{{ $checkout->expected_return_date ? 'Temporary (Due '.$checkout->expected_return_date->format('d M Y').')' : 'Standard Operational Assignment' }}</td>
        </tr>
        @if(!empty($checkout->checkout_notes))
            <tr>
                <td class="label-cell">Handover Notes</td>
                <td class="val-cell" colspan="3">{{ $checkout->checkout_notes }}</td>
            </tr>
        @endif
    </table>

    <!-- 3. Terms -->
    <div class="section-label">Terms &amp; Handover Agreement</div>
    <ol class="terms-list">
        <li>The Second Party confirms receipt of the above IT asset and all listed completeness/accessories in good working condition.</li>
        <li>The asset shall be used strictly for official company operations and must not be transferred or lent to third parties without IT approval.</li>
        <li>Any hardware damage, malfunction, or loss occurring during custody must be reported immediately to IT Support.</li>
        <li>The asset and all accessories must be returned to IT Support upon role transfer, employment termination, or hardware replacement.</li>
    </ol>

    <!-- Signatures -->
    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-role">Submitted By (First Party),</div>
                <div class="sig-name">({{ $giver->name }})</div>
                <div class="sig-title">{{ $giver->position?->name ?? $giver_position }}</div>
            </td>
            <td>
                <div class="sig-role">Received By (Second Party),</div>
                <div class="sig-name">({{ $receiver->name }})</div>
                <div class="sig-title">{{ $receiver->position?->name ?? $receiver_position }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="2" class="sig-knowing-heading">Knowing &amp; Approved By</td>
        </tr>
        <tr>
            <td @if(empty($supervisor_name)) colspan="2" @endif>
                <div class="sig-role" style="margin-bottom: 42px;">&nbsp;</div>
                <div class="sig-name">({{ $it_manager_name ?? 'Afrizal Rajab' }})</div>
                <div class="sig-title">{{ $it_manager_position ?? 'IT Manager' }}</div>
            </td>
            @if(!empty($supervisor_name))
                <td>
                    <div class="sig-role" style="margin-bottom: 42px;">&nbsp;</div>
                    <div class="sig-name">({{ $supervisor_name }})</div>
                    <div class="sig-title">{{ $supervisor_position ?? 'Supervisor' }}</div>
                </td>
            @endif
        </tr>
    </table>
</body>
</html>
