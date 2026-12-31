<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchases Report - {{ auth()->user()->firm->name ?? 'ERP Solution' }}</title>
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
                <span class="small opacity-75">Purchases Procurement & Orders Summary Report</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">Purchases Report</h4>
                <span class="font-monospace opacity-75">Generated : {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="row mb-3 report-summary-row">
            <div class="col-12">
                <div class="border rounded p-2 bg-light text-center report-summary-box">
                    <div class="row font-outfit fw-bold">
                        <div class="col-3">Total Orders: {{ number_format($totalOrdersCount) }}</div>
                        <div class="col-3 border-start border-end">Grand Total: ₹{{ number_format($totalGrandTotal, 2) }}</div>
                        <div class="col-3 border-end">Total Paid: ₹{{ number_format($totalPaidAmount, 2) }}</div>
                        <div class="col-3">Pending Due: ₹{{ number_format($totalPendingAmount, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <h6 class="fw-bold text-dark mb-2">Purchase Orders List</h6>
        <table class="table table-bordered align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 35px;">#</th>
                    <th>Invoice No</th>
                    <th class="text-center">Purchase Date</th>
                    <th>Supplier Name</th>
                    <th>Project Name</th>
                    <th class="text-end">Subtotal (₹)</th>
                    <th class="text-end">Tax (₹)</th>
                    <th class="text-end">Discount (₹)</th>
                    <th class="text-end">Shipping Cost (₹)</th>
                    <th class="text-end">Grand Total (₹)</th>
                    <th class="text-end">Paid Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $index => $purchase)
                    <tr>
                        <td class="text-center fw-bold">{{ $index + 1 }}</td>
                        <td class="font-monospace fw-semibold">{{ $purchase->invoice_number }}</td>
                        <td class="text-center font-monospace">{{ $purchase->purchase_date ? \Carbon\Carbon::parse($purchase->purchase_date)->format('d-m-Y') : 'N/A' }}</td>
                        <td>{{ $purchase->supplier->company_name ?? 'N/A' }}</td>
                        <td>{{ $purchase->project_name ?? 'N/A' }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($purchase->subtotal, 2) }}</td>
                        <td class="text-end font-monospace">+₹{{ number_format($purchase->tax_amount, 2) }}</td>
                        <td class="text-end font-monospace">-₹{{ number_format($purchase->discount_amount ?? 0, 2) }}</td>
                        <td class="text-end font-monospace">+₹{{ number_format($purchase->shipping_cost ?? 0, 2) }}</td>
                        <td class="text-end fw-bold font-monospace">₹{{ number_format($purchase->grand_total, 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($purchase->paid_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center py-3 text-muted">No purchase records found.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($purchases) > 0)
                <tfoot class="table-light border-top font-outfit fw-bold">
                    <tr>
                        <td colspan="5" class="text-end">TOTALS:</td>
                        <td class="text-end font-monospace">₹{{ number_format($totalSubtotal, 2) }}</td>
                        <td class="text-end font-monospace">+₹{{ number_format($totalTaxAmount, 2) }}</td>
                        <td class="text-end font-monospace">-₹{{ number_format($totalDiscountAmount, 2) }}</td>
                        <td class="text-end font-monospace">+₹{{ number_format($totalShippingCost, 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($totalGrandTotal, 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($totalPaidAmount, 2) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="mt-5 text-center text-muted small border-top pt-3">
            Generated by {{ auth()->user()->name }} | {{ auth()->user()->firm->name ?? 'ERP Solution' }}
        </div>
    </div>
</body>
</html>
