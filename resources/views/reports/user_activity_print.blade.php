<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Activity Report - {{ auth()->user()->firm->name ?? 'ERP Solution' }}</title>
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
                <span class="small opacity-75">User-Wise Stock & Entry Details Audit Report</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">User Activity Audit</h4>
                <span class="font-monospace opacity-75">Generated : {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</span>
            </div>
        </div>

        <div class="border rounded px-3 py-2 mb-2 bg-light d-flex align-items-center gap-2 report-scope-box">
            <span class="small fw-bold text-dark text-uppercase">Audit Scope:</span>
            <span class="fw-bold text-dark">{{ $selectedUser ? $selectedUser->name . ' (Role: '. ucfirst($selectedUser->role) .')' : 'All System Users' }}</span>
        </div>

        <div class="row mb-3 report-summary-row">
            <div class="col-12">
                <div class="border rounded p-2 bg-light text-center report-summary-box">
                    <div class="row font-outfit fw-bold">
                        <div class="col-3">Purchases Entered: {{ number_format($summary['purchase_count']) }}</div>
                        <div class="col-3 border-start border-end">Sales Entered: {{ number_format($summary['sale_count']) }}</div>
                        <div class="col-3 border-end">Returns Entered: {{ number_format($summary['return_count']) }}</div>
                        <div class="col-3">Total Activity Entries: {{ number_format($summary['total_entries']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <h6 class="fw-bold text-dark mb-2">Recorded Activity Entries Ledger</h6>
        <table class="table table-bordered align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 35px;">#</th>
                    <th class="text-center text-nowrap" style="width: 85px;">Date</th>
                    <th>Entry Type</th>
                    <th>Ref / Invoice No</th>
                    <th>Party / Contact</th>
                    <th>Items Summary</th>
                    <th>Entered By</th>
                    <th class="text-end">Total Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entriesLedger as $index => $item)
                    <tr>
                        <td class="text-center fw-bold">{{ $index + 1 }}</td>
                        <td class="text-center font-monospace text-nowrap">{{ $item['raw_date'] ? \Carbon\Carbon::parse($item['raw_date'])->timezone('Asia/Kolkata')->format('d-m-Y') : 'N/A' }}</td>
                        <td>
                            <span class="badge {{ $item['badge_class'] ?? '' }} px-2 py-1 fw-semibold">
                                {{ $item['entry_type'] }}
                            </span>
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
                        <td>
                            <div class="small">{{ $item['products_summary'] }}</div>
                            @if(!empty($item['items_count']))
                                <span class="badge bg-secondary text-white px-1.5 py-0.5" style="font-size: 9px;">
                                    {{ $item['items_count'] }} Item(s)
                                </span>
                            @endif
                        </td>
                        <td>{{ $item['entered_by'] }}</td>
                        <td class="text-end fw-bold font-monospace">₹{{ number_format($item['amount'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-3 text-muted">No activity records found for this user/criteria.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($entriesLedger) > 0)
                <tfoot class="table-light border-top font-outfit fw-bold">
                    <tr>
                        <td colspan="7" class="text-end">TOTAL AMOUNT:</td>
                        <td class="text-end font-monospace">₹{{ number_format(collect($entriesLedger)->sum('amount'), 2) }}</td>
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
