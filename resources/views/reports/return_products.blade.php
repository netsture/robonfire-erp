@extends('layouts.app')

@section('title', 'Return Product Report')
@section('page_title', 'Return Product & Material Report')
@section('page_subtitle', 'Comprehensive history and valuation of returnable materials and customer product returns')

@section('header_actions')
    <a href="{{ route('reports.return-products.print', request()->query()) }}" target="_blank" class="btn btn-primary rounded-pill px-3 font-outfit fw-medium me-2 no-print">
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
    <h5 class="text-muted font-outfit mb-0">Return Product & Material Entry Report</h5>
    <span class="small text-muted font-monospace">Generated on: {{ now()->format('d M Y, h:i A') }}</span>
    <hr class="my-3">
</div>

<!-- KPI Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl">
        <div class="card card-custom border-0 p-3 text-white h-100" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
            <span class="small fw-semibold text-uppercase" style="color: #ffffff !important;">Total Return Entries</span>
            <h3 class="fw-bold font-outfit mt-2 mb-0" style="color: #ffffff !important;">{{ number_format($totalReturnCount) }}</h3>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl">
        <div class="card card-custom border-0 p-3 text-white h-100" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
            <span class="small fw-semibold text-uppercase" style="color: #ffffff !important;">Total Units Returned</span>
            <h3 class="fw-bold font-outfit mt-2 mb-0" style="color: #ffffff !important;">+{{ number_format($totalUnitsReturned) }}</h3>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl">
        <div class="card card-custom border-0 p-3 text-white h-100" style="background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);">
            <span class="small fw-semibold text-uppercase" style="color: #ffffff !important;">Subtotal Value</span>
            <h3 class="fw-bold font-outfit mt-2 mb-0" style="color: #ffffff !important;">₹{{ number_format($totalSubtotal, 2) }}</h3>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl">
        <div class="card card-custom border-0 p-3 text-white h-100" style="background: linear-gradient(135deg, #0891b2 0%, #0e7490 100%);">
            <span class="small fw-semibold text-uppercase" style="color: #ffffff !important;">Tax Collected</span>
            <h3 class="fw-bold font-outfit mt-2 mb-0" style="color: #ffffff !important;">+₹{{ number_format($totalTaxAmount, 2) }}</h3>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl">
        <div class="card card-custom border-0 p-3 bg-primary text-white h-100">
            <span class="text-white small fw-semibold text-uppercase" style="color: #ffffff !important;">Grand Total Returned Value</span>
            <h3 class="fw-bold font-outfit text-white mt-2 mb-0" style="color: #ffffff !important;">₹{{ number_format($totalGrandTotal, 2) }}</h3>
        </div>
    </div>
</div>

<!-- Filter Bar -->
@php
    $isSuperAdminWithFirms = auth()->user()->isSuperAdmin() && count($firms) > 0;
