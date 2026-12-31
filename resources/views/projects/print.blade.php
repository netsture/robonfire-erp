<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Project Entry Management Report - {{ auth()->user()->firm->name ?? 'ERP Solution' }}</title>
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
                <span class="small">Project Entry Management Report</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">Projects Report</h4>
                <span class="font-monospace">Generated : {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </div>
        </div>

        <div class="row mb-3 report-summary-row">
            <div class="col-12">
                <div class="border rounded p-2 bg-light text-center report-summary-box">
                    <div class="row font-outfit fw-bold">
                        <div class="col-3">
                            Total Projects: {{ number_format($totalProjects) }}
                        </div>
                        <div class="col-3 border-start border-end">
                            Total PO Amount: ₹{{ number_format($totalPoAmount, 2) }}
                        </div>
                        <div class="col-3 border-end">
                            Total Expenses: ₹{{ number_format($totalExpensesAmount, 2) }}
                        </div>
                        <div class="col-3">
                            Final Amount: ₹{{ number_format($totalFinalAmount, 2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <h6 class="fw-bold text-dark mb-2 report-table-heading">Projects List</h6>
        <table class="table table-bordered align-middle mb-3 report-table">
            <thead class="table-light">
                <tr>
                    <th class="text-center text-nowrap" style="width: 32px;">#</th>
                    <th>Project Name</th>
                    <th>Firm / Organization</th>
                    <th class="text-nowrap">PO Number</th>
                    <th class="text-center text-nowrap">PO Date</th>
                    <th class="text-end text-nowrap">PO Amount (₹)</th>
                    <th class="text-end text-nowrap">Total Expenses (₹)</th>
                    <th class="text-end text-nowrap">Final Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projects as $index => $project)
                    @php
                        $expensesTotal = $project->expenses->sum('amount');
                        $finalVal = $project->po_amount - $expensesTotal;
                    @endphp
                    <tr>
                        <td class="text-center fw-bold">{{ $index + 1 }}</td>
                        <td class="fw-semibold">{{ $project->project_name }}</td>
                        <td>{{ $project->firm->name ?? 'N/A' }}</td>
                        <td class="font-monospace">{{ $project->po_number }}</td>
                        <td class="text-center font-monospace">{{ $project->po_date ? \Carbon\Carbon::parse($project->po_date)->format('d-m-Y') : 'N/A' }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($project->po_amount, 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($expensesTotal, 2) }}</td>
                        <td class="text-end fw-bold font-monospace">₹{{ number_format($finalVal, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-3 text-muted">No projects found.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($projects) > 0)
                <tfoot class="table-light border-top font-outfit fw-bold">
                    <tr>
                        <td colspan="5" class="text-end">TOTALS:</td>
                        <td class="text-end font-monospace">₹{{ number_format($totalPoAmount, 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($totalExpensesAmount, 2) }}</td>
                        <td class="text-end font-monospace">₹{{ number_format($totalFinalAmount, 2) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="mt-4 text-center text-muted small border-top pt-2 report-footer">
            Generated by {{ auth()->user()->name }} | {{ auth()->user()->firm->name ?? 'ERP Solution' }}
        </div>
    </div>
</body>
</html>
