<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delivery Challan - {{ $sale->invoice_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; padding: 2rem; background: #fff; color: #000; }
        .challan-card { max-width: 850px; margin: 0 auto; border: 1px solid #000000; padding: 1.75rem; border-radius: 0.75rem; color: #000; --bs-border-color: #000000; }
        .challan-card .text-muted,
        .challan-card .text-dark,
        .challan-card td,
        .challan-card th {
            color: #000 !important;
        }
        .challan-header-bg {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            background-color: #0f172a;
            color: #fff;
            padding: 1.15rem 1.4rem;
            border-radius: 0.5rem;
            margin-bottom: 1.25rem;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .challan-items-table {
            --bs-table-border-color: #000000 !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
            empty-cells: show !important;
            border: 0 !important;
        }
        .challan-items-table,
        .challan-items-table thead,
        .challan-items-table tbody,
        .challan-items-table tfoot,
        .challan-items-table tr,
        .challan-items-table td,
        .challan-items-table th,
        .challan-items-table .table-light {
            border-color: #000000 !important;
            box-shadow: none !important;
        }
        .challan-items-table thead,
        .challan-items-table tbody,
        .challan-items-table tfoot,
        .challan-items-table tr {
            border: 0 !important;
        }
        .challan-items-table th {
            border-top: 1px solid #000000 !important;
            border-bottom: 1px solid #000000 !important;
            border-right: 1px solid #000000 !important;
            border-left: 0 !important;
        }
        .challan-items-table td {
            border-top: 0 !important;
            border-bottom: 1px solid #000000 !important;
            border-right: 1px solid #000000 !important;
            border-left: 0 !important;
        }
        .challan-items-table th:first-child,
        .challan-items-table td:first-child {
            border-left: 1px solid #000000 !important;
        }
        .challan-items-table thead.table-light th {
            background-color: #f8f9fa !important;
        }
        .challan-items-table td, .challan-items-table th {
            padding: 0.35rem 0.5rem;
            font-size: 12px;
            line-height: 1.25;
            color: #000 !important;
        }
        .challan-meta-row {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .challan-meta-row > [class*="col-"]:first-child {
            padding-left: 0 !important;
            padding-right: 0.75rem !important;
            overflow-wrap: break-word;
        }
        .challan-meta-row > [class*="col-"]:last-child {
            padding-left: 0.75rem !important;
            padding-right: 0 !important;
            overflow-wrap: break-word;
        }
        .challan-notes {
            border: 1px solid #000000 !important;
            border-color: #000000 !important;
            line-height: 1.4;
            overflow-wrap: break-word;
        }
        .challan-signatures {
            border-top: 1px solid #000000 !important;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 7mm 9mm;
            }
            *, ::after, ::before {
                box-sizing: border-box !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            .no-print { display: none !important; }
            body { padding: 0 !important; margin: 0 !important; background: #fff !important; color: #000 !important; font-size: 11px !important; }
            .challan-card { border: 1px solid #000000 !important; padding: 0.85rem !important; max-width: 100% !important; margin: 0 !important; border-radius: 0.5rem !important; color: #000 !important; --bs-border-color: #000000 !important; }
            .challan-card .text-muted,
            .challan-card .text-dark,
            .challan-card td,
            .challan-card th,
            .challan-notes,
            .challan-signatures {
                color: #000000 !important;
            }
            .challan-header-bg {
                background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%) !important;
                background-color: #0f172a !important;
                color: #ffffff !important;
                padding: 0.85rem 1.1rem !important;
                margin-bottom: 0.85rem !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            .challan-header-bg h3 { font-size: 1.15rem !important; color: #ffffff !important; }
            .challan-header-bg h4 { font-size: 1.05rem !important; color: #ffffff !important; }
            .challan-header-bg span { font-size: 11px !important; color: #ffffff !important; opacity: 1 !important; }
            .challan-meta-row {
                margin-left: 0 !important;
                margin-right: 0 !important;
                margin-bottom: 0.75rem !important;
            }
            .challan-meta-row > [class*="col-"]:first-child {
                padding-left: 0 !important;
                padding-right: 0.65rem !important;
                overflow-wrap: break-word !important;
            }
            .challan-meta-row > [class*="col-"]:last-child {
                padding-left: 0.65rem !important;
                padding-right: 0 !important;
                overflow-wrap: break-word !important;
            }
            .challan-meta-row h5 { font-size: 0.95rem !important; margin-top: 0.25rem !important; margin-bottom: 0.2rem !important; }
            .challan-meta-row .small { font-size: 10.5px !important; line-height: 1.35 !important; margin-bottom: 0.15rem !important; }
            .challan-items-heading { font-size: 11.5px !important; margin-bottom: 0.35rem !important; }
            .challan-items-table { margin-bottom: 0.75rem !important; width: 100% !important; max-width: 100% !important; border-collapse: separate !important; border-spacing: 0 !important; empty-cells: show !important; border: 0 !important; --bs-table-border-color: #000000 !important; }
            .challan-items-table,
            .challan-items-table thead,
            .challan-items-table tbody,
            .challan-items-table tfoot,
            .challan-items-table tr,
            .challan-items-table th,
            .challan-items-table td,
            .challan-items-table .table-light {
                border-color: #000000 !important;
                box-shadow: none !important;
            }
            .challan-items-table thead,
            .challan-items-table tbody,
            .challan-items-table tfoot,
            .challan-items-table tr {
                border: 0 !important;
            }
            .challan-items-table th {
                border-top: 1px solid #000000 !important;
                border-bottom: 1px solid #000000 !important;
                border-right: 1px solid #000000 !important;
                border-left: 0 !important;
                white-space: normal !important;
                overflow-wrap: break-word !important;
            }
            .challan-items-table td {
                border-top: 0 !important;
                border-bottom: 1px solid #000000 !important;
                border-right: 1px solid #000000 !important;
                border-left: 0 !important;
                overflow-wrap: anywhere !important;
            }
            .challan-items-table td.text-nowrap {
                white-space: nowrap !important;
                overflow-wrap: normal !important;
            }
            .challan-items-table th:first-child,
            .challan-items-table td:first-child {
                border-left: 1px solid #000000 !important;
            }
            .challan-items-table td, .challan-items-table th {
                padding: 0.22rem 0.4rem !important;
                font-size: 10.5px !important;
                line-height: 1.2 !important;
            }
            .challan-items-table tr { page-break-inside: avoid !important; }
            .challan-items-table thead { display: table-header-group; }
            .challan-notes { margin-top: 0.6rem !important; padding: 0.5rem 0.75rem !important; font-size: 10.5px !important; border: 1px solid #000000 !important; page-break-inside: avoid !important; }
            .challan-signatures { margin-top: 1.5rem !important; padding-top: 0.75rem !important; font-size: 10.5px !important; border-top: 1px solid #000000 !important; page-break-inside: avoid !important; }
            .table-light, .bg-light {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print text-center mb-4">
        <button onclick="window.print()" class="btn btn-primary px-4 me-2">Print Challan</button>
        <button onclick="window.close()" class="btn btn-secondary px-4">Close</button>
    </div>

    <div class="challan-card">
        <div class="challan-header-bg d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold mb-0">{{ $sale->firm->name ?? 'ERP Solution' }}</h3>
                <span class="small">Goods Delivery Challan</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">Delivery Challan</h4>
                <span class="font-monospace">Challan No : {{ $sale->invoice_number }}</span>
            </div>
        </div>

        <div class="row mb-3 challan-meta-row">
            <div class="col-6">
                <span class="text-muted small fw-bold text-uppercase tracking-wider">CUSTOMER DETAILS</span>
                <h5 class="fw-bold text-dark mt-2 mb-1">{{ $sale->customer->company_name ?? 'N/A' }}</h5>
                @if($sale->customer->address)
                    <div class="small text-muted mb-1"><strong>Address:</strong> {{ $sale->customer->address }}</div>
                @endif
                @if($sale->customer->gst_number)
                    <div class="small text-muted mb-1"><strong>Gst No:</strong> {{ $sale->customer->gst_number }}</div>
                @endif
                @if($sale->customer->phone)
                    <div class="small text-muted mb-1"><strong>Contact No:</strong> {{ $sale->customer->phone }}</div>
                @endif
                @if($sale->customer->email)
                    <div class="small text-muted mb-1"><strong>Email:</strong> {{ $sale->customer->email }}</div>
                @endif
            </div>
            <div class="col-6 text-end">
                <span class="text-muted small fw-bold text-uppercase tracking-wider">DELIVERY DETAILS</span>
                <div class="small text-dark mt-2 mb-1">Challan Date: <strong>{{ $sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('d-m-Y') : 'N/A' }}</strong></div>
                <div class="small text-dark mb-1">Challan No: <strong>#{{ $sale->invoice_number }}</strong></div>
                @if($sale->project_name)
                    <div class="small text-dark mb-1">Project Name: <strong>{{ $sale->project_name }}</strong></div>
                @endif
                @if($sale->vehicle_number)
                    <div class="small text-dark mb-1">Vehicle No: <strong>{{ $sale->vehicle_number }}</strong></div>
                @endif
                <div class="small text-dark mb-1">Recorded By: <strong>{{ $sale->user->name ?? 'Admin' }}</strong></div>
            </div>
        </div>

        <h6 class="fw-bold text-dark mb-2 challan-items-heading">Order Line Items</h6>
        <table class="table table-bordered align-middle mb-3 challan-items-table">
            <thead class="table-light">
                <tr>
                    <th>Category</th>
                    <th>Product Item (Brand)</th>
                    <th class="text-nowrap">HSN Code</th>
                    <th class="text-nowrap">Type</th>
                    <th class="text-center text-nowrap">Qty</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->items as $item)
                    @php
                        $prod = $item->product;
                    @endphp
                    <tr>
                        <td>{{ $prod->category->name ?? 'N/A' }}</td>
                        <td class="fw-semibold">{{ $prod->name ?? 'Product' }}{{ $prod->brand ? ' ('.$prod->brand->name.')' : '' }}</td>
                        <td class="font-monospace text-dark text-nowrap">{{ $prod->hsn_code ?? 'N/A' }}</td>
                        <td class="text-nowrap">{{ $prod->unit ?? 'Pcs' }}</td>
                        <td class="text-center fw-bold text-nowrap">{{ $item->quantity }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if($sale->notes)
            <div class="mt-3 py-2 px-3 bg-light rounded border challan-notes">
                <span class="text-muted small fw-bold d-block mb-1">SALES ORDER NOTES</span>
                <div class="small">{{ $sale->notes }}</div>
            </div>
        @endif

        <div class="mt-4 pt-3 border-top d-flex justify-content-between text-muted small challan-signatures">
            <div>
                <span>Received By (Signature)</span>
            </div>
            <div>
                <span>Authorized Signatory</span>
            </div>
        </div>
    </div>
</body>
</html>
