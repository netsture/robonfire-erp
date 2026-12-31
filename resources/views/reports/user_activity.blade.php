@extends('layouts.app')

@section('title', 'User Wise Activity & Stock Entry Report')
@section('page_title', 'User Wise Stock & Entry Details Report')
@section('page_subtitle', 'Audit trail of purchases, sales, returns, and inventory adjustments entered by each user')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-control {
        border-radius: 0.375rem !important;
        padding: 0.45rem 0.75rem !important;
        border-color: #dee2e6 !important;
        font-size: 0.9rem;
    }
    .ts-dropdown {
        border-radius: 0.5rem !important;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important;
        border: 1px solid #e2e8f0 !important;
        z-index: 1055 !important;
    }
</style>
@endpush

@section('header_actions')
    <a href="{{ route('reports.user-activity.print', request()->query()) }}" target="_blank" class="btn btn-primary rounded-pill px-3 font-outfit fw-medium me-2 no-print">
        <i class="bi bi-printer me-1"></i> Print Report
    </a>
    <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary rounded-pill px-3 font-outfit fw-medium">
        <i class="bi bi-arrow-left me-1"></i> Back to Reports
    </a>
@endsection

@section('content')

<!-- Print Header Branding -->
<div class="d-none d-print-block mb-4 text-center">
    <h3 class="fw-bold font-outfit mb-1">{{ auth()->user()->firm->name ?? 'ERP Solution' }}</h3>
    <h5 class="text-muted font-outfit mb-0">User Wise Stock & Entry Details Audit Report</h5>
    @if($selectedUser)
        <h6 class="fw-bold text-dark mt-2 mb-0">User: {{ $selectedUser->name }} (Role: {{ $selectedUser->role }})</h6>
    @else
        <h6 class="fw-bold text-dark mt-2 mb-0">All System Users</h6>
    @endif
    <span class="small text-muted font-monospace">Generated on: {{ now()->timezone('Asia/Kolkata')->format('d-m-Y, h:i A') }}</span>
    <hr class="my-3">
</div>

<!-- Summary Statistics Cards -->
<div class="row g-3 mb-4">
    <!-- Purchase Entries Card -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-custom border-0 p-3 text-white h-100 justify-content-center" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-uppercase" style="color: #ffffff !important;">Purchases Entered</span>
                <i class="bi bi-cart-plus-fill fs-4" style="color: #ffffff !important;"></i>
            </div>
            <h3 class="fw-bold font-outfit mt-1 mb-0" style="color: #ffffff !important;">{{ number_format($summary['purchase_count']) }} Orders</h3>
            <span class="small mt-1" style="color: #ffffff !important; opacity: 0.9;">Total Value: ₹{{ number_format($summary['purchase_amount'], 2) }}</span>
        </div>
    </div>

    <!-- Sales Entries Card -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-custom border-0 p-3 text-white h-100 justify-content-center" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-uppercase" style="color: #ffffff !important;">Sales Entered</span>
                <i class="bi bi-bag-check-fill fs-4" style="color: #ffffff !important;"></i>
            </div>
            <h3 class="fw-bold font-outfit mt-1 mb-0" style="color: #ffffff !important;">{{ number_format($summary['sale_count']) }} Orders</h3>
            <span class="small mt-1" style="color: #ffffff !important; opacity: 0.9;">Total Revenue: ₹{{ number_format($summary['sale_amount'], 2) }}</span>
        </div>
    </div>

    <!-- Returns Entries Card -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-custom border-0 p-3 text-white h-100 justify-content-center" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small fw-semibold text-uppercase" style="color: #ffffff !important;">Returns Entered</span>
                <i class="bi bi-box-arrow-in-left fs-4" style="color: #ffffff !important;"></i>
            </div>
            <h3 class="fw-bold font-outfit mt-1 mb-0" style="color: #ffffff !important;">{{ number_format($summary['return_count']) }} Returns</h3>
            <span class="small mt-1" style="color: #ffffff !important; opacity: 0.9;">Valuation: ₹{{ number_format($summary['return_amount'], 2) }}</span>
        </div>
    </div>

    <!-- Total Activity Entries Card -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-custom border-0 p-3 bg-dark text-white h-100 justify-content-center">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-white small fw-semibold text-uppercase">TOTAL USER ENTRIES</span>
                <i class="bi bi-card-checklist fs-4 text-warning"></i>
            </div>
            <h3 class="fw-bold font-outfit mt-1 mb-0 text-white">
                {{ number_format($summary['total_entries']) }} Entries
            </h3>
            <span class="small text-white-50 mt-1">Audit log entries recorded</span>
        </div>
    </div>
</div>


