@extends('layouts.app')

@section('title', 'New Returnable Entry')
@section('page_title', 'Create Returnable Entry')
@section('page_subtitle', 'Record returned products from customer/project and update inventory stock')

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
    .table .ts-control {
        border-radius: 0.25rem !important;
        padding: 0.28rem 0.65rem !important;
        font-size: 0.875rem !important;
        min-height: 31px !important;
        line-height: 1.4 !important;
    }
    .table .ts-wrapper {
        width: 100% !important;
    }
    .ts-dropdown .option {
        padding: 0.35rem 0.75rem !important;
        font-size: 0.875rem !important;
    }
</style>
@endpush

@section('header_actions')
    <a href="{{ route('returnable.index') }}" class="btn btn-outline-secondary rounded-pill px-3 font-outfit fw-medium">
        <i class="bi bi-arrow-left me-1"></i> Back to Returnable Entry
    </a>
@endsection

@section('content')
<form action="{{ route('returnable.store') }}" method="POST" id="returnForm">
    @csrf
    
    <div class="row g-3">
        <!-- Main Form Column -->
        <div class="col-12 col-xl-9 col-lg-8">
            <div class="card card-custom border-0 p-4 mb-3">
                <h5 class="fw-bold font-outfit text-dark mb-3">Returnable Details</h5>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="customer_id" class="form-label fw-semibold text-dark">Select Customer Name <span class="text-danger">*</span></label>
                        <select class="form-select @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id" required>
                            <option value="">Select or Search Customer Name</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>{{ $customer->company_name }}</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="return_number" class="form-label fw-semibold text-dark">Return No <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace bg-light @error('return_number') is-invalid @enderror" id="return_number" name="return_number" value="{{ $autoReturnNumber }}" readonly tabindex="-1" style="cursor: not-allowed;" required>
                        @error('return_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="return_date" class="form-label fw-semibold text-dark">Return Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="return_date" name="return_date" value="{{ old('return_date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="project_name" class="form-label fw-semibold text-dark">Project Name <span class="text-danger">*</span></label>
                        <select class="form-select @error('project_name') is-invalid @enderror" id="project_name" name="project_name" required>
                            <option value="">Select Customer first...</option>
                            @foreach($projectNames as $proj)
                                <option value="{{ $proj }}" {{ old('project_name') == $proj ? 'selected' : '' }}>{{ $proj === '__NONE__' ? 'General Sales (No Project)' : $proj }}</option>
                            @endforeach
                        </select>
                        @error('project_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="return_reason" class="form-label fw-semibold text-dark">Reason for Return <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('return_reason') is-invalid @enderror" id="return_reason" name="return_reason" value="{{ old('return_reason') }}" placeholder="Enter Reason for Return" required>
                        @error('return_reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Products Selector Line Items -->
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold font-outfit text-dark mb-0">Return Line Items</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addRowBtn">
                        <i class="bi bi-plus-circle me-1"></i> Add Line Item
                    </button>
                </div>

                <div id="returnableScopeBanner" class="alert alert-info py-2 px-3 small mb-3 rounded-3" role="alert">
                    <i class="bi bi-info-circle me-2"></i>Select a <strong>Customer Name</strong> and <strong>Project Name</strong> above to load sold products and returnable quantities.
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="itemsTable">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width: 200px;">Category <span class="text-danger">*</span></th>
                                <th style="min-width: 270px;">Product Item <br>(Brand) / Unique ID</th>
                                <th style="min-width: 100px;">HSN Code</th>
                                <th style="min-width: 60px;">Type</th>
                                <th style="min-width: 110px;">Qty</th>
                                <th style="min-width: 110px;">Selling Price(₹)</th>
                                <th style="min-width: 90px;">Tax (%)</th>
                                <th style="min-width: 110px;">Total (₹)</th>
                                <th style="min-width: 110px;">Total w/ Tax</th>
                                <th style="width: 50px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemsContainer">
                            @if(old('products'))
                                @foreach(old('products') as $index => $oldProduct)
                                    @php
                                        $selProd = $products->firstWhere('id', $oldProduct['id'] ?? null);
                                        $selCatId = $selProd ? $selProd->category_id : null;
                                    @endphp
                                    <tr class="item-row">
                                        <td>
                                            <select class="form-select form-select-sm category-select" required>
                                                <option value="">Select Category...</option>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat->id }}" {{ $selCatId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="products[{{ $index }}][id]" class="form-select form-select-sm product-select" required>
                                                <option value="">Select Product...</option>
                                                @foreach($products as $prod)
                                                    <option value="{{ $prod->id }}" 
                                                            data-category="{{ $prod->category_id }}" 
                                                            data-identifier="{{ $prod->product_identifier ?? '' }}"
                                                            data-hsn="{{ $prod->hsn_code ?? '' }}" 
                                                            data-unit="{{ $prod->unit }}" 
                                                            data-price="{{ $prod->selling_price }}" 
                                                            data-tax="{{ $prod->tax_percent }}"
                                                            {{ (isset($oldProduct['id']) && $oldProduct['id'] == $prod->id) ? 'selected' : '' }}>
                                                        {{ $prod->name }}{{ $prod->brand ? ' ('.$prod->brand->name.')' : '' }}{{ $prod->product_identifier ? ' ['.$prod->product_identifier.']' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm hsn-input bg-light" readonly placeholder="HSN">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm unit-input bg-light" readonly placeholder="Type">
                                        </td>
                                        <td>
                                            <input type="number" name="products[{{ $index }}][qty]" class="form-control form-control-sm qty-input" min="1" value="{{ $oldProduct['qty'] ?? 1 }}" required>
                                            <div class="qty-limit-hint text-muted mt-1" style="font-size: 11px;"></div>
                                        </td>
                                        <td>
                                            <input type="number" min="0" step="any" name="products[{{ $index }}][price]" class="form-control form-control-sm price-input" value="{{ $oldProduct['price'] ?? '1' }}" placeholder="e.g. 150" required>
                                        </td>
                                        <td>
                                            <input type="number" min="0" step="any" name="products[{{ $index }}][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="{{ $oldProduct['tax_percent'] ?? 0 }}" readonly tabindex="-1" style="cursor: not-allowed;" placeholder="0">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm line-total bg-light fw-bold" readonly value="0">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm line-total-tax bg-light fw-bold text-primary" readonly value="0">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove"><i class="bi bi-trash"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr class="item-row">
                                    <td>
                                        <select class="form-select form-select-sm category-select" required>
                                            <option value="">Select Category...</option>
                                            @foreach($categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select name="products[0][id]" class="form-select form-select-sm product-select" required>
                                            <option value="">Select Product...</option>
                                            @foreach($products as $prod)
                                                <option value="{{ $prod->id }}" data-category="{{ $prod->category_id }}" data-identifier="{{ $prod->product_identifier ?? '' }}" data-hsn="{{ $prod->hsn_code ?? '' }}" data-unit="{{ $prod->unit }}" data-price="{{ $prod->selling_price }}" data-tax="{{ $prod->tax_percent }}">
                                                    {{ $prod->name }}{{ $prod->brand ? ' ('.$prod->brand->name.')' : '' }}{{ $prod->product_identifier ? ' ['.$prod->product_identifier.']' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm hsn-input bg-light" readonly placeholder="HSN">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm unit-input bg-light" readonly placeholder="Type">
                                    </td>
                                    <td>
                                        <input type="number" name="products[0][qty]" class="form-control form-control-sm qty-input" min="1" value="1" required>
                                        <div class="qty-limit-hint text-muted mt-1" style="font-size: 11px;"></div>
                                    </td>
                                    <td>
                                        <input type="number" min="0" step="any" name="products[0][price]" class="form-control form-control-sm price-input" value="1" placeholder="e.g. 150" required>
                                    </td>
                                    <td>
                                        <input type="number" min="0" step="any" name="products[0][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="0" readonly tabindex="-1" style="cursor: not-allowed;" placeholder="0">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm line-total bg-light fw-bold" readonly value="0">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm line-total-tax bg-light fw-bold text-primary" readonly value="0">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar Summary Column -->
        <div class="col-12 col-xl-3 col-lg-4">
            <div class="card card-custom border-0 p-4 sticky-top" style="top: 90px;">
                <h5 class="fw-bold font-outfit text-dark mb-3">Return Summary</h5>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Subtotal:</span>
                    <span class="fw-bold font-outfit text-dark fs-6" id="displaySubtotal">₹0.00</span>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Total Tax:</span>
                    <span class="fw-bold font-outfit text-dark fs-6" id="displayTax">₹0.00</span>
                </div>
                <input type="hidden" id="tax_amount" name="tax_amount" value="{{ old('tax_amount', '0') }}">

                <div class="mb-3">
                    <label for="discount_amount" class="form-label small fw-semibold">Discount Amount (₹)</label>
                    <input type="number" min="0" class="form-control form-control-sm" id="discount_amount" name="discount_amount" value="{{ old('discount_amount', '0') }}">
                </div>

                <div class="mb-3">
                    <label for="shipping_cost" class="form-label small fw-semibold">Shipping Cost (₹)</label>
                    <input type="number" min="0" class="form-control form-control-sm" id="shipping_cost" name="shipping_cost" value="{{ old('shipping_cost', '0') }}">
                </div>

                <hr class="my-3">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold text-dark fs-5">Grand Total:</span>
                    <span class="fw-bold text-primary fs-4" id="displayGrandTotal">₹0.00</span>
                </div>

                <div class="mb-4">
                    <label for="notes" class="form-label fw-semibold text-dark">Return Order Notes / Remarks</label>
                    <textarea class="form-control form-control-sm" id="notes" name="notes" rows="3" placeholder="Enter return material reason, condition or remarks...">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill font-outfit fw-bold shadow-sm">
                    <i class="bi bi-check-circle me-1"></i> Submit Returnable Entry
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
    @include('partials.returnable_form_scripts', [
        'initialRowCount' => old('products') ? count(old('products')) : 1,
        'confirmLastRowAlert' => false,
        'initialProjectValue' => old('project_name', ''),
    ])
@endpush
