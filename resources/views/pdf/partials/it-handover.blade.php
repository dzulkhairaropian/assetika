<!DOCTYPE html>
<html lang="{{ $language->value }}">

<head>
    <meta charset="utf-8">
    <title>{{ $t($isReturn ? 'return' : 'handover') }}</title>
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

    <div class="doc-title">{{ $t($isReturn ? 'return' : 'handover') }}</div>
    <div class="doc-number">{{ $number }}</div>

    <p style="margin: 0 0 8px 0;">
        {{ $t('on') }} <strong>{{ $language->date($event, 'l, d F Y') }}</strong>,
        {{ $t($isReturn ? 'return_intro' : 'intro') }} <strong>{{ $equipment }}</strong>.
    </p>

    @foreach($parties as $party)
        @if($loop->last)
            <div class="section-title" style="margin-top: 6px;">{{ $t('with') }}</div>
        @endif
        <table class="info-table">
            @foreach(['name' => $party['name']] + $party['details'] as $label => $value)
                <tr>
                    <td style="width: 90px;">{{ $t($label) }}</td>
                    <td>: {{ filled($value) ? $value : '-' }}</td>
                </tr>
            @endforeach
        </table>
        <div class="section-title">
            @if($loop->first)
                {{ $t($isReturn ? 'first_return' : 'first') }}
            @else
                {{ $t($isReturn ? 'second_return' : 'second') }}
            @endif
        </div>
    @endforeach

    <div class="section-title" style="margin-top: 8px;">{{ $t('asset_specs') }}:</div>
    <table class="spec-table">
        @foreach($specifications as $label => $value)
            <tr>
                <td style="width: 20px;">{{ $loop->iteration }}.</td>
                <td style="width: 125px;">{{ $t($label) }}</td>
                <td>: {{ filled($value) ? $value : '-' }}</td>
            </tr>
        @endforeach
    </table>

    <div class="terms-block">
        <div class="section-title" style="font-size: 11px; text-transform: uppercase;">{{ $t($isReturn ? 'return_agreement' : 'agreement') }}</div>
        <ol class="terms-list">
            @foreach($terms as $term)
                <li>{{ $term }}</li>
            @endforeach
        </ol>
    </div>

    <p style="margin: 4px 0 6px 0;">{{ $t($isReturn ? 'return_closing' : 'closing') }}</p>

    @php
        $manager = [$it_manager_name ?? 'Afrizal Rajab', $it_manager_position ?? $t('it_manager')];
        $supervisor = [$supervisor_name ?? null, $supervisor_position ?? $t('supervisor')];
        $witnesses ??= $isReturn ? [$supervisor, $manager] : [$manager, $supervisor];
    @endphp
    <div class="signature-area">
        <table style="width: 100%; border: none; border-collapse: collapse; table-layout: fixed;">
            <tr>
                @foreach($parties as $party)
                    <td style="width: 50%; text-align: center; vertical-align: top; border: none; padding: 0;">
                        {{ $t($loop->last ? 'receiver' : ($isReturn ? 'returner' : 'sender')) }}
                        <div class="sig-space"></div>
                        <div style="font-weight: bold; text-decoration: underline;">({{ $party['name'] }})</div>
                        <div style="font-size: 10.5px; color: #4b5563;">{{ $party['signature'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
        @if($witnesses)
            <div style="text-align: center; padding-top: 10px; padding-bottom: 2px;">
                <strong style="text-transform: uppercase; font-size: 11px;">{{ $t('knowing') }}</strong>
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
