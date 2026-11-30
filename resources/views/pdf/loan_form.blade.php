<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Equipment Loan Form</title>
    <style>
        @page {
            margin: 22px 28px 22px 28px;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .top-accent {
            height: 4px;
            background-color: #465fff;
            margin-bottom: 12px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1.5px solid #cbd5e1;
            margin-bottom: 12px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 10px;
        }
        .brand-title {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.3px;
            margin-top: 4px;
        }
        .brand-sub {
            font-size: 8.5px;
            color: #64748b;
        }
        .doc-badge {
            text-align: right;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #0f172a;
            margin: 0;
        }
        .doc-subtitle {
            font-size: 9.5px;
            color: #475569;
            margin: 1px 0 6px 0;
        }
        .doc-number {
            display: inline-block;
            background-color: #eef2ff;
            border: 1px solid #c7d2fe;
            border-radius: 4px;
            padding: 3px 10px;
            font-family: "Courier New", Courier, monospace;
            font-size: 9.5px;
            font-weight: bold;
            color: #312e81;
        }
        .section-heading {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #0f172a;
            background-color: #f1f5f9;
            border-left: 3.5px solid #465fff;
            padding: 5px 9px;
            margin: 11px 0 7px 0;
        }
        .meta-layout {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .meta-layout > tbody > tr > td.meta-col {
            width: 49%;
            vertical-align: top;
            border: 1px solid #e2e8f0;
            background-color: #fafbfc;
            padding: 7px 10px;
        }
        .meta-layout > tbody > tr > td.meta-spacer {
            width: 2%;
        }
        .inner-meta {
            width: 100%;
            border-collapse: collapse;
        }
        .inner-meta td {
            padding: 4px 2px;
            font-size: 10px;
            vertical-align: bottom;
        }
        .meta-label {
            width: 34%;
            color: #475569;
            font-weight: bold;
            white-space: nowrap;
        }
        .meta-colon {
            width: 4%;
            color: #94a3b8;
            text-align: center;
        }
        .meta-value {
            width: 62%;
            border-bottom: 1px solid #cbd5e1;
            color: #0f172a;
            font-weight: bold;
            height: 15px;
        }
        .purpose-box {
            border: 1px solid #e2e8f0;
            background-color: #fafbfc;
            padding: 6px 10px;
            margin-bottom: 6px;
        }
        .purpose-table {
            width: 100%;
            border-collapse: collapse;
        }
        .purpose-table td {
            font-size: 10px;
            padding: 2px 0;
            vertical-align: bottom;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 8px;
        }
        .items-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 6px 6px;
            border: 1px solid #0f172a;
            border-top: 2.5px solid #465fff;
            text-align: left;
        }
        .items-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 6px;
            font-size: 9.5px;
            vertical-align: middle;
            height: 22px;
            color: #0f172a;
        }
        .items-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .mono { font-family: "Courier New", Courier, monospace; font-weight: bold; }
        .terms-box {
            border: 1px solid #dbeafe;
            border-left: 3.5px solid #465fff;
            background-color: #f8faff;
            padding: 7px 11px;
            margin-bottom: 8px;
        }
        .terms-box ol {
            margin: 0;
            padding-left: 15px;
        }
        .terms-box li {
            font-size: 9.2px;
            color: #334155;
            margin-bottom: 2.5px;
        }
        .return-box {
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            padding: 7px 10px;
            margin-bottom: 12px;
        }
        .return-table {
            width: 100%;
            border-collapse: collapse;
        }
        .return-table td {
            font-size: 9.8px;
            padding: 4px 3px;
            vertical-align: bottom;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        .sig-table td.sig-card {
            width: 31.5%;
            border: 1px solid #e2e8f0;
            background-color: #fafbfc;
            text-align: center;
            vertical-align: top;
            padding: 0 0 8px 0;
        }
        .sig-table td.sig-gap {
            width: 2.75%;
        }
        .sig-header {
            background-color: #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
            padding: 4px 6px;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #1e293b;
        }
        .sig-space {
            height: 46px;
        }
        .sig-name {
            border-top: 1px solid #64748b;
            padding-top: 4px;
            font-size: 9.8px;
            font-weight: bold;
            color: #0f172a;
            width: 82%;
            margin: 0 auto;
        }
        .sig-sub {
            font-size: 8.8px;
            color: #64748b;
            margin-top: 1px;
        }
        .checkbox-square {
            display: inline-block;
            width: 8px;
            height: 8px;
            border: 1.2px solid #475569;
            margin-right: 3px;
            vertical-align: middle;
        }
    </style>
</head>
<body>
    <div class="top-accent"></div>

    <table class="header-table">
        <tr>
            <td style="width: 48%;">
                @if(file_exists(public_path('images/diastikalogo.png')))
                    <img src="{{ public_path('images/diastikalogo.png') }}" height="38" alt="Company Logo">
                @else
                    <strong style="font-size: 15px; color: #0f172a;">ASSETIKA</strong>
                @endif
                <div class="brand-title">PT. DIASTIKA BIOTEKINDO TBK</div>
                <div class="brand-sub">Your Partner for Best Solution &bull; IT Asset Management</div>
            </td>
            <td style="width: 52%;" class="doc-badge">
                <div class="doc-title">EQUIPMENT LOAN FORM</div>
                <div class="doc-subtitle">IT Asset &amp; Equipment Borrowing Record</div>
                <div class="doc-number">Doc No: {{ $document_number }}</div>
            </td>
        </tr>
    </table>

    <div class="section-heading">1. Borrower &amp; Loan Schedule</div>
    <table class="meta-layout">
        <tr>
            <td class="meta-col">
                <table class="inner-meta">
                    <tr>
                        <td class="meta-label">Borrower Name</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $borrower_name ?: '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Department</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $department ?: '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Email / Ext.</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $borrower_contact ?: '' }}</td>
                    </tr>
                </table>
            </td>
            <td class="meta-spacer"></td>
            <td class="meta-col">
                <table class="inner-meta">
                    <tr>
                        <td class="meta-label">Loan Date</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $loan_date ?: '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Expected Return</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $return_date ?: '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Location / Site</td>
                        <td class="meta-colon">:</td>
                        <td class="meta-value">{{ $location ?: '' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="purpose-box">
        <table class="purpose-table">
            <tr>
                <td style="width: 17%; font-weight: bold; color: #475569;">Purpose / Notes</td>
                <td style="width: 2%; color: #94a3b8; text-align: center;">:</td>
                <td style="width: 81%; border-bottom: 1px solid #cbd5e1; color: #0f172a; height: 14px;">{{ $purpose ?: '' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-heading">2. Borrowed Equipment Details</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 22%;">Asset Tag / Serial No.</th>
                <th style="width: 28%;">Item Description / Model</th>
                <th style="width: 6%;" class="text-center">Qty</th>
                <th style="width: 15%;">Accessories</th>
                <th style="width: 11%;">Out Cond.</th>
                <th style="width: 13%;">Return Check</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalRows = max(5, count($items));
            @endphp
            @for($i = 0; $i < $totalRows; $i++)
                @php $item = $items[$i] ?? null; @endphp
                <tr>
                    <td class="text-center" style="color: #64748b; font-weight: bold;">{{ $i + 1 }}</td>
                    <td class="mono">
                        @if($item)
                            {{ $item['asset_tag'] }}
                            @if(!empty($item['serial_number']))
                                <div style="font-size: 8.2px; font-weight: normal; color: #475569; margin-top: 1px;">S/N: {{ $item['serial_number'] }}</div>
                            @endif
                        @endif
                    </td>
                    <td>{{ $item['description'] ?? '' }}</td>
                    <td class="text-center">{{ $item['qty'] ?? '' }}</td>
                    <td>{{ $item['accessories'] ?? '' }}</td>
                    <td>{{ $item['condition'] ?? '' }}</td>
                    <td style="font-size: 8.8px; white-space: nowrap; color: #475569;">
                        <span class="checkbox-square"></span>Good &nbsp;
                        <span class="checkbox-square"></span>Issue
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="section-heading">3. Loan Terms &amp; Responsibility</div>
    <div class="terms-box">
        <ol>
            <li>The borrower assumes full responsibility for the care, physical security, and proper operational use of all borrowed equipment.</li>
            <li>Equipment is strictly for official company business and must not be transferred to a third party without prior IT approval.</li>
            <li>All borrowed items and included accessories must be returned to IT on or before the Expected Return Date stated above.</li>
            <li>Any damage, malfunction, or loss occurring during the loan period must be reported to IT Support immediately.</li>
        </ol>
    </div>

    <div class="section-heading">4. Return Verification (Filled Upon Return)</div>
    <div class="return-box">
        <table class="return-table">
            <tr>
                <td style="width: 15%; font-weight: bold; color: #475569;">Returned Date</td>
                <td style="width: 2%; color: #94a3b8;">:</td>
                <td style="width: 31%; border-bottom: 1px solid #cbd5e1; color: #0f172a; font-weight: bold;">{{ $returned_at ?: '' }}</td>
                <td style="width: 4%;"></td>
                <td style="width: 15%; font-weight: bold; color: #475569;">Received By</td>
                <td style="width: 2%; color: #94a3b8;">:</td>
                <td style="width: 31%; border-bottom: 1px solid #cbd5e1; color: #0f172a; font-weight: bold;">{{ $returned_by ?: '' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #475569; padding-top: 7px;">Return Status</td>
                <td style="color: #94a3b8; padding-top: 7px;">:</td>
                <td colspan="5" style="padding-top: 7px; color: #334155;">
                    <span class="checkbox-square"></span> Complete &amp; Good Condition &nbsp;&nbsp;&nbsp;&nbsp;
                    <span class="checkbox-square"></span> Minor Issue &nbsp;&nbsp;&nbsp;&nbsp;
                    <span class="checkbox-square"></span> Damaged / Missing Parts
                </td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #475569; padding-top: 7px;">Return Notes</td>
                <td style="color: #94a3b8; padding-top: 7px;">:</td>
                <td colspan="5" style="border-bottom: 1px solid #cbd5e1; padding-top: 7px; color: #0f172a; height: 14px;">{{ $return_notes ?: '' }}</td>
            </tr>
        </table>
    </div>

    <table class="sig-table">
        <tr>
            <td class="sig-card">
                <div class="sig-header">Borrower</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $borrower_name ?: '________________________' }}</div>
                <div class="sig-sub">{{ $department ?: 'User / Recipient' }}</div>
            </td>
            <td class="sig-gap"></td>
            <td class="sig-card">
                <div class="sig-header">Issued By</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $issued_by ?: '________________________' }}</div>
                <div class="sig-sub">IT Support</div>
            </td>
            <td class="sig-gap"></td>
            <td class="sig-card">
                <div class="sig-header">Approved / Knowing</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $supervisor_name ?: ($it_manager_name ?? 'Afrizal Rajab') }}</div>
                <div class="sig-sub">{{ $supervisor_position ?: 'IT Manager' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
