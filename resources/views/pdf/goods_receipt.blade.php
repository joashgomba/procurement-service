{{-- resources/views/pdf/grn.blade.php --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Goods Receipt {{ $grn->number }}</title>
    <style>
        @page {
             margin: 24mm 18mm 30mm 18mm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            color: #1f2937;
            background: #fff;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        .page-content {
            padding-bottom: 34mm; /* reserve space for fixed footer */
        }

        .h1 {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.3px;
            color: #111827;
        }

        .h2 {
            font-size: 12px;
            font-weight: 700;
            margin: 0 0 8px 0;
            padding-bottom: 5px;
            border-bottom: 1px solid #e5e7eb;
            color: #1f2937;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .muted { color: #6b7280; }
        .small { font-size: 9px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-bold { font-weight: 700; }
        .no-wrap { white-space: nowrap; }
        .w-100 { width: 100%; }

        .mt-4 { margin-top: 4px; }
        .mt-6 { margin-top: 6px; }
        .mt-8 { margin-top: 8px; }
        .mt-12 { margin-top: 10px; }
        .mt-16 { margin-top: 12px; }
        .mb-4 { margin-bottom: 4px; }

        .p-10 { padding: 10px 12px; }
        .p-8 { padding: 8px 10px; }

        .box {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            background: #ffffff;
            page-break-inside: avoid;
        }

        .box-soft {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            page-break-inside: avoid;
        }

        .hr {
            height: 1px;
            background: #e5e7eb;
            margin: 8px 0;
        }

        .logo {
            height: 52px;
            width: auto;
            max-width: 160px;
        }

        .addr {
            white-space: pre-line;
            line-height: 1.35;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 30px;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }

        .badge-gray {
            background: #f3f4f6;
            color: #374151;
        }

        .badge-green {
            background: #dcfce7;
            color: #166534;
        }

        .badge-red {
            background: #fee2e2;
            color: #991b1b;
        }

        /* More reliable than floats in PDF engines */
        .grid-2 {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .grid-2 > tbody > tr > td {
            width: 50%;
            vertical-align: top;
        }

        .grid-gap-left {
            padding-right: 6px;
        }

        .grid-gap-right {
            padding-left: 6px;
        }

        .items-table,
        .qc-table,
        .totals-table,
        .signoff-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .items-table {
            font-size: 9.5px;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table tr,
        .qc-table tr,
        .signoff-table tr {
            page-break-inside: avoid;
        }

        .items-table th {
            background: #f9fafb;
            padding: 8px 6px;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 700;
            text-align: left;
            color: #374151;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }

        .items-table td {
            padding: 7px 6px;
            border-bottom: 1px solid #f0f2f5;
            vertical-align: top;
            word-wrap: break-word;
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        .qc-table {
            font-size: 9px;
        }

        .qc-table th {
            background: #f9fafb;
            padding: 5px 6px;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 700;
            text-align: left;
            font-size: 9px;
        }

        .qc-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #f0f2f5;
            vertical-align: top;
            word-wrap: break-word;
        }

        .totals-table td {
            padding: 5px 0;
            border: none;
            vertical-align: top;
        }

        .check {
            width: 10px;
            height: 10px;
            border: 1px solid #6b7280;
            display: inline-block;
            margin-right: 5px;
            vertical-align: middle;
        }

        .checked {
            background: #111827;
            border-color: #111827;
        }

        .sigline {
            height: 24px;
        }

        .sig-rule {
            border-top: 1px solid #d1d5db;
            height: 1px;
            margin: 4px 0;
        }

        .signoff-table td {
            vertical-align: top;
            padding-top: 6px;
            padding-bottom: 6px;
        }

        .signoff-cell-left {
            padding-right: 8px;
        }

        .signoff-cell-right {
            padding-left: 8px;
        }

        .section-avoid-break {
            page-break-inside: avoid;
        }

        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            font-size: 8px;
            color: #9ca3af;
            border-top: 1px solid #f3f4f6;
            padding-top: 6px;
            background: #fff;
               left: 18mm;
    right: 18mm;
    bottom: 12mm;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .footer-table td {
            padding: 0;
            vertical-align: top;
        }
    </style>
</head>
<body>
@php
    $po = $grn->purchaseOrder;
    $vendor = $po?->vendor;
    $currency = $po?->currency ?: 'KES';

    $receiptDate = $grn->receipt_date ? \Illuminate\Support\Carbon::parse($grn->receipt_date)->format('Y-m-d') : '-';
    $deliveryDate = $grn->delivery_date ? \Illuminate\Support\Carbon::parse($grn->delivery_date)->format('Y-m-d') : '-';

    $logoPath = public_path('assets/img/logo.png');
    $logoDataUri = null;
    if (is_file($logoPath)) {
        $logoDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
    }

    $qc = $grn->qc_checklist;
    if (is_string($qc)) {
        try {
            $qc = json_decode($qc, true);
        } catch (\Throwable $e) {
            $qc = [];
        }
    }
    if (!is_array($qc)) {
        $qc = [];
    }

    $lineTotal = 0.0;
    foreach ($grn->items as $it) {
        $lineTotal += (float) ($it->line_total ?? ((float) $it->received_qty * (float) $it->unit_price));
    }
@endphp

<div class="page-content">
    <!-- HEADER -->
    <table class="grid-2">
        <tr>
            <td class="grid-gap-left">
                <div class="h1">GOODS RECEIPT NOTE</div>
                <div class="mt-6">
                    <span class="muted">GRN Number:</span>
                    <strong style="font-size: 12px;">{{ $grn->number }}</strong>
                    <span style="margin-left: 12px;" class="muted">Inspection:</span>
                    <span class="badge badge-gray">{{ $grn->inspection_status }}</span>
                    <span style="margin-left: 8px;" class="muted">Ready for Payment:</span>
                    <span class="badge {{ $grn->ready_for_payment ? 'badge-green' : 'badge-red' }}">
                        {{ $grn->ready_for_payment ? 'Yes' : 'No' }}
                    </span>
                </div>
            </td>
            <td class="grid-gap-right text-right">
                @if($logoDataUri)
                    <img class="logo" src="{{ $logoDataUri }}" alt="Company Logo">
                @else
                    <div style="font-weight:800; font-size:13px;">{{ config('app.name') }}</div>
                @endif

                <div class="muted small mt-6">
                    <div><span class="muted">Receipt Date:</span> <strong>{{ $receiptDate }}</strong></div>
                    <div><span class="muted">Delivery Date:</span> <strong>{{ $deliveryDate }}</strong></div>
                    <div><span class="muted">Warehouse:</span> <strong>{{ $grn->warehouse ?: '-' }}</strong></div>
                </div>
            </td>
        </tr>
    </table>

    <div class="hr"></div>

    <!-- SUPPLIER + REFERENCE -->
    <table class="grid-2 mt-4">
        <tr>
            <td class="grid-gap-left">
                <div class="box p-10">
                    <div class="h2">Supplier Information</div>
                    <div><strong>{{ $vendor->name ?? ($po ? 'Vendor #'.$po->vendor_id : '-') }}</strong></div>
                    <div class="muted small mt-6">
                        @if(!empty($vendor?->code))
                            <div><span class="muted">Code:</span> {{ $vendor->code }}</div>
                        @endif
                        @if(!empty($vendor?->email))
                            <div><span class="muted">Email:</span> {{ $vendor->email }}</div>
                        @endif
                        @if(!empty($vendor?->phone))
                            <div><span class="muted">Phone:</span> {{ $vendor->phone }}</div>
                        @endif
                    </div>
                </div>
            </td>
            <td class="grid-gap-right">
                <div class="box p-10">
                    <div class="h2">Reference Details</div>
                    <div class="small">
                        <div><span class="muted">PO Number:</span> <strong>{{ $po->number ?? '-' }}</strong></div>
                        <div class="mt-6"><span class="muted">Delivery Note #:</span> <strong>{{ $grn->delivery_note_number ?: '-' }}</strong></div>
                        <div class="mt-6"><span class="muted">GRN Status:</span> <span class="badge badge-gray">{{ $grn->status }}</span></div>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    @if(!empty($grn->notes))
        <div class="mt-12 box-soft p-10 section-avoid-break">
            <div class="h2">Receipt Notes</div>
            <div class="small addr">{{ $grn->notes }}</div>
        </div>
    @endif

    <!-- ITEMS -->
    <div class="mt-12 box">
        <div class="p-10">
            <div class="h2">Items Received</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 28px;">#</th>
                        <th>Item Description</th>
                        <th style="width: 50px;">UoM</th>
                        <th class="text-right" style="width: 65px;">Ordered</th>
                        <th class="text-right" style="width: 65px;">Received</th>
                        <th class="text-right" style="width: 65px;">Accepted</th>
                        <th class="text-right" style="width: 65px;">Rejected</th>
                        <th class="text-right" style="width: 75px;">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($grn->items as $i => $it)
                        @php
                            $ordered = (float) ($it->ordered_qty ?? 0);
                            $received = (float) ($it->received_qty ?? 0);
                            $accepted = (float) ($it->accepted_qty ?? 0);
                            $rejected = (float) ($it->rejected_qty ?? 0);
                            $unit = (float) ($it->unit_price ?? 0);
                            $line = (float) ($it->line_total ?? ($received * $unit));
                        @endphp
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div><strong>{{ $it->item_name }}</strong></div>
                                @if(!empty($it->item_code))
                                    <div class="muted small">SKU: {{ $it->item_code }}</div>
                                @endif
                                @if(!empty($it->qc_notes))
                                    <div class="muted small mt-4">QC: {{ $it->qc_notes }}</div>
                                @endif
                            </td>
                            <td>{{ $it->uom ?: '-' }}</td>
                            <td class="text-right">{{ number_format($ordered, 2) }}</td>
                            <td class="text-right">{{ number_format($received, 2) }}</td>
                            <td class="text-right">{{ number_format($accepted, 2) }}</td>
                            <td class="text-right">{{ number_format($rejected, 2) }}</td>
                            <td class="text-right"><strong>{{ number_format($line, 2) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="muted text-center" style="padding: 20px;">
                                No items recorded for this receipt.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- QC + FINANCIAL + SIGNOFF -->
    <table class="grid-2 mt-12">
        <tr>
            <td class="grid-gap-left">
                <div class="box p-10 section-avoid-break">
                    <div class="h2">Quality Control Checklist</div>

                    @if(count($qc) === 0)
                        <div class="muted small">No QC checklist items recorded.</div>
                    @else
                        <table class="qc-table">
                            <thead>
                                <tr>
                                    <th>Inspection Item</th>
                                    <th style="width: 70px;" class="text-center">Result</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($qc as $c)
                                    @php
                                        $label = $c['label'] ?? '';
                                        $passed = (bool) ($c['passed'] ?? false);
                                        $notes = $c['notes'] ?? '';
                                    @endphp
                                    <tr>
                                        <td class="small">{{ $label }}</td>
                                        <td class="text-center">
                                            <span class="check {{ $passed ? 'checked' : '' }}"></span>
                                            <span class="small">{{ $passed ? 'Pass' : 'Fail' }}</span>
                                        </td>
                                        <td class="muted small">{{ $notes }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

                    <div class="mt-8 small muted">
                        <span>Inspection Status: <strong>{{ $grn->inspection_status }}</strong></span>
                        @if(!empty($grn->inspected_at))
                            <span style="margin-left: 8px;">
                                • Inspected:
                                <strong>{{ \Illuminate\Support\Carbon::parse($grn->inspected_at)->format('Y-m-d H:i') }}</strong>
                            </span>
                        @endif
                    </div>
                </div>
            </td>

            <td class="grid-gap-right">
                <div class="box p-10 section-avoid-break">
                    <div class="h2">Financial Summary</div>
                    <table class="totals-table">
                        <tr>
                            <td class="muted">Total Received Value ({{ $currency }})</td>
                            <td class="text-right">
                                <strong style="font-size: 12px;">{{ number_format($lineTotal, 2) }}</strong>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="mt-12 box-soft p-10 section-avoid-break">
                    <div class="h2">Authorization &amp; Sign-off</div>

                    <table class="signoff-table">
                        <tr>
                            <td class="signoff-cell-left">
                                <div class="muted small">Received By</div>
                                <div class="sigline"></div>
                                <div class="sig-rule"></div>
                                <div class="small muted">Name / Title / Date</div>
                            </td>
                            <td class="signoff-cell-right">
                                <div class="muted small">Inspected / QC By</div>
                                <div class="sigline"></div>
                                <div class="sig-rule"></div>
                                <div class="small muted">Name / Title / Date</div>
                            </td>
                        </tr>
                        <tr>
                            <td class="signoff-cell-left">
                                <div class="muted small">Store / Warehouse</div>
                                <div class="sigline"></div>
                                <div class="sig-rule"></div>
                                <div class="small muted">Name / Title / Date</div>
                            </td>
                            <td class="signoff-cell-right">
                                <div class="muted small">Accounts (Payment Release)</div>
                                <div class="sigline"></div>
                                <div class="sig-rule"></div>
                                <div class="small muted">Name / Title / Date</div>
                            </td>
                        </tr>
                    </table>

                    @if($grn->ready_for_payment)
                        <div class="mt-8 text-center">
                            <span class="badge badge-green" style="font-size: 9px;">
                                ✓ Ready for Payment Processing
                            </span>
                        </div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="footer">
    <table class="footer-table">
        <tr>
            <td>{{ config('app.name') }} • Generated: {{ now()->format('Y-m-d H:i') }}</td>
            <td class="text-right">GRN: {{ $grn->number }} | PO: {{ $po->number ?? '-' }}</td>
        </tr>
    </table>
</div>
</body>
</html>