@endphp
<div class="card card-custom border-0 p-3 mb-4 no-print">
    <form method="GET" action="{{ route('reports.return-products') }}" class="row g-2 align-items-end">
        @if($isSuperAdminWithFirms)
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Firm</label>
                <select name="firm_id" class="form-select form-select-sm">
                    <option value="">All Firms</option>
                    @foreach($firms as $firm)
                        <option value="{{ $firm->id }}" {{ request('firm_id') == $firm->id ? 'selected' : '' }}>{{ $firm->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="col-12 {{ $isSuperAdminWithFirms ? 'col-md-2' : 'col-md-3' }}">
            <label class="form-label small fw-semibold text-muted mb-1 text-truncate d-block" title="Search Return No / Customer Name / Project Name">Search Return No / Customer Name / Project Name</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search Return No, Customer Name, Project Name" value="{{ request('search') }}">
            </div>
        </div>

        <div class="col-12 col-md-2">
            <label class="form-label small fw-semibold text-muted mb-1 text-truncate d-block">Start Date (dd-mm-yyyy)</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-calendar3"></i></span>
                <input type="text" name="start_date" class="form-control form-control-sm datepicker-ddmmyyyy" placeholder="dd-mm-yyyy" value="{{ request('start_date') ? (\Carbon\Carbon::canBeCreatedFromFormat(request('start_date'), 'd-m-Y') ? request('start_date') : \Carbon\Carbon::parse(request('start_date'))->format('d-m-Y')) : '' }}" autocomplete="off">
            </div>
        </div>

        <div class="col-12 col-md-2">
            <label class="form-label small fw-semibold text-muted mb-1 text-truncate d-block">End Date (dd-mm-yyyy)</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-calendar3"></i></span>
                <input type="text" name="end_date" class="form-control form-control-sm datepicker-ddmmyyyy" placeholder="dd-mm-yyyy" value="{{ request('end_date') ? (\Carbon\Carbon::canBeCreatedFromFormat(request('end_date'), 'd-m-Y') ? request('end_date') : \Carbon\Carbon::parse(request('end_date'))->format('d-m-Y')) : '' }}" autocomplete="off">
            </div>
        </div>

        <div class="col-12 {{ $isSuperAdminWithFirms ? 'col-md-2' : 'col-md-3' }}">
            <label class="form-label small fw-semibold text-muted mb-1 text-truncate d-block">Search Customer Name</label>
            <select name="customer_id" class="form-select form-select-sm">
                <option value="">All Customers</option>
                @foreach($customers as $cust)
                    <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->company_name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-dark btn-sm w-100 rounded-3 text-nowrap"><i class="bi bi-filter me-1"></i> Filters</button>
            <a href="{{ route('reports.return-products') }}" class="btn btn-light border btn-sm px-2 rounded-3" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<!-- Return Entries Table -->
<div class="card card-custom border-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">#</th>
                    @if(auth()->user()->isSuperAdmin())
                        <th>Firm</th>
                    @endif
                    <th>Return No</th>
                    <th>Return Date</th>
                    <th>Customer Name</th>                                        
                    <th>Project Name</th>
                    <th>Returned Items</th>
                    <th class="text-end">Subtotal (₹)</th>
                    <th class="text-end">Tax (₹)</th>
                    <th class="text-end">Discount (₹)</th>
                    <th class="text-end">Shipping Cost (₹)</th>
                    <th class="text-end">Grand Total (₹)</th>
                    <th class="text-end pe-4 no-print">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($returns as $idx => $ret)
                    <tr>
                        <td class="ps-4 text-dark fw-bold small" style="color: #000000 !important;">{{ ($returns->currentPage() - 1) * $returns->perPage() + $idx + 1 }}</td>
                        @if(auth()->user()->isSuperAdmin())
                            <td>
                                <span class="badge bg-light text-dark border">{{ $ret->firm->name ?? 'N/A' }}</span>
                            </td>
                        @endif 
                        <td>
                            <div class="fw-bold font-monospace text-dark">#{{ $ret->return_number }}</div>
                        </td>
                        <td class="small text-dark font-monospace" style="color: #000000 !important;">{{ \Carbon\Carbon::parse($ret->return_date)->format('d-m-Y') }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $ret->customer->company_name ?? 'N/A' }}</div>
                        </td>                                               
                        <td>
                            @if($ret->project_name)
                                <span class="badge text-white rounded-pill px-3 py-1 fw-semibold" style="background-color: #4f46e5;"><i class="bi bi-folder-check me-1"></i>{{ $ret->project_name }}</span>
                            @else
                                <span class="text-muted small">N/A</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-success text-white rounded-pill px-3 py-1 fw-bold">
                                <i class="bi bi-box-arrow-in-down-left me-1"></i>{{ $ret->items->sum('quantity') }} units ({{ $ret->items->count() }} items)
                            </span>
                        </td>
                        <td class="text-end font-monospace">₹{{ number_format($ret->subtotal, 2) }}</td>
                        <td class="text-end font-monospace text-muted">+₹{{ number_format($ret->tax_amount, 2) }}</td>
                        <td class="text-end font-monospace text-muted">-₹{{ number_format($ret->discount_amount ?? 0, 2) }}</td>
                        <td class="text-end font-monospace text-muted">+₹{{ number_format($ret->shipping_cost ?? 0, 2) }}</td>
                        <td class="text-end font-monospace fw-bold text-primary">₹{{ number_format($ret->grand_total, 2) }}</td>
                        <td class="text-end pe-4 no-print">
                            <a href="{{ route('returnable.show', $ret) }}" class="btn btn-sm btn-light border" target="_blank" title="View Details">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('returnable.print', $ret) }}" class="btn btn-sm btn-light border text-primary" target="_blank" title="Print Receipt">
                                <i class="bi bi-printer"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isSuperAdmin() ? 13 : 12 }}" class="text-center py-5 text-muted">
                            <i class="bi bi-box-arrow-in-left fs-1 d-block mb-2 text-secondary"></i>
                            No return material entries matching the filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($returns) > 0)
                <tfoot class="table-light border-top font-outfit fw-bold">
                    <tr>
                        <td colspan="{{ auth()->user()->isSuperAdmin() ? 7 : 6 }}" class="ps-4 text-end">TOTALS:</td>
                        <td class="text-end font-monospace">₹{{ number_format($totalSubtotal, 2) }}</td>
                        <td class="text-end font-monospace text-muted">+₹{{ number_format($totalTaxAmount, 2) }}</td>
                        <td class="text-end font-monospace text-muted">-₹{{ number_format($totalDiscountAmount, 2) }}</td>
                        <td class="text-end font-monospace text-muted">+₹{{ number_format($totalShippingCost, 2) }}</td>
                        <td class="text-end font-monospace text-primary fs-6">₹{{ number_format($totalGrandTotal, 2) }}</td>
                        <td class="no-print"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
    @if($returns->hasPages())
        <div class="p-3 border-top no-print">
            {{ $returns->links() }}
        </div>
    @endif
</div>

@endsection
