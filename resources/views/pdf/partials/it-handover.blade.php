<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Minutes of {{ $isReturn ? 'Return' : 'Handover' }}</title>
    <style>
        @page {
            margin: 22px 32px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11.5px;
            padding: 0 8px;
            line-height: 1.4;
            color: #111827;
        }

        .logo {
            text-align: left;
            margin-bottom: 4px;
        }

        .company-slogan {
            text-align: right;
            font-size: 10px;
            margin-top: -24px;
        }

        .doc-title {
            text-align: center;
            font-weight: bold;
            margin-top: 10px;
            font-size: 14px;
            text-transform: uppercase;
        }

        .doc-number {
            text-align: center;
            margin-bottom: 12px;
            font-size: 11.5px;
        }

        table.info-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.info-table td {
            padding: 1px 8px 1px 0 !important;
            line-height: 1.25;
            vertical-align: top;
        }

        .section-title {
            font-weight: bold;
            margin-top: 4px;
        }

        .spec-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        .spec-table td {
            padding: 1.5px 4px 1.5px 0 !important;
            line-height: 1.22;
            vertical-align: top;
        }

        .terms-block {
            margin-top: 8px;
        }

        .terms-list {
            margin: 3px 0 6px 0;
            padding-left: 18px;
        }

        .terms-list li {
            font-size: 10.5px;
            line-height: 1.3;
            margin-bottom: 2px;
        }

        .signature-area {
            margin-top: 10px;
            width: 100%;
        }

        td {
            overflow-wrap: break-word;
        }

        .signature-area, .terms-block {
            page-break-inside: avoid;
        }

        .sig-space {
            height: 44px;
        }
    </style>
</head>

<body>
    <div class="logo">
        <img src="{{ public_path('images/diastikalogo.png') }}" height="68px" />
        <div class="company-slogan">
            Your Partner for Best Solution
        </div>
    </div>

    <div class="doc-title">{{ $isReturn ? 'MINUTES OF RETURN' : 'MINUTES OF HANDOVER' }}</div>
    <div class="doc-number">{{ $number }}</div>

    <p style="margin: 0 0 8px 0;">
        On <strong>{{ $day }}, {{ $date }} {{ $month }} {{ $year }}</strong>, the following parties recorded the
        {{ $isReturn ? 'return' : 'handover' }} of <strong>{{ $equipment }}</strong>.
    </p>

    @foreach($parties as $party)
        @if($loop->last)
            <div class="section-title" style="margin-top: 6px;">With</div>
        @endif
        <table class="info-table">
            @foreach(['Name' => $party['name']] + $party['details'] as $label => $value)
                <tr>
                    <td style="width: 90px;">{{ $label }}</td>
                    <td>: {{ filled($value) ? $value : '-' }}</td>
                </tr>
            @endforeach
        </table>
        <div class="section-title">
            @if($loop->first)
                {{ $isReturn ? 'As a FIRST PARTY (The Returner),' : 'As a FIRST PARTY,' }}
            @else
                {{ $isReturn ? 'As a SECOND PARTY (The Receiver),' : 'As a SECOND PARTY,' }}
            @endif
        </div>
    @endforeach

    <div class="section-title" style="margin-top: 8px;">Asset Specifications:</div>
    <table class="spec-table">
        @foreach($specifications as $label => $value)
            <tr>
                <td style="width: 20px;">{{ $loop->iteration }}.</td>
                <td style="width: 125px;">{{ $label }}</td>
                <td>: {{ filled($value) ? $value : '-' }}</td>
            </tr>
        @endforeach
    </table>

    <div class="terms-block">
        <div class="section-title" style="font-size: 11px; text-transform: uppercase;">TERMS &amp; {{ $isReturn ? 'RETURN' : 'HANDOVER' }} AGREEMENT</div>
        <ol class="terms-list">
            @foreach($terms as $term)
                <li>{{ $term }}</li>
            @endforeach
        </ol>
    </div>

    <p style="margin: 4px 0 6px 0;">Thus, the {{ $isReturn ? 'Return' : 'Handover' }} Minutes are made and used as they should.</p>

    @php
        $manager = [$it_manager_name ?? 'Afrizal Rajab', $it_manager_position ?? 'IT Manager'];
        $supervisor = [$supervisor_name ?? null, $supervisor_position ?? 'Supervisor'];
        $witnesses ??= $isReturn ? [$supervisor, $manager] : [$manager, $supervisor];
    @endphp
    <div class="signature-area">
        <table style="width: 100%; border: none; border-collapse: collapse; table-layout: fixed;">
            <tr>
                @foreach($parties as $party)
                    <td style="width: 50%; text-align: center; vertical-align: top; border: none; padding: 0;">
                        {{ $loop->last ? 'The Receiver,' : ($isReturn ? 'The Returner,' : 'The Submitted,') }}
                        <div class="sig-space"></div>
                        <div style="font-weight: bold; text-decoration: underline;">({{ $party['name'] }})</div>
                        <div style="font-size: 10.5px; color: #4b5563;">{{ $party['signature'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
        @if($witnesses)
            <div style="text-align: center; padding-top: 10px; padding-bottom: 2px;">
                <strong style="text-transform: uppercase; font-size: 11px;">Knowing</strong>
            </div>
            <table style="width: 100%; border: none; border-collapse: collapse; table-layout: fixed;">
                <tr>
                    @foreach($witnesses as [$name, $position])
                        <td style="width: {{ 100 / count($witnesses) }}%; text-align: center; vertical-align: top; border: none; padding: 0;">
                            @if(filled($name))
                                <div class="sig-space"></div>
                                <div style="font-weight: bold; text-decoration: underline;">({{ $name }})</div>
                                <div style="font-size: 10.5px; color: #4b5563;">{{ $position }}</div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </table>
        @endif
    </div>
</body>
</html>
