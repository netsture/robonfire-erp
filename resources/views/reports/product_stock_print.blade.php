<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product Stock Ledger Report - {{ auth()->user()->firm->name ?? 'ERP Solution' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('partials.directory_print_styles')
</head>
<body>
    <div class="no-print text-center mb-4">
        <button onclick="window.print()" class="btn btn-primary px-4 me-2"><i class="bi bi-printer"></i> Print Report</button>
        <button onclick="window.close()" class="btn btn-secondary px-4">Close</button>
    </div>

    <div class="invoice-card">
        <div class="invoice-header-bg d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold mb-0">{{ auth()->user()->firm->name ?? 'ERP Solution' }}</h3>
                <span class="small opacity-75">Product-Wise Stock Movement Audit Ledger</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">Stock Movement Report</h4>
                <span class="font-monospace opacity-75">Generated : {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        @if($selectedProduct)
            <div class="border rounded mb-3 bg-light project-overview-box">
                <div class="row g-0 border-bottom">
                    <div class="col-4 p-2 px-3">
                        <span class="text-dark small text-uppercase d-block fw-semibold overview-label">Selected Product</span>
                        <span class="fw-bold text-dark overview-value">{{ $selectedProduct->name }}</span>
                    </div>
                    <div class="col-4 p-2 px-3 border-start border-end">
                        <span class="text-dark small text-uppercase d-block fw-semibold overview-label">Category / Brand</span>
                        <span class="fw-bold text-dark overview-value">{{ $selectedProduct->category->name ?? 'N/A' }} | {{ $selectedProduct->brand->name ?? 'N/A' }}</span>
                    </div>
                    <div class="col-4 p-2 px-3">
                        <span class="text-dark small text-uppercase d-block fw-semibold overview-label">HSN Code / Unit</span>
                        <span class="font-monospace fw-bold text-dark overview-value">{{ $selectedProduct->hsn_code ?? 'N/A' }} | {{ $selectedProduct->unit ?? 'Pcs' }}</span>
                    </div>
                </div>
                <div class="row g-0">
                    <div class="col-4 p-2 px-3">
                        <span class="text-dark small text-uppercase d-block fw-semibold overview-label">Current Stock Qty</span>
                        <span class="font-monospace fw-bold text-dark overview-value">{{ number_format($summary['current_stock']) }} {{ $selectedProduct->unit ?? 'Pcs' }}</span>
                    </div>
                    <div class="col-4 p-2 px-3 border-start border-end">
                        <span class="text-dark small text-uppercase d-block fw-semibold overview-label">Cost Price</span>
                        <span class="font-monospace fw-bold text-dark overview-value">₹{{ number_format($summary['cost_price'], 2) }}</span>
                    </div>
                    <div class="col-4 p-2 px-3">
                        <span class="text-dark small text-uppercase d-block fw-semibold overview-label">Selling Price</span>
                        <span class="font-monospace fw-bold text-dark overview-value">₹{{ number_format($summary['selling_price'], 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="row mb-3 report-summary-row">
                <div class="col-12">
                    <div class="border rounded p-2 bg-light text-center report-summary-box">
                        <div class="row font-outfit fw-bold">
                            <div class="col-4">Purchased: {{ number_format($summary['total_purchased_qty']) }} Units</div>
                            <div class="col-4 border-start border-end">Sold: {{ number_format($summary['total_sold_qty']) }} Units</div>
                            <div class="col-4">Returned: {{ number_format($summary['total_returned_qty']) }} Units</div>
                        </div>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold text-dark mb-2">Stock Movement History</h6>
            <table class="table table-bordered align-middle mb-4">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 35px;">#</th>
                        <th class="text-center">Date</th>
                        <th>Type</th>
                        <th class="text-center">In / Out</th>
                        <th>Ref / Invoice No</th>
                        <th>Party / User</th>
                        <th class="text-center">Qty</th>
                        <th class="text-end">Unit Rate (₹)</th>
                        <th class="text-end">Total Amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movementHistory as $index => $item)
                        <tr>
                            <td class="text-center fw-bold">{{ $index + 1 }}</td>
                            <td class="text-center font-monospace">{{ \Carbon\Carbon::parse($item['timestamp'])->format('d-m-Y') }}</td>
                            <td>{{ $item['type'] }}</td>
                            <td class="text-center fw-bold">
                                @if($item['direction'] === 'IN')
                                    <span class="badge bg-success text-white px-2">IN</span>
                                @else
                                    <span class="badge bg-danger text-white px-2">OUT</span>
                                @endif
                            </td>
                            <td class="font-monospace fw-semibold">{{ $item['ref_no'] }}</td>
                            <td>
                                <div class="fw-semibold">{{ $item['party'] }}</div>
                                @if(!empty($item['party_type']))
                                    <span class="badge {{ $item['party_type'] === 'Supplier' ? 'bg-primary text-white' : ($item['party_type'] === 'Customer' ? 'bg-success text-white' : 'bg-warning text-dark') }} px-1.5 py-0.5" style="font-size: 9px;">
                                        {{ $item['party_type'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-center fw-bold font-monospace">
                                @if($item['direction'] === 'IN')
                                    <span class="text-success fw-bold">+{{ number_format($item['quantity']) }}</span>
                                @else
                                    <span class="text-danger fw-bold">-{{ number_format($item['quantity']) }}</span>
                                @endif
                            </td>
                            <td class="text-end font-monospace">₹{{ number_format($item['rate'], 2) }}</td>
                            <td class="text-end fw-bold font-monospace">₹{{ number_format($item['amount'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-danger fw-semibold">
                                <i class="bi bi-exclamation-circle me-1"></i> No stock movement records found for this product.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <div class="alert alert-danger text-center my-4 py-4">
                <i class="bi bi-exclamation-octagon-fill fs-2 text-danger d-block mb-2"></i>
                <h5 class="fw-bold text-danger mb-1">No Product Records Found</h5>
                <p class="text-muted small mb-0">No product or stock movement records are available for the selected criteria.</p>
            </div>
        @endif

        <div class="mt-5 text-center text-muted small border-top pt-3">
            Generated by {{ auth()->user()->name }} | {{ auth()->user()->firm->name ?? 'ERP Solution' }}
        </div>
    </div>
</body>
</html>
