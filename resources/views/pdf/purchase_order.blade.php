<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Order {{ $po->number }}</title>
    <style>
        /* RESET & BASE */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', 'Segoe UI', Arial, sans-serif;
            font-size: 12px;
            color: #1f2937;
            background: #fff;
            margin: 0;
            padding: 24px;
            line-height: 1.4;
        }

        /* TYPOGRAPHY */
        .h1 {
            font-size: 26px;
            font-weight: 800;
            margin: 0;
            letter-spacing: -0.5px;
            color: #111827;
        }

        .h2 {
            font-size: 14px;
            font-weight: 700;
            margin: 0 0 10px 0;
            padding-bottom: 6px;
            border-bottom: 1px solid #e5e7eb;
            color: #1f2937;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .muted {
            color: #6b7280;
        }

        .small {
            font-size: 10px;
        }

        .text-right {
            text-align: right;
        }

        .text-bold {
            font-weight: 700;
        }

        /* LAYOUT */
        .row {
            width: 100%;
            clear: both;
        }

        .col {
            float: left;
        }

        .col-6 {
            width: 50%;
        }

        .col-4 {
            width: 33.3333%;
        }

        .col-8 {
            width: 66.6666%;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }

        /* SPACING */
        .mt-8 { margin-top: 8px; }
        .mt-12 { margin-top: 12px; }
        .mt-16 { margin-top: 16px; }
        .mt-24 { margin-top: 24px; }
        .mb-4 { margin-bottom: 4px; }
        .mb-8 { margin-bottom: 8px; }
        .p-12 { padding: 14px 16px; }
        .p-8 { padding: 10px 12px; }

        /* COMPONENTS */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 30px;
            background: #eef2ff;
            color: #1e40af;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-gray {
            background: #f3f4f6;
            color: #374151;
        }

        .box {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        .box-soft {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }

        .hr {
            height: 1px;
            background: #e5e7eb;
            margin: 12px 0;
        }

        .logo {
            height: 60px;
            width: auto;
            max-width: 180px;
            object-fit: contain;
        }

        .addr {
            white-space: pre-line;
            line-height: 1.4;
        }

        /* TABLE STYLES */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        .items-table th {
            background: #f9fafb;
            padding: 12px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-weight: 700;
            text-align: left;
            color: #374151;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .items-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #f0f2f5;
            vertical-align: top;
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 6px 0;
            border: none;
        }

        .totals-table .hr-total {
            margin: 8px 0;
        }

        /* SIGNATURE SECTION */
        .signature-line {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px dashed #d1d5db;
        }

        /* FOOTER */
        .footer {
            position: fixed;
            bottom: 20px;
            left: 24px;
            right: 24px;
            font-size: 9px;
            color: #9ca3af;
            border-top: 1px solid #f3f4f6;
            padding-top: 12px;
        }

        /* UTILITIES */
        .inline-list {
            margin: 0;
            padding-left: 20px;
        }
        .inline-list li {
            margin-bottom: 4px;
        }
        .w-100 { width: 100%; }
    </style>

    <style>
    .info-grid {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .info-grid td {
        vertical-align: top;
        padding: 0;
        word-wrap: break-word;
    }

    .info-grid-2 td {
        width: 50%;
    }

    .info-grid-3 td {
        width: 33.3333%;
    }

    .cell-pr-12 {
        padding-right: 12px !important;
    }

    .cell-pl-12 {
        padding-left: 12px !important;
    }

    .cell-pr-8 {
        padding-right: 8px !important;
    }

    .cell-px-8 {
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    .cell-pl-8 {
        padding-left: 8px !important;
    }
</style>
</head>
<body>

@php
    $vendor = $po->vendor;
    $currency = $po->currency ?: 'KES';
    $issue = $po->issue_date ? \Illuminate\Support\Carbon::parse($po->issue_date)->format('Y-m-d') : '-';
    $delivery = $po->expected_delivery_date ? \Illuminate\Support\Carbon::parse($po->expected_delivery_date)->format('Y-m-d') : '-';

    $total = (float)($po->total_amount ?? 0);
    $tax = (float)($po->tax_amount ?? 0);
    $disc = (float)($po->discount_amount ?? 0);
    $grand = (float)($po->grand_total ?? ($total + $tax - $disc));

    // Logo as base64 (reliable with dompdf)
    $logoPath = public_path('assets/img/logo.png');
    $logoDataUri = null;
    if (is_file($logoPath)) {
        $logoDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
    }

    $vendorAddress = '';
    foreach (['address','postal_address','physical_address'] as $k) {
        if (!empty($vendor?->{$k})) { $vendorAddress = (string)$vendor->{$k}; break; }
    }
@endphp

<!-- HEADER SECTION: PO Title & Meta -->
<div class="row clearfix">
    <div class="col col-8">
        <div class="h1">PURCHASE ORDER</div>
        <div class="mt-8">
            <span class="muted">PO Number:</span>
            <strong style="font-size: 14px;">{{ $po->number }}</strong>
            <span style="margin-left: 16px;" class="muted">Status:</span>
            <span class="badge badge-gray">{{ $po->status }}</span>
            <span style="margin-left: 8px;" class="muted">Approval:</span>
            <span class="badge">{{ $po->approval_status ?? 'draft' }}</span>
        </div>
    </div>
    <div class="col col-4 text-right">
        @if($logoDataUri)
            <img class="logo" src="{{ $logoDataUri }}" alt="Company Logo">
        @else
            <div style="font-weight:800; font-size:16px;">{{ config('app.name') }}</div>
        @endif
        <div class="muted small mt-8">
            <div><span class="muted">Issue Date:</span> <strong>{{ $issue }}</strong></div>
            <div><span class="muted">Expected Delivery:</span> <strong>{{ $delivery }}</strong></div>
            <div><span class="muted">Currency:</span> <strong>{{ $currency }}</strong></div>
        </div>
    </div>
</div>

<div class="hr"></div>

<!-- SUPPLIER & DELIVERY INFO -->
<div class="row clearfix mt-8">
    <div class="col col-6">
        <div class="box p-12">
            <div class="h2">Supplier Information</div>
            <div><strong style="font-size: 13px;">{{ $vendor->name ?? ('Vendor #'.$po->vendor_id) }}</strong></div>
            <div class="muted small mt-8">
                @if(!empty($vendor?->code))
                    <div><span class="muted">Vendor Code:</span> {{ $vendor->code }}</div>
                @endif
                @if(!empty($vendor?->email))
                    <div><span class="muted">Email:</span> {{ $vendor->email }}</div>
                @endif
                @if(!empty($vendor?->phone))
                    <div><span class="muted">Phone:</span> {{ $vendor->phone }}</div>
                @endif
                @if(!empty($vendor?->tax_pin))
                    <div><span class="muted">Tax PIN:</span> {{ $vendor->tax_pin }}</div>
                @endif
            </div>
            @if(!empty($vendorAddress))
                <div class="mt-12 small addr">
                    <span class="muted">Address:</span><br>
                    {{ $vendorAddress }}
                </div>
            @endif
        </div>
    </div>

   <div class="col col-6">
    <div class="box p-12">
        <div class="h2">Delivery & Billing</div>

        <table class="info-grid info-grid-2">
            <tr>
                <td class="cell-pr-12">
                    <div class="muted small mb-4">Deliver To</div>
                    <div class="small addr">{{ $po->delivery_address ?: '—' }}</div>
                </td>
                <td class="cell-pl-12">
                    <div class="muted small mb-4">Bill To</div>
                    <div class="small addr">{{ $po->billing_address ?: '—' }}</div>
                </td>
            </tr>
        </table>

        <div class="mt-12"></div>

        <table class="info-grid info-grid-3">
            <tr>
                <td class="cell-pr-8">
                    <div class="muted small mb-4">Incoterms</div>
                    <div><strong>{{ $po->incoterms ?: '—' }}</strong></div>
                </td>
                <td class="cell-px-8">
                    <div class="muted small mb-4">Payment Terms</div>
                    <div><strong>{{ $po->payment_terms ?: '—' }}</strong></div>
                </td>
                <td class="cell-pl-8">
                    <div class="muted small mb-4">Lead Time</div>
                    <div><strong>{{ $po->lead_time_days !== null ? $po->lead_time_days . ' days' : '—' }}</strong></div>
                </td>
            </tr>
        </table>
    </div>
</div>
</div>

<!-- LINE ITEMS SECTION -->
<div class="mt-16 box">
    <div class="p-12">
        <div class="h2">Order Items</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 36px;">#</th>
                    <th>Item Description</th>
                    <th style="width: 70px;">UoM</th>
                    <th class="text-right" style="width: 80px;">Quantity</th>
                    <th class="text-right" style="width: 90px;">Unit Price</th>
                    <th class="text-right" style="width: 70px;">Tax %</th>
                    <th class="text-right" style="width: 100px;">Line Total</th>
                </tr>
            </thead>
            <tbody>
            @forelse($po->items as $i => $it)
                @php
                    $qty = (float)($it->quantity ?? 0);
                    $unit = (float)($it->unit_price ?? 0);
                    $line = (float)($it->line_total ?? ($qty * $unit));
                    $taxRate = (float)($it->tax_rate ?? 0);
                @endphp
                <tr>
                    <td style="vertical-align: top;">{{ $i + 1 }}</td>
                    <td>
                        <div><strong>{{ $it->item_name }}</strong></div>
                        @if(!empty($it->item_code))
                            <div class="muted small">SKU: {{ $it->item_code }}</div>
                        @endif
                        @if(!empty($it->specification))
                            <div class="small mt-8" style="color: #4b5563;">{{ $it->specification }}</div>
                        @endif
                    </td>
                    <td>{{ $it->uom ?: '—' }}</td>
                    <td class="text-right">{{ number_format($qty, 2) }}</td>
                    <td class="text-right">{{ number_format($unit, 2) }}</td>
                    <td class="text-right">{{ number_format($taxRate, 2) }}%</td>
                    <td class="text-right"><strong>{{ number_format($line, 2) }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="muted" style="text-align: center; padding: 24px;">No line items found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- TERMS, NOTES & TOTALS -->
<div class="mt-16 row clearfix">
    <div class="col col-8">
        <div class="box p-12">
            <div class="h2">Terms & Conditions</div>
            @if(!empty($po->terms) && is_array($po->terms))
                <ul class="inline-list small" style="margin: 0;">
                    @foreach($po->terms as $t)
                        <li>{{ is_string($t) ? $t : json_encode($t) }}</li>
                    @endforeach
                </ul>
            @else
                <div class="muted small">Standard payment and delivery terms apply unless otherwise specified.</div>
            @endif

            @if(!empty($po->meta) && is_array($po->meta))
                <div class="mt-12">
                    <div class="muted small mb-4">Additional Information</div>
                    <table style="width: 100%; border-collapse: collapse;">
                        @foreach($po->meta as $k => $v)
                            <tr>
                                <td style="width: 35%; padding: 4px 0;" class="small muted">{{ $k }}</td>
                                <td style="padding: 4px 0;" class="small">{{ is_scalar($v) ? $v : json_encode($v) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col col-4">
        <div class="box p-12">
            <div class="h2">Financial Summary</div>
            <table class="totals-table">
                 <tr><td class="muted">Subtotal</td><td class="text-right">{{ number_format($total, 2) }}</td></tr>
                 <tr><td class="muted">Tax Amount</td><td class="text-right">{{ number_format($tax, 2) }}</td></tr>
                 <tr><td class="muted">Discount</td><td class="text-right">-{{ number_format($disc, 2) }}</td></tr>
                 <tr><td colspan="2"><div class="hr" style="margin: 8px 0;"></div></td></tr>
                 <tr>
                    <td><strong>Grand Total ({{ $currency }})</strong></td>
                    <td class="text-right"><strong style="font-size: 14px;">{{ number_format($grand, 2) }}</strong></td>
                 </tr>
            </table>
        </div>

        <div class="mt-12 box-soft p-12">
            <div class="h2" style="border-bottom: none; margin-bottom: 8px;">Authorization</div>
            <div class="small muted">This Purchase Order is valid only with authorized signature.</div>
            <div class="signature-line">
                <div style="height: 32px;"></div>
                <div class="hr" style="margin: 4px 0 6px 0;"></div>
                <div class="small muted text-right">Authorized Signatory / Date</div>
            </div>
        </div>
    </div>
</div>

<!-- FOOTER -->
<div class="footer">
    <div class="row clearfix">
        <div class="col col-6">
            {{ config('app.name') }} • Generated: {{ now()->format('Y-m-d H:i') }}
        </div>
        <div class="col col-6 text-right">
            Document ID: PO-{{ $po->number }} • Confirmed
        </div>
    </div>
</div>

</body>
</html>