<!-- User Selection & Filter Bar -->
<div class="card card-custom border-0 p-3 mb-4 no-print">
    <form method="GET" action="{{ route('reports.user-activity') }}" class="row g-2 align-items-end" id="userReportForm">
        @if(auth()->user()->isSuperAdmin() && count($firms) > 0)
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Firm</label>
                <select name="firm_id" class="form-select form-select-sm" onchange="document.getElementById('userReportForm').submit()">
                    <option value="">All Firms</option>
                    @foreach($firms as $firm)
                        <option value="{{ $firm->id }}" {{ request('firm_id') == $firm->id ? 'selected' : '' }}>{{ $firm->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="col-12 {{ auth()->user()->isSuperAdmin() ? 'col-md-4' : 'col-md-5' }}">
            <label class="form-label small fw-semibold text-dark mb-1">Select User (Staff / Admin)</label>
            <select name="user_id" id="user_id_select" class="form-select form-select-sm">
                <option value="">All Active Users</option>
                @foreach($users as $usr)
                    <option value="{{ $usr->id }}" {{ ($selectedUser && $selectedUser->id == $usr->id) ? 'selected' : '' }}>
                        {{ $usr->name }} ({{ $usr->role }}) {{ $usr->email ? '- '.$usr->email : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-2">
            <label class="form-label small fw-semibold text-muted mb-1">Start Date</label>
            <input type="text" name="start_date" class="form-control form-control-sm datepicker-ddmmyyyy" value="{{ request('start_date') }}" placeholder="DD-MM-YYYY">
        </div>

        <div class="col-12 col-md-2">
            <label class="form-label small fw-semibold text-muted mb-1">End Date</label>
            <input type="text" name="end_date" class="form-control form-control-sm datepicker-ddmmyyyy" value="{{ request('end_date') }}" placeholder="DD-MM-YYYY">
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark btn-sm w-100 rounded-3"><i class="bi bi-filter me-1"></i>Filter</button>
            <a href="{{ route('reports.user-activity') }}" class="btn btn-light border btn-sm w-100 rounded-3">Reset</a>
        </div>
    </form>
</div>

@if($selectedUser)
    <!-- Selected User Info Banner -->
    <div class="card card-custom border-0 p-4 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle dark-symbol-avatar" style="width: 52px; height: 52px; background: linear-gradient(135deg, #0f172a 0%, #3b82f6 100%) !important;">
                <i class="bi bi-person-badge-fill fs-3 text-white"></i>
            </div>
            <div>
                <h4 class="fw-bold font-outfit text-dark mb-1">{{ $selectedUser->name }}</h4>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-primary text-white rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-shield-check me-1"></i>Role: {{ $selectedUser->role }}</span>
                    @if($selectedUser->email)
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><i class="bi bi-envelope me-1 text-muted"></i>{{ $selectedUser->email }}</span>
                    @endif
                    @if($selectedUser->firm)
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><i class="bi bi-building me-1 text-muted"></i>Firm: {{ $selectedUser->firm->name }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif

<!-- User Entry Ledger Table -->
<div class="card card-custom border-0 overflow-hidden">
    <div class="card-header bg-white border-0 py-3 px-4 d-flex align-items-center justify-content-between">
        <div>
            <h5 class="fw-bold font-outfit text-dark mb-0"><i class="bi bi-journal-text me-2 text-primary"></i>User Activity Entry Audit Log</h5>
            <span class="small text-muted">Complete breakdown of all purchase orders, sales orders, returns, and adjustments entered</span>
        </div>
        <span class="badge bg-light text-dark border font-monospace px-3 py-1.5 fw-bold">
            Total Records: {{ number_format(count($entriesLedger)) }}
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                @php
                    $sort = request('sort_by', 'raw_date');
                    $order = request('sort_order', 'desc');
                @endphp
                <tr>
                    <th class="ps-4" style="width: 50px;">#</th>
                    <th>
                        @php $nextOrder = ($sort === 'raw_date' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'raw_date', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Date & Time
                            @if($sort === 'raw_date')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        @php $nextOrder = ($sort === 'entry_type' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'entry_type', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Entry Type
                            @if($sort === 'entry_type')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        @php $nextOrder = ($sort === 'ref_no' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'ref_no', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Invoice / Ref No.
                            @if($sort === 'ref_no')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        @php $nextOrder = ($sort === 'party' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'party', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Party / Customer / Supplier
                            @if($sort === 'party')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        @php $nextOrder = ($sort === 'products_summary' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'products_summary', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Products & Items
                            @if($sort === 'products_summary')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        @php $nextOrder = ($sort === 'status' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'status', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Status
                            @if($sort === 'status')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-end">
                        @php $nextOrder = ($sort === 'amount' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'amount', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center justify-content-end">
                            Total Amount (₹)
                            @if($sort === 'amount')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                    <th class="pe-4">
                        @php $nextOrder = ($sort === 'entered_by' && $order === 'asc') ? 'desc' : 'asc'; @endphp
                        <a href="{{ route('reports.user-activity', array_merge(request()->query(), ['sort_by' => 'entered_by', 'sort_order' => $nextOrder])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Entered By
                            @if($sort === 'entered_by')
                                <i class="bi bi-arrow-{{ $order === 'asc' ? 'up' : 'down' }} ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted ms-1 small opacity-50"></i>
                            @endif
                        </a>
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse($entriesLedger as $row)
                    <tr>
                        <td class="ps-4 text-dark fw-bold small" style="color: #000000 !important;">{{ $loop->iteration }}</td>
                        <td>
                            @php $dtIst = $row['raw_date'] ? \Carbon\Carbon::parse($row['raw_date'])->timezone('Asia/Kolkata') : null; @endphp
                            <div class="fw-semibold text-dark font-monospace small text-nowrap" style="color: #000000 !important;">
                                @if($dtIst)
                                    {{ $dtIst->format('d-m-Y') }}<br>{{ $dtIst->format('h:i A') }}
                                @else
                                    N/A
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $row['badge_class'] }} rounded-pill px-3 py-1 fw-semibold">
                                {{ $row['entry_type'] }}
                            </span>
                        </td>
                        <td class="font-monospace text-dark" style="color: #000000 !important;">
                            @if($row['ref_route'])
                                <a href="{{ $row['ref_route'] }}" class="fw-bold text-dark text-decoration-none" style="color: #000000 !important;" target="_blank">
                                    {{ $row['ref_no'] }} <i class="bi bi-box-arrow-up-right small ms-1"></i>
                                </a>
                            @else
                                <span class="fw-bold text-dark" style="color: #000000 !important;">{{ $row['ref_no'] }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold text-dark mb-1">
                                @if($row['party_type'] === 'Supplier')
                                    <i class="bi bi-building me-1 text-primary"></i>
                                @elseif($row['party_type'] === 'Customer')
                                    <i class="bi bi-person-circle me-1 text-success"></i>
                                @else
                                    <i class="bi bi-box-seam me-1 text-warning"></i>
                                @endif
                                {{ $row['party'] }}
                            </div>
                            @if($row['party_type'] === 'Supplier')
                                <span class="badge rounded-pill px-2 py-0.5 small fw-semibold" style="background-color: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe;">
                                    <i class="bi bi-truck me-1"></i>Supplier
                                </span>
                            @elseif($row['party_type'] === 'Customer')
                                <span class="badge rounded-pill px-2 py-0.5 small fw-semibold" style="background-color: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">
                                    <i class="bi bi-person-check me-1"></i>Customer
                                </span>
                            @else
                                <span class="badge rounded-pill px-2 py-0.5 small fw-semibold" style="background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                    <i class="bi bi-box me-1"></i>{{ $row['party_type'] }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark mb-1">{{ $row['products_summary'] }}</div>
                            <span class="badge rounded-pill px-2.5 py-0.5 small fw-bold" style="background-color: #ede9fe; color: #6d28d9; border: 1px solid #ddd6fe;">
                                <i class="bi bi-boxes me-1"></i>{{ $row['items_count'] }} {{ $row['items_count'] == 1 ? 'Item' : 'Items' }}
                            </span>
                        </td>
                        <td>
                            @php
                                $st = strtolower($row['status'] ?? '');
                            @endphp
                            @if($st === 'paid')
                                <span class="badge bg-success text-white rounded-pill px-2.5 py-1 fw-semibold">
                                    <i class="bi bi-check-circle me-1"></i>Paid
                                </span>
                            @elseif($st === 'unpaid')
                                <span class="badge bg-danger text-white rounded-pill px-2.5 py-1 fw-semibold">
                                    <i class="bi bi-x-circle me-1"></i>Unpaid
                                </span>
                            @elseif($st === 'partial')
                                <span class="badge bg-info text-white rounded-pill px-2.5 py-1 fw-semibold">
                                    <i class="bi bi-pie-chart me-1"></i>Partial
                                </span>
                            @elseif($st === 'pending')
                                <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 fw-semibold">
                                    <i class="bi bi-clock-history me-1"></i>Pending
                                </span>
                            @elseif($st === 'returned')
                                <span class="badge rounded-pill px-2.5 py-1 fw-semibold text-white" style="background-color: #ea580c;">
                                    <i class="bi bi-arrow-return-left me-1"></i>Returned
                                </span>
                            @elseif($st === 'adjusted')
                                <span class="badge bg-dark text-white rounded-pill px-2.5 py-1 fw-semibold">
                                    <i class="bi bi-sliders me-1"></i>Adjusted
                                </span>
                            @else
                                <span class="badge bg-light text-dark border fw-semibold px-2.5 py-1 rounded-pill">
                                    {{ $row['status'] }}
                                </span>
                            @endif
                        </td>
                        <td class="text-end fw-bold font-monospace text-dark">
                            ₹{{ number_format($row['amount'], 2) }}
                        </td>
                        <td class="pe-4">
                            <div class="fw-semibold text-dark">{{ $row['entered_by'] }}</div>
                            <span class="badge bg-info-subtle text-info border py-0.5 px-2 small">{{ $row['entered_by_role'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-muted"></i>
                            <h6>No entry records found for the selected criteria.</h6>
                            <p class="small mb-0">Select a user or date range to view entry details.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const userSelect = document.getElementById('user_id_select');
    if (userSelect) {
        new TomSelect('#user_id_select', {
            create: false,
            placeholder: "Search or Select User",
            plugins: ['dropdown_input'],
            maxOptions: null,
            onChange: function(val) {
                document.getElementById('userReportForm').submit();
            }
        });
    }
});
</script>
@endpush
