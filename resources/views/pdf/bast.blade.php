<!DOCTYPE html>
<html>

<head>
    <title>Minutes of Handover</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            padding: 5px 20px;
            line-height: 1.6;
        }

        .logo {
            text-align: left;
            margin-bottom: 5px;
        }

        .company-slogan {
            text-align: right;
            font-size: 10px;
            margin-top: -30px;
        }

        .doc-title {
            text-align: center;
            font-weight: bold;
            margin-top: 20px;
            font-size: 15px;
            text-transform: uppercase;
        }

        .doc-number {
            text-align: center;
            margin-bottom: 25px;
        }

        table.info-table td {
            padding: 0px 0 !important;
            line-height: 1.2;
        }

        .section-title {
            font-weight: bold;
        }

        .spec-table {
            width: 100%;
            border-collapse: collapse;
        }

        .spec-table td {
            padding: 0px !important;
            line-height: 1.15;
            vertical-align: top;
        }

        .signature-area {
            margin-top: 10px;
            width: 100%;
        }

        .signature-box {
            width: 32%;
            text-align: center;
            float: left;
        }

        .signature-name {
            margin-top: 45px;
            font-weight: bold;
            text-decoration: underline;
        }

        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }

        footer {
            margin-top: 80px;
            font-size: 10px;
        }
    </style>
</head>

