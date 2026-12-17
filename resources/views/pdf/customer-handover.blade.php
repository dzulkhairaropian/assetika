<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $number }}</title>
    <style>
        @page { margin: 38pt 42pt; }
        body { font: 10pt/1.45 "DejaVu Sans", sans-serif; color: #1d2939; }
        h1 { font-size: 18pt; margin: 5pt 0; }
        h2 { margin: 15pt 0 3pt; font-size: 10pt; color: #3641f5; text-transform: uppercase; }
        table { border-collapse: collapse; width: 100%; table-layout: fixed; }
        td { padding: 4pt 6pt; border-bottom: 1px solid #e4e7ec; vertical-align: top; overflow-wrap: break-word; }
        td:first-child { width: 28%; color: #475467; }
        .signatures { page-break-inside: avoid; margin-top: 20pt; }
        .signatures td { width: 50%; text-align: center; border: none; color: #1d2939; }
        .signature { padding-top: 54pt; text-decoration: underline; }
        .header { border-bottom: 2pt solid #465fff; padding-bottom: 10pt; }
        .ref { float: right; color: #475467; }
    </style>
</head>
<body>
    @php($record = $placement->handover_snapshot)
    <div class="header">
        <span class="ref">{{ $number }}</span>
        <strong>{{ $record['owner'] }}</strong>
        <h1>Customer Asset {{ $return ? 'RETURN' : 'HANDOVER' }}</h1>
        {{ ($return ? $placement->returned_at : $placement->placed_at)->format('d F Y') }}
        @if($return) &nbsp; / &nbsp; Original handover &nbsp; {{ $placement->handover_number }} @endif
    </div>
    <h2>Parties and location</h2>
    <table>
        <tr><td>Customer / site</td><td>{{ $record['customer'] }} / {{ $record['site'] }}</td></tr>
        <tr><td>Address</td><td>{{ $record['address'] }}</td></tr>
        <tr><td>Customer contact</td><td>{{ $placement->customer_pic }} &middot; {{ $placement->contact }}</td></tr>
        <tr><td>Internal contact</td><td>{{ $record['internal_pic'] }}</td></tr>
    </table>
    <h2>Equipment</h2>
    <table>
        <tr><td>Asset tag</td><td><strong>{{ $record['tag'] }}</strong></td></tr>
        <tr><td>Model / serial</td><td>{{ $record['model'] ?: '-' }} / {{ $record['serial'] ?: '-' }}</td></tr>
        <tr><td>Purpose</td><td>{{ App\Models\AssetPlacement::PURPOSES[$placement->purpose] }}</td></tr>
        @if($placement->instrument)<tr><td>Instrument</td><td>{{ $placement->instrument }}</td></tr>@endif
        @if($return)
            <tr><td>Return condition</td><td>{{ $placement->return_condition }}</td></tr>
        @else
            <tr><td>Expected return</td><td>{{ $record['due'] ? \Illuminate\Support\Carbon::parse($record['due'])->format('d F Y') : 'Open-ended' }}</td></tr>
            @if($placement->notes)<tr><td>Condition / notes</td><td>{{ $placement->notes }}</td></tr>@endif
        @endif
    </table>
    <div class="signatures">
        <p>Both parties acknowledge the {{ $return ? 'return' : 'handover' }} of the equipment listed above.
            Ownership remains with {{ $record['owner'] }}.</p>
        <table>
            <tr><td><strong>{{ $return ? 'Returned by' : 'Handed over by' }}</strong></td><td><strong>Received by</strong></td></tr>
            <tr>
                <td class="signature">{{ $return ? $placement->customer_pic : $record['internal_pic'] }}</td>
                <td class="signature">{{ $return ? $placement->received_by : $placement->customer_pic }}</td>
            </tr>
            <tr><td>{{ $return ? $record['customer'] : $record['owner'] }}</td><td>{{ $return ? $record['owner'] : $record['customer'] }}</td></tr>
        </table>
    </div>
</body>
</html>
