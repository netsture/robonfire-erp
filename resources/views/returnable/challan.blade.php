<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return Material Challan - {{ $returnableMaterial->return_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('partials.transaction_print_styles')
</head>
<body>
    <div class="no-print text-center mb-4">
        <button onclick="window.print()" class="btn btn-primary px-4 me-2"><i class="bi bi-printer"></i> Print Return Challan</button>
        <button onclick="window.close()" class="btn btn-secondary px-4">Close</button>
    </div>

    <div class="challan-card">
        <div class="challan-header-bg d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold mb-0">{{ $returnableMaterial->firm->name ?? 'ERP Solution' }}</h3>
                <span class="small">Return Material Delivery Challan</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">Return Challan</h4>
                <span class="font-monospace">Challan No : {{ $returnableMaterial->return_number }}</span>
            </div>
        </div>

        <div class="row mb-3 tx-meta-row">
            <div class="col-6">
                <span class="text-muted small fw-bold text-uppercase tracking-wider">CUSTOMER DETAILS</span>
                <h5 class="fw-bold text-dark mt-2 mb-1">{{ $returnableMaterial->customer->company_name ?? 'N/A' }}</h5>
                @if($returnableMaterial->customer && $returnableMaterial->customer->address)
                    <div class="small text-muted mb-1"><strong>Address:</strong> {{ $returnableMaterial->customer->address }}</div>
                @endif
                @if($returnableMaterial->customer && ($returnableMaterial->customer->gst_number ?? $returnableMaterial->customer->gstin))
                    <div class="small text-muted mb-1"><strong>GST No:</strong> {{ $returnableMaterial->customer->gst_number ?? $returnableMaterial->customer->gstin }}</div>
                @endif
                @if($returnableMaterial->customer && $returnableMaterial->customer->phone)
                    <div class="small text-muted mb-1"><strong>Contact No:</strong> {{ $returnableMaterial->customer->phone }}</div>
                @endif
                @if($returnableMaterial->customer && $returnableMaterial->customer->email)
                    <div class="small text-muted mb-1"><strong>Email:</strong> {{ $returnableMaterial->customer->email }}</div>
                @endif
            </div>
            <div class="col-6 text-end">
                <span class="text-muted small fw-bold text-uppercase tracking-wider">RETURN DETAILS</span>
                <div class="small text-dark mt-2 mb-1">Return Date: <strong>{{ $returnableMaterial->return_date ? \Carbon\Carbon::parse($returnableMaterial->return_date)->format('d-m-Y') : 'N/A' }}</strong></div>
                <div class="small text-dark mb-1">Challan No: <strong>#{{ $returnableMaterial->return_number }}</strong></div>
                @if($returnableMaterial->project_name)
                    <div class="small text-dark mb-1">Project Name: <strong>{{ $returnableMaterial->project_name }}</strong></div>
                @endif
                @if($returnableMaterial->return_reason)
                    <div class="small text-dark mb-1">Reason for Return: <strong>{{ $returnableMaterial->return_reason }}</strong></div>
                @endif
                <div class="small text-dark mb-1">Recorded By: <strong>{{ $returnableMaterial->user->name ?? 'Admin' }}</strong></div>
            </div>
        </div>

        <h6 class="fw-bold text-dark mb-2 tx-table-heading">Order Line Items</h6>
        <table class="table table-bordered align-middle mb-3 tx-table">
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
                @foreach($returnableMaterial->items as $item)
                    @php
                        $prod = $item->product;
                    @endphp
                    <tr>
                        <td>{{ $prod->category->name ?? 'N/A' }}</td>
                        <td class="fw-semibold">{{ $prod->name ?? 'Product' }}{{ $prod->brand ? ' ('.$prod->brand->name.')' : '' }}</td>
                        <td class="font-monospace small text-dark">{{ $prod->hsn_code ?? 'N/A' }}</td>
                        <td>{{ $prod->unit ?? 'Pcs' }}</td>
                        <td class="text-center fw-bold">{{ $item->quantity }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if($returnableMaterial->notes)
            <div class="mt-3 p-2 bg-light rounded border tx-notes">
                <span class="text-muted small fw-bold d-block mb-1">RETURN REMARKS / NOTES</span>
                <div class="small">{{ $returnableMaterial->notes }}</div>
            </div>
        @endif

        <div class="mt-4 pt-3 border-top d-flex justify-content-between text-muted small tx-signatures">
            <div>
                <span>Received By (Customer Signature)</span>
            </div>
            <div>
                <span>Authorized Signatory (Store Manager)</span>
            </div>
        </div>
    </div>
</body>
</html>
