<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transaction Audit Log Report - {{ auth()->user()->firm->name ?? 'ERP Solution' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('partials.directory_print_styles')
    <style>
        .invoice-header-bg { background: linear-gradient(135deg, #0f172a 0%, #0e7490 100%) !important; }
    </style>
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
                <span class="small opacity-75">Purchases, Sales & Returns Activity Audit Report</span>
            </div>
            <div class="text-end">
                <h4 class="fw-bold mb-0">Transaction Audit</h4>
                <span class="font-monospace opacity-75">Generated: {{ now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</span>
            </div>
        </div>

        <div class="border rounded px-3 py-2 mb-2 bg-light d-flex align-items-center gap-2 report-scope-box">
            <span class="small fw-bold text-dark text-uppercase">Audit Scope:</span>
            <span class="fw-bold text-dark">{{ $selectedUser ? 'Filtered by User: ' . $selectedUser->name . ' (' . ucfirst($selectedUser->role) . ')' : 'All System Users & Transactions' }}</span>
        </div>

        <div class="row mb-3 report-summary-row">
            <div class="col-12">
                <div class="border rounded p-2 bg-light text-center report-summary-box">
                    <div class="row fw-bold">
                        <div class="col-3">Total Logs: {{ number_format($totalLogs) }}</div>
                        <div class="col-3 border-start border-end text-success">Entries: {{ number_format($totalCreated) }}</div>
                        <div class="col-3 border-end text-primary">Updates: {{ number_format($totalUpdated) }}</div>
                        <div class="col-3 text-danger">Deletions: {{ number_format($totalDeleted) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th class="text-center text-nowrap" style="width: 85px;">Date</th>
                        <th style="width: 80px;">Module</th>
                        <th style="width: 70px;">Action</th>
                        <th>Ref # / Project</th>
                        <th>Party & Amount</th>
                        <th style="width: 130px;">Performed By</th>
                        <th>Summary</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $index => $log)
                        <tr>
                            <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                            <td class="text-center font-monospace small text-nowrap">
                                {{ $log->created_at ? $log->created_at->copy()->timezone('Asia/Kolkata')->format('d-m-Y') : 'N/A' }}
                            </td>
                            <td>
                                <span class="badge text-uppercase {{ $log->module === 'purchase' ? 'bg-primary' : ($log->module === 'sale' ? 'bg-success' : 'bg-warning text-dark') }}">
                                    {{ $log->module }}
                                </span>
                            </td>
                            <td>
                                @if($log->action === 'create')
                                    <span class="badge bg-success text-white">Entry</span>
                                @elseif($log->action === 'update')
                                    <span class="badge bg-info text-white">Updated</span>
                                @elseif($log->action === 'delete')
                                    <span class="badge bg-danger text-white">Deleted</span>
                                @else
                                    <span class="badge bg-secondary text-white">{{ ucfirst($log->action) }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold font-monospace">#{{ $log->reference_no }}</div>
                                @if($log->project_name)
                                    <div class="small text-muted">Project: {{ $log->project_name }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $log->party_name }}</div>
                                <div class="font-monospace fw-bold text-primary">₹{{ number_format($log->grand_total, 2) }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $log->user->name ?? 'System' }}</div>
                                <div class="small text-muted">{{ ucfirst($log->user->role ?? 'User') }}</div>
                            </td>
                            <td class="small">
                                {{ $log->description ?? 'N/A' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No transaction audit logs recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 pt-3 border-top text-center text-muted small">
            This is an automated system audit log report generated from {{ auth()->user()->firm->name ?? 'ERP Solution' }}.
        </div>
    </div>
</body>
</html>

