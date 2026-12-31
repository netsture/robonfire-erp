<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Products Report - {{ auth()->user()->firm->name ?? 'ERP Solution' }}</title>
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
                <span class="small">Products & Inventory Report</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">Products Report</h4>
                <span class="font-monospace">Generated : {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="row mb-3 report-summary-row">
            <div class="col-12">
                <div class="border rounded p-2 bg-light text-center report-summary-box">
                    <div class="row font-outfit fw-bold">
                        <div class="col-4">
                            Total Products: {{ number_format($totalProducts) }}
                        </div>
                        <div class="col-4 border-start border-end">
                            Total Stock Qty: {{ number_format($totalStock) }}
                        </div>
                        <div class="col-4">
                            Low Stock Items: {{ number_format($lowStockCount) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <h6 class="fw-bold text-dark mb-2 report-table-heading">Master Product List</h6>
        <table class="table table-bordered align-middle mb-3 report-table">
            <thead class="table-light">
                <tr>
                    <th class="text-center text-nowrap" style="width: 32px;">#</th>
                    <th class="text-nowrap">Unique ID</th>
                    <th>Product Title</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th class="text-nowrap">HSN Code</th>
                    <th class="text-end text-nowrap">Cost Price</th>
                    <th class="text-end text-nowrap">Selling Price</th>
                    <th class="text-center text-nowrap">Stock Qty</th>
                    @if(auth()->user()->isSuperAdmin())
                        <th>Firm</th>
                    @endif
                    <th class="text-center text-nowrap">Status</th>
                    <th class="text-center text-nowrap">Created Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $index => $product)
                    <tr>
                        <td class="text-center fw-bold">{{ $index + 1 }}</td>
                        <td class="font-monospace">#{{ $product->product_identifier }}</td>
                        <td class="fw-semibold">{{ $product->name }}</td>
                        <td>{{ $product->category->name ?? 'Uncategorized' }}</td>
                        <td>{{ $product->brand->name ?? 'No Brand' }}</td>
                        <td class="font-monospace">{{ $product->hsn_code ?? 'N/A' }}</td>
                        <td class="text-end">₹{{ number_format($product->cost_price, 2) }}</td>
                        <td class="text-end fw-bold">₹{{ number_format($product->selling_price, 2) }}</td>
                        <td class="text-center font-monospace">
                            <span class="{{ $product->stock_quantity <= $product->alert_quantity ? 'text-danger fw-bold' : '' }}">
                                {{ number_format($product->stock_quantity) }} {{ $product->unit }}
                            </span>
                        </td>
                        @if(auth()->user()->isSuperAdmin())
                            <td>{{ $product->firm->name ?? 'N/A' }}</td>
                        @endif
                        <td class="text-center">
                            @if($product->status === 'active')
                                <span class="badge bg-success text-white text-uppercase px-2">ACTIVE</span>
                            @else
                                <span class="badge bg-danger text-white text-uppercase px-2">INACTIVE</span>
                            @endif
                        </td>
                        <td class="text-center font-monospace text-nowrap">{{ $product->created_at ? $product->created_at->format('d-m-Y') : 'N/A' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isSuperAdmin() ? 12 : 11 }}" class="text-center py-3 text-muted">No products found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4 text-center text-muted small border-top pt-2 report-footer">
            Generated by {{ auth()->user()->name }} | {{ auth()->user()->firm->name ?? 'ERP Solution' }}
        </div>
    </div>
</body>
</html>
