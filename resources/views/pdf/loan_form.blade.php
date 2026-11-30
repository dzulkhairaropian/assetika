<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Equipment Loan Form</title>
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
            margin-bottom: 12px;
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

        /* Section Label */
        .section-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #111827;
            border-bottom: 1px solid #111827;
            padding-bottom: 3px;
            margin: 12px 0 6px 0;
        }

        /* Standard Corporate Grid Tables */
        .form-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .form-grid th,
        .form-grid td {
            border: 1px solid #9ca3af;
            padding: 5px 7px;
            font-size: 9.5px;
            vertical-align: middle;
        }
        .form-grid td.label-cell {
            width: 16%;
            background-color: #f3f4f6;
            color: #374151;
            font-weight: bold;
        }
        .form-grid td.val-cell {
            width: 34%;
            color: #111827;
            height: 16px;
        }

        /* Equipment Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .items-table th {
            border: 1px solid #6b7280;
            background-color: #f3f4f6;
            color: #111827;
            font-size: 8.8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 6px 6px;
            text-align: left;
        }
        .items-table td {
            border: 1px solid #9ca3af;
            padding: 6px 6px;
            font-size: 9.5px;
            color: #111827;
            vertical-align: middle;
            height: 23px;
        }
        .text-center {
            text-align: center;
        }
        .mono {
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
        }
        .sn-sub {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.2px;
            font-weight: normal;
            color: #4b5563;
            margin-top: 1px;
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

        /* Checkboxes */
        .chk {
            display: inline-block;
            width: 8px;
            height: 8px;
            border: 1px solid #374151;
            margin-right: 4px;
            vertical-align: middle;
        }

        /* Classic Corporate Signatures */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
        }
        .sig-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 0 10px;
        }
        .sig-role {
            font-size: 9.5px;
            color: #374151;
            margin-bottom: 52px;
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
            <td style="width: 60%;">
                <div class="doc-title">Equipment Loan Form</div>
                <div class="doc-subtitle">IT Asset &amp; Equipment Borrowing Record</div>
            </td>
            <td style="width: 40%;" class="doc-meta-box">
                <div>Document No: <span class="doc-no-value">{{ $document_number }}</span></div>
                @if(!empty($loan_date))
                    <div style="font-size: 8.8px; color: #4b5563; margin-top: 2px;">Date: {{ $loan_date }}</div>
                @endif
            </td>
        </tr>
    </table>

    <!-- 1. Borrower & Schedule -->
    <div class="section-label">Borrower &amp; Loan Details</div>
    <table class="form-grid">
        <tr>
            <td class="label-cell">Borrower Name</td>
            <td class="val-cell"><strong>{{ $borrower_name ?: '' }}</strong></td>
            <td class="label-cell">Loan Date</td>
            <td class="val-cell">{{ $loan_date ?: '' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Department</td>
            <td class="val-cell">{{ $department ?: '' }}</td>
            <td class="label-cell">Expected Return</td>
            <td class="val-cell">{{ $return_date ?: '' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Email / Ext.</td>
            <td class="val-cell">{{ $borrower_contact ?: '' }}</td>
            <td class="label-cell">Location / Site</td>
            <td class="val-cell">{{ $location ?: '' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Purpose / Notes</td>
            <td class="val-cell" colspan="3">{{ $purpose ?: '' }}</td>
        </tr>
    </table>

    <!-- 2. Borrowed Equipment -->
    <div class="section-label">Borrowed Equipment</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 22%;">Asset Tag / S/N</th>
                <th style="width: 28%;">Item Description / Model</th>
                <th style="width: 6%;" class="text-center">Qty</th>
                <th style="width: 15%;">Accessories</th>
                <th style="width: 11%;">Condition</th>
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
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="mono">
                        @if($item)
                            {{ $item['asset_tag'] }}
                            @if(!empty($item['serial_number']))
                                <div class="sn-sub">S/N: {{ $item['serial_number'] }}</div>
                            @endif
                        @endif
                    </td>
                    <td>{{ $item['description'] ?? '' }}</td>
                    <td class="text-center">{{ $item['qty'] ?? '' }}</td>
                    <td>{{ $item['accessories'] ?? '' }}</td>
                    <td>{{ $item['condition'] ?? '' }}</td>
                    <td style="font-size: 8.8px; white-space: nowrap;">
                        <span class="chk"></span>Good &nbsp;
                        <span class="chk"></span>Issue
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    <!-- 3. Terms -->
    <div class="section-label">Terms &amp; Responsibility</div>
    <ol class="terms-list">
        <li>The borrower assumes full responsibility for the care, physical security, and proper operational use of all borrowed equipment.</li>
        <li>Equipment is strictly for official company business and must not be transferred to a third party without prior IT approval.</li>
        <li>All borrowed items and included accessories must be returned to IT on or before the Expected Return Date stated above.</li>
        <li>Any damage, malfunction, or loss occurring during the loan period must be reported to IT Support immediately.</li>
    </ol>

    <!-- 4. Return Verification -->
    <div class="section-label">Return Verification (Filled Upon Return)</div>
    <table class="form-grid">
        <tr>
            <td class="label-cell">Returned Date</td>
            <td class="val-cell">{{ $returned_at ?: '' }}</td>
            <td class="label-cell">Received By</td>
            <td class="val-cell">{{ $returned_by ?: '' }}</td>
        </tr>
        <tr>
            <td class="label-cell">Return Status</td>
            <td class="val-cell" colspan="3">
                <span class="chk"></span>Complete &amp; Good Condition &nbsp;&nbsp;&nbsp;&nbsp;
                <span class="chk"></span>Minor Issue &nbsp;&nbsp;&nbsp;&nbsp;
                <span class="chk"></span>Damaged / Missing Parts
            </td>
        </tr>
        <tr>
            <td class="label-cell">Return Notes</td>
            <td class="val-cell" colspan="3">{{ $return_notes ?: '' }}</td>
        </tr>
    </table>

    <!-- Signatures -->
    <table class="sig-table">
        <tr>
            <td>
                <div class="sig-role">Borrower,</div>
                <div class="sig-name">{{ $borrower_name ?: '________________________' }}</div>
                <div class="sig-title">{{ $department ?: 'User / Recipient' }}</div>
            </td>
            <td>
                <div class="sig-role">Issued By,</div>
                <div class="sig-name">{{ $issued_by ?: '________________________' }}</div>
                <div class="sig-title">IT Support</div>
            </td>
            <td>
                <div class="sig-role">Approved / Knowing,</div>
                <div class="sig-name">{{ $supervisor_name ?: ($it_manager_name ?? 'Afrizal Rajab') }}</div>
                <div class="sig-title">{{ $supervisor_position ?: 'IT Manager' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