<body>
    @php
        $handoverDate = $checkout->checked_out_at ?? $checkout->created_at ?? now();
        $specNo = 8;
    @endphp

    <div class="logo">
        <img src="{{ public_path('images/diastikalogo.png') }}" height="100px" />
        <div class="company-slogan">
            Your Partner for Best Solution
        </div>
    </div>

    <div class="doc-title">MINUTES OF HANDOVER</div>
    <div class="doc-number">
        No.{{ $sequence_number }}/IT/{{ $company_code }}/HD/{{ $handoverDate->format('m') }}/{{ $handoverDate->format('Y') }}
    </div>

    <p>On the day <strong>{{ $day }}</strong> date <strong>{{ $date }}</strong> months
        <strong>{{ $month }}</strong>
        in
        <strong>{{ $year }}</strong> the handover of <strong>{{ $asset->product->name ?? 'Asset' }}</strong> has
        been carried
        out
        well between:
    </p>

    <table class="info-table" style="margin-top: -10px">
        <tr>
            <td>Name</td>
            <td>: {{ $giver->name }}</td>
        </tr>
        <tr>
            <td>Position</td>
            <td>:
                @if ($giver->position)
                    {{ $giver->position->name }}
                @else
                    {{ $giver_position }}
                @endif
            </td>
        </tr>
        <tr>
            <td>Department</td>
            <td>: {{ $giver->department?->name ?? 'IT Department' }}</td>
        </tr>
    </table>
    <div class="section-title">As a FIRST PARTY,</div>

    <div class="section-title">With</div>
    <table class="info-table">
        <tr>
            <td>Name</td>
            <td>: {{ $receiver->name }}</td>
        </tr>
        <tr>
            <td>Position</td>
            <td>:
                @if ($receiver->position)
                    {{ $receiver->position->name }}
                @else
                    {{ $receiver_position }}
                @endif
            </td>
        </tr>
        <tr>
            <td>Department</td>
            <td>: {{ $checkout->department?->name ?? $receiver->department?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>Location</td>
            <td>: {{ $checkout->location?->name ?? $asset->location?->name ?? '-' }}</td>
        </tr>
    </table>
    <div class="section-title">As a SECOND PARTY,</div>

    <div class="section-title" style="margin-top: 10px">Asset Specifications:</div>
    <table class="spec-table">
        <tr>
            <td>1.</td>
            <td>Brand</td>
            <td>: {{ $asset->product->brand->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>2.</td>
            <td>Type</td>
            <td>: {{ $asset->product->name ?? '-' }}</td>
        </tr>
        <tr>
            <td>3.</td>
            <td>Asset Tag</td>
            <td>: {{ $asset->asset_tag }}</td>
        </tr>
        <tr>
            <td>4.</td>
            <td>Specifications</td>
            <td>: {{ $asset->specification ?? '-' }}</td>
        </tr>
        <tr>
            <td>5.</td>
            <td>Serial Number</td>
            <td>: {{ $asset->serial_number ?? '-' }}</td>
        </tr>
        <tr>
            <td>6.</td>
            <td>Completeness</td>
            <td>: {{ $asset->accessories ?? '-' }}</td>
        </tr>
        <tr>
            <td>7.</td>
            <td>Condition</td>
            <td>: {{ $asset->condition_report ?? 'Good' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>Device Name</td>
            <td>: {{ $asset->device_name ?? '-' }}</td>
        </tr>
        <tr>
            <td>{{ $specNo++ }}.</td>
            <td>Operating System</td>
            <td>: {{ $asset->operatingSystem?->name ?? '-' }}</td>
        </tr>
        @if($checkout->expected_return_date)
            <tr>
                <td>{{ $specNo++ }}.</td>
                <td>Expected Return</td>
                <td>: {{ $checkout->expected_return_date->format('d M Y') }}</td>
            </tr>
        @endif
        @if(!empty($checkout->checkout_notes))
            <tr>
                <td>{{ $specNo++ }}.</td>
                <td>Notes</td>
                <td>: {{ $checkout->checkout_notes }}</td>
            </tr>
        @endif
    </table>

    <p>Thus, the Handover Minutes are made and used as they should.</p>

    <div class="signature-area clearfix" style="margin-top: 15px;">
        <table style="width: 100%; border: none; border-collapse: collapse;">
            <tr>
                <td style="width: 50%; text-align: center; vertical-align: top; border: none; padding: 0;">
                    The Submitted,<br><br><br><br><br>
                    <div style="font-weight: bold; text-decoration: underline;">({{ $giver->name }})</div>
                    <div style="font-size: 11px; color: #4b5563;">{{ $giver->position?->name ?? $giver_position ?? '' }}</div>
                </td>
                <td style="width: 50%; text-align: center; vertical-align: top; border: none; padding: 0;">
                    The Receiver,<br><br><br><br><br>
                    <div style="font-weight: bold; text-decoration: underline;">({{ $receiver->name }})</div>
                    <div style="font-size: 11px; color: #4b5563;">{{ $receiver->position?->name ?? $receiver_position ?? '' }}</div>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: center; border: none; padding-top: 20px; padding-bottom: 5px;">
                    <strong style="text-transform: uppercase; font-size: 12px;">Knowing</strong>
                </td>
            </tr>
            <tr>
                <td style="width: 50%; text-align: center; vertical-align: top; border: none; padding: 0;">
                    <br><br><br><br>
                    <div style="font-weight: bold; text-decoration: underline;">({{ $it_manager_name ?? 'Afrizal Rajab' }})</div>
                    <div style="font-size: 11px; color: #4b5563;">{{ $it_manager_position ?? 'IT Manager' }}</div>
                </td>
                <td style="width: 50%; text-align: center; vertical-align: top; border: none; padding: 0;">
                    @if(!empty($supervisor_name))
                        <br><br><br><br>
                        <div style="font-weight: bold; text-decoration: underline;">({{ $supervisor_name }})</div>
                        <div style="font-size: 11px; color: #4b5563;">{{ $supervisor_position ?? 'Supervisor' }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <footer>
        Jalan Rawa Gelam V Blok L, Kav 11-13, Gedung Etana Lantai 3,<br>
        Kelurahan Jatinegara, Kecamatan Cakung, Jakarta Timur,<br>
        DKI Jakarta, 13930<br>
        T: (+62) 21 38865038 - 38865045 - 38865047<br>
        E: customer.service@diastika.co.id &nbsp;&nbsp; www.diastika.co.id
    </footer>

</body>

</html>
