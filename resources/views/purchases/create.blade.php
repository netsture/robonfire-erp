@extends('layouts.app')

@section('title', 'New Purchase Order')
@section('page_title', 'Create Purchase Invoice')
@section('page_subtitle', 'Restock products from vendors with automatic inventory increment')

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
    <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary rounded-pill px-3 font-outfit fw-medium">
        <i class="bi bi-arrow-left me-1"></i> Back to Purchases
    </a>
@endsection

@section('content')
<form action="{{ route('purchases.store') }}" method="POST" id="purchaseForm">
    @csrf

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Please fix the following error(s):</div>
            <ul class="mb-0 small ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3">
        <!-- Main Form Column -->
        <div class="col-12 col-xl-9 col-lg-8">
            <div class="card card-custom border-0 p-4 mb-3">
                <h5 class="fw-bold font-outfit text-dark mb-3">Purchase Details</h5>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-4">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="supplier_id" class="form-label fw-semibold text-dark mb-0">Select Supplier Name <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-medium" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
                                <i class="bi bi-plus-circle me-1"></i>Add New Supplier
                            </button>
                        </div>
                        <select class="form-select @error('supplier_id') is-invalid @enderror" id="supplier_id" name="supplier_id" required>
                            <option value="">Select Supplier Name</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->company_name }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="project_name" class="form-label fw-semibold text-dark">Project Name</label>
                        <input type="text" class="form-control @error('project_name') is-invalid @enderror" id="project_name" name="project_name" value="{{ old('project_name') }}">
                        @error('project_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="invoice_number" class="form-label fw-semibold text-dark">Invoice No <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace @error('invoice_number') is-invalid @enderror" id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" placeholder="" required>
                        @error('invoice_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-2">
                        <label for="purchase_date" class="form-label fw-semibold text-dark">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="purchase_date" name="purchase_date" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                    </div>
                </div>

                <!-- Products Selector Line Items -->
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold font-outfit text-dark mb-0">Order Line Items</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="addRowBtn">
                        <i class="bi bi-plus-circle me-1"></i> Add Line Item
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="itemsTable">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width: 200px;">Category <span class="text-danger">*</span></th>
                                <th style="min-width: 270px;">Product Item <br>(Brand) / Unique ID</th>
                                <th style="min-width: 100px;">HSN Code</th>
                                <th style="min-width: 60px;">Type</th>
                                <th style="min-width: 80px;">Qty</th>
                                <th style="min-width: 110px;">Unit Cost(₹)</th>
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
                                                            data-cost="{{ $prod->cost_price }}" 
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
                                        </td>
                                        <td>
                                            <input type="number" min="0" step="any" name="products[{{ $index }}][cost]" class="form-control form-control-sm cost-input" value="{{ $oldProduct['cost'] ?? '1' }}" placeholder="e.g. 100" required>
                                        </td>
                                        <td>
                                            <input type="number" step="any" min="0" name="products[{{ $index }}][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="{{ $oldProduct['tax_percent'] ?? '0' }}" readonly>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm row-subtotal-input bg-light" readonly value="₹0">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm row-total-tax-input bg-light fw-bold text-dark" readonly value="₹0">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-light border text-danger remove-row-btn"><i class="bi bi-trash"></i></button>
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
                                                <option value="{{ $prod->id }}" 
                                                        data-category="{{ $prod->category_id }}" 
                                                        data-identifier="{{ $prod->product_identifier ?? '' }}"
                                                        data-hsn="{{ $prod->hsn_code ?? '' }}" 
                                                        data-unit="{{ $prod->unit }}" 
                                                        data-cost="{{ $prod->cost_price }}" 
                                                        data-tax="{{ $prod->tax_percent }}">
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
                                    </td>
                                    <td>
                                        <input type="number" min="0" step="any" name="products[0][cost]" class="form-control form-control-sm cost-input" value="1" placeholder="e.g. 100" required>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0" name="products[0][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="0" readonly>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm row-subtotal-input bg-light" readonly value="₹0">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm row-total-tax-input bg-light fw-bold text-dark" readonly value="₹0">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-light border text-danger remove-row-btn"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Summary & Totals Column -->
        <div class="col-12 col-xl-3 col-lg-4">
            <div class="card card-custom border-0 p-4">
                <h5 class="fw-bold font-outfit text-dark mb-3">Order Summary</h5>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Subtotal:</span>
                    <span class="fw-bold font-outfit text-dark fs-6" id="subtotalDisplay">₹0.00</span>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Total Tax:</span>
                    <span class="fw-bold font-outfit text-dark fs-6" id="taxDisplay">₹0.00</span>
                </div>

                <div class="mb-3">
                    <label for="discount_amount" class="form-label small fw-semibold">Discount Amount (₹)</label>
                    <input type="number" step="any" min="0" class="form-control form-control-sm" id="discount_amount" name="discount_amount" value="{{ old('discount_amount', '0') }}">
                </div>

                <div class="mb-3">
                    <label for="shipping_cost" class="form-label small fw-semibold">Shipping Cost (₹)</label>
                    <input type="number" step="any" min="0" class="form-control form-control-sm" id="shipping_cost" name="shipping_cost" value="{{ old('shipping_cost', '0') }}">
                </div>

                <hr>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold text-dark fs-5">Grand Total:</span>
                    <span class="fw-bold font-outfit text-primary fs-3" id="grandTotalDisplay">₹0.00</span>
                </div>

                <div class="mb-3">
                    <label for="payment_status" class="form-label small fw-semibold text-dark">Payment Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="payment_status" name="payment_status" required onchange="syncPaymentStatus(true)">
                        <option value="pending" {{ old('payment_status', 'pending') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="paid" {{ old('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ old('payment_status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="partial" {{ old('payment_status') == 'partial' ? 'selected' : '' }}>Partial</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="paid_amount" class="form-label small fw-semibold text-dark">Amount Paid (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="any" min="0" class="form-control" id="paid_amount" name="paid_amount" value="{{ old('paid_amount', '0') }}" required>
                </div>

                <div class="mb-3">
                    <label for="notes" class="form-label small fw-semibold">Purchase Order Notes / Remark</label>
                    <textarea class="form-control form-control-sm" id="notes" name="notes" rows="2" placeholder="Optional Notes...">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" id="submitPurchaseBtn" class="btn btn-primary w-100 py-2 font-outfit fw-semibold mt-2">
                    <i class="bi bi-check-circle me-1"></i> Submit Purchase Order
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Add Company Modal -->
<div class="modal fade" id="addCompanyModal" tabindex="-1" aria-labelledby="addCompanyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-outfit fw-bold" id="addCompanyModalLabel">Add New Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="ajaxAddCompanyForm">
                @csrf
                <div class="modal-body">
                    <div id="companyModalAlert" class="alert alert-danger d-none mb-3"></div>
                    
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="modal_company_name" class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="modal_company_name" name="company_name" required placeholder="e.g. FlameShield Safety Equipment">
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="modal_tax_number" class="form-label fw-semibold">GST Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="modal_tax_number" name="gst_number" required placeholder="e.g. 27AAAAA0000A1Z5">
                        </div>

                        <div class="col-12">
                            <label for="modal_address" class="form-label fw-semibold">Warehouse / Office Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="modal_address" name="address" rows="2" required placeholder="Full office/warehouse address..."></textarea>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="modal_phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="modal_phone" name="phone" required maxlength="10" minlength="10" pattern="[0-9]{10}" title="Please enter exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '');" placeholder="e.g. 9876543210">
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="modal_email" class="form-label fw-semibold">Email Address</label>
                            <input type="email" class="form-control" id="modal_email" name="email" placeholder="vendor@example.com">
                        </div>

                        <div class="col-12">
                            <label for="modal_status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="modal_status" name="status" required>
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveCompanyBtn">
                        <i class="bi bi-plus-circle me-1"></i> Add Supplier
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    let supplierSelect;
    document.addEventListener('DOMContentLoaded', function () {
        const supplierEl = document.getElementById('supplier_id');
        if (supplierEl) {
            supplierEl.required = false;
            supplierSelect = new TomSelect('#supplier_id', {
                create: false,
                placeholder: 'Search or Select Supplier',
                plugins: ['dropdown_input']
            });
        }

        let rowCount = {{ old('products') ? count(old('products')) : 1 }};

        const allProducts = [
            @foreach($products as $prod)
            {
                id: "{{ $prod->id }}",
                name: @json($prod->name),
                brand: @json($prod->brand ? $prod->brand->name : ''),
                identifier: @json($prod->product_identifier ?? ''),
                text: @json($prod->name . ($prod->brand ? ' (' . $prod->brand->name . ')' : '') . ($prod->product_identifier ? ' [' . $prod->product_identifier . ']' : '')),
                category_id: "{{ $prod->category_id ?? '' }}",
                hsn: @json($prod->hsn_code ?? ''),
                unit: @json($prod->unit ?? ''),
                cost: {{ (float)($prod->cost_price ?? 0) }},
                tax: {{ (float)($prod->tax_percent ?? 0) }}
            },
            @endforeach
        ];

        const productsMap = {};
        allProducts.forEach(p => {
            productsMap[p.id] = p;
        });

        const categoryOptions = `@foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach`;
        const productsOptions = `@foreach($products as $prod)<option value="{{ $prod->id }}" data-category="{{ $prod->category_id }}" data-identifier="{{ $prod->product_identifier ?? '' }}" data-hsn="{{ $prod->hsn_code ?? '' }}" data-unit="{{ $prod->unit }}" data-cost="{{ $prod->cost_price }}" data-tax="{{ $prod->tax_percent }}">{{ $prod->name }}{{ $prod->brand ? ' ('.$prod->brand->name.')' : '' }}{{ $prod->product_identifier ? ' ['.$prod->product_identifier.']' : '' }}</option>@endforeach`;

        function syncSelectOption(selectEl, value, text) {
            if (!selectEl) return;
            let opt = selectEl.querySelector('option[value="' + value + '"]');
            if (!opt && value) {
                opt = document.createElement('option');
                opt.value = value;
                opt.textContent = text || value;
                selectEl.appendChild(opt);
            }
            selectEl.value = value;
            if (opt) {
                opt.selected = true;
            }
        }

        function initCategoryTomSelect(catSelect) {
            if (!catSelect || catSelect.tomselect) return catSelect ? catSelect.tomselect : null;

            const row = catSelect.closest('.item-row');
            const initialVal = catSelect.value || '';

            // Disarm native HTML5 validation on hidden select
            catSelect.required = false;

            const ts = new TomSelect(catSelect, {
                create: false,
                placeholder: 'Search Category...',
                plugins: ['dropdown_input'],
                dropdownParent: 'body',
                maxOptions: null,
                closeAfterSelect: true,
                sortField: {
                    field: 'text',
                    direction: 'asc'
                },
                onChange: function(value) {
                    const optData = this.options[value];
                    syncSelectOption(catSelect, value, optData ? optData.text : value);
                    if (row) {
                        filterProductsInRow(row, Boolean(value));
                    }
                }
            });

            if (initialVal) {
                const optData = ts.options[initialVal];
                syncSelectOption(catSelect, initialVal, optData ? optData.text : initialVal);
            }

            return ts;
        }

        function initProductTomSelect(prodSelect) {
            if (!prodSelect || prodSelect.tomselect) return prodSelect ? prodSelect.tomselect : null;

            const row = prodSelect.closest('.item-row');
            const catSelect = row ? row.querySelector('.category-select') : null;
            const catTs = catSelect ? catSelect.tomselect : null;
            const selectedCatId = catTs ? catTs.getValue() : (catSelect ? catSelect.value : '');
            const initialVal = prodSelect.value || '';

            // Disarm native HTML5 validation on hidden select
            prodSelect.required = false;

            const filteredOptions = allProducts.filter(p => !selectedCatId || p.category_id === selectedCatId);

            const ts = new TomSelect(prodSelect, {
                valueField: 'id',
                labelField: 'text',
                searchField: ['text', 'name', 'brand', 'identifier'],
                options: filteredOptions,
                items: initialVal ? [initialVal] : [],
                create: false,
                placeholder: 'Search or Select Product...',
                plugins: ['dropdown_input'],
                dropdownParent: 'body',
                maxOptions: null,
                closeAfterSelect: true,
                sortField: {
                    field: 'text',
                    direction: 'asc'
                },
                render: {
                    option: function(data, escape) {
                        return '<div class="py-1 px-2 d-flex justify-content-between align-items-center gap-2">' +
                            '<div>' +
                                '<span class="fw-medium text-dark">' + escape(data.name) + '</span>' +
                                (data.brand ? ' <span class="text-muted small">(' + escape(data.brand) + ')</span>' : '') +
                            '</div>' +
                            (data.identifier ? '<span class="badge text-dark fw-bold border border-warning font-monospace" style="background-color: #fef08a; color: #713f12 !important; font-size: 0.75rem;"><i class="bi bi-qr-code me-1"></i>' + escape(data.identifier) + '</span>' : '') +
                            '</div>';
                    },
                    item: function(data, escape) {
                        return '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                            '<span>' + escape(data.name) + '</span>' +
                            (data.brand ? '<span class="text-muted small">(' + escape(data.brand) + ')</span>' : '') +
                            (data.identifier ? '<span class="badge text-dark fw-bold border border-warning font-monospace py-0 px-1 ms-1" style="background-color: #fef08a; color: #713f12 !important; font-size: 0.72rem;"><i class="bi bi-qr-code me-1"></i>' + escape(data.identifier) + '</span>' : '') +
                            '</div>';
                    }
                },
                onChange: function(value) {
                    const prodObj = productsMap[value];
                    syncSelectOption(prodSelect, value, prodObj ? prodObj.text : value);
                    handleProductChange(row, value);
                }
            });

            // Ensure TomSelect holds structured product+brand+identifier options filtered by Category
            ts.clear(true);
            ts.clearOptions();
            filteredOptions.forEach(prod => ts.addOption(prod));
            if (initialVal && productsMap[initialVal]) {
                ts.setValue(initialVal, true);
                syncSelectOption(prodSelect, initialVal, productsMap[initialVal].text);
            } else {
                syncSelectOption(prodSelect, '', '');
            }
            ts.refreshOptions(false);

            return ts;
        }

        function filterProductsInRow(row, openOnFilter = false) {
            const catSelect = row.querySelector('.category-select');
            const prodSelect = row.querySelector('.product-select');
            if (!catSelect || !prodSelect) return;

            const catTs = catSelect.tomselect;
            const selectedCatId = catTs ? catTs.getValue() : catSelect.value;
            const ts = prodSelect.tomselect;

            if (ts) {
                const currentVal = ts.getValue();
                const matchingProducts = allProducts.filter(prod => !selectedCatId || prod.category_id === selectedCatId);
                const hasSelectedValid = Boolean(currentVal && matchingProducts.some(prod => prod.id === currentVal));

                if (!hasSelectedValid) {
                    ts.clear(true);
                    syncSelectOption(prodSelect, '', '');
                    row.querySelector('.hsn-input').value = '';
                    row.querySelector('.unit-input').value = '';
                    row.querySelector('.cost-input').value = '1';
                    row.querySelector('.tax-percent-input').value = '0.00';
                    calculateTotals();
                }

                ts.clearOptions();
                matchingProducts.forEach(prod => ts.addOption(prod));

                if (hasSelectedValid) {
                    ts.setValue(currentVal, true);
                    const prodObj = productsMap[currentVal];
                    syncSelectOption(prodSelect, currentVal, prodObj ? prodObj.text : currentVal);
                }
                ts.refreshOptions(false);

                if (openOnFilter && selectedCatId && !hasSelectedValid) {
                    setTimeout(() => {
                        ts.focus();
                        ts.open();
                    }, 30);
                }
            }
        }

        function handleProductChange(row, explicitVal, preserveExistingCost = false) {
            const prodSelect = row.querySelector('.product-select');
            const ts = prodSelect ? prodSelect.tomselect : null;
            const prodId = (explicitVal !== undefined && explicitVal !== null && explicitVal !== '') 
                ? explicitVal 
                : (ts ? ts.getValue() : (prodSelect ? prodSelect.value : ''));

            const costInput = row.querySelector('.cost-input');

            if (prodId && productsMap[prodId]) {
                const prod = productsMap[prodId];
                const catSelect = row.querySelector('.category-select');
                const catTs = catSelect ? catSelect.tomselect : null;
                const currentCatVal = catTs ? catTs.getValue() : (catSelect ? catSelect.value : '');

                if (catSelect && prod.category_id && currentCatVal !== prod.category_id) {
                    if (catTs) {
                        catTs.setValue(prod.category_id, true);
                        const catOpt = catTs.options[prod.category_id];
                        syncSelectOption(catSelect, prod.category_id, catOpt ? catOpt.text : prod.category_id);
                    } else {
                        catSelect.value = prod.category_id;
                    }
                }

                syncSelectOption(prodSelect, prodId, prod.text);

                row.querySelector('.hsn-input').value = prod.hsn || '';
                row.querySelector('.unit-input').value = prod.unit || '';
                if (costInput) {
                    const existingCost = parseFloat(costInput.value) || 0;
                    if (!preserveExistingCost || existingCost <= 0) {
                        costInput.value = (prod.cost > 0) ? prod.cost.toFixed(2) : '1';
                    }
                }
                row.querySelector('.tax-percent-input').value = parseFloat(prod.tax || 0).toFixed(2);
            } else {
                syncSelectOption(prodSelect, '', '');
                row.querySelector('.hsn-input').value = '';
                row.querySelector('.unit-input').value = '';
                if (costInput && !preserveExistingCost) {
                    costInput.value = '1';
                }
                row.querySelector('.tax-percent-input').value = '0.00';
            }
            calculateTotals();
        }

        document.getElementById('addRowBtn').addEventListener('click', function () {
            const container = document.getElementById('itemsContainer');
            const newRow = document.createElement('tr');
            newRow.className = 'item-row';
            newRow.innerHTML = `
                <td>
                    <select class="form-select form-select-sm category-select" required>
                        <option value="">Select Category...</option>
                        ${categoryOptions}
                    </select>
                </td>
                <td>
                    <select name="products[${rowCount}][id]" class="form-select form-select-sm product-select" required>
                        <option value="">Select Product...</option>
                        ${productsOptions}
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm hsn-input bg-light" readonly placeholder="HSN">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm unit-input bg-light" readonly placeholder="Type">
                </td>
                <td>
                    <input type="number" name="products[${rowCount}][qty]" class="form-control form-control-sm qty-input" min="1" value="1" required>
                </td>
                <td>
                    <input type="number" min="0" step="any" name="products[${rowCount}][cost]" class="form-control form-control-sm cost-input" value="1" placeholder="e.g. 100" required>
                </td>
                <td>
                    <input type="number" step="any" min="0" name="products[${rowCount}][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="0" readonly tabindex="-1" style="cursor: not-allowed;">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm row-subtotal-input bg-light" readonly value="₹0">
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm row-total-tax-input bg-light fw-bold text-dark" readonly value="₹0">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-light border text-danger remove-row-btn"><i class="bi bi-trash"></i></button>
                </td>
            `;
            container.appendChild(newRow);

            const newCatSelect = newRow.querySelector('.category-select');
            if (newCatSelect) {
                initCategoryTomSelect(newCatSelect);
            }

            const newProdSelect = newRow.querySelector('.product-select');
            if (newProdSelect) {
                initProductTomSelect(newProdSelect);
            }

            rowCount++;
            calculateTotals();
        });

        document.getElementById('itemsContainer').addEventListener('change', function(e) {
            const row = e.target.closest('.item-row');
            if (!row) return;

            if (e.target.classList.contains('cost-input')) {
                const val = parseFloat(e.target.value);
                if (e.target.value === '' || isNaN(val) || val <= 0) {
                    e.target.value = '1';
                    calculateTotals();
                }
            }
        });

        document.getElementById('itemsContainer').addEventListener('click', function(e) {
            if (e.target.closest('.remove-row-btn')) {
                const rows = document.querySelectorAll('.item-row');
                if (rows.length > 1) {
                    const rowToRemove = e.target.closest('.item-row');
                    const catSelect = rowToRemove.querySelector('.category-select');
                    if (catSelect && catSelect.tomselect) {
                        catSelect.tomselect.destroy();
                    }
                    const prodSelect = rowToRemove.querySelector('.product-select');
                    if (prodSelect && prodSelect.tomselect) {
                        prodSelect.tomselect.destroy();
                    }
                    rowToRemove.remove();
                    calculateTotals();
                }
            }
        });

        document.getElementById('itemsContainer').addEventListener('input', function(e) {
            if (e.target.classList.contains('qty-input') || 
                e.target.classList.contains('cost-input') || 
                e.target.classList.contains('tax-percent-input')) {
                calculateTotals();
            }
        });

        document.getElementById('discount_amount').addEventListener('input', calculateTotals);
        document.getElementById('shipping_cost').addEventListener('input', calculateTotals);

        function calculateTotals() {
            let subtotal = 0;
            let totalTax = 0;

            const rows = document.querySelectorAll('.item-row');
            rows.forEach(row => {
                const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
                const cost = parseFloat(row.querySelector('.cost-input').value) || 0;
                const taxPercent = parseFloat(row.querySelector('.tax-percent-input').value) || 0;

                const rowSubtotal = qty * cost;
                const rowTax = rowSubtotal * (taxPercent / 100);
                const rowTotalTax = rowSubtotal + rowTax;

                row.querySelector('.row-subtotal-input').value = '₹' + rowSubtotal.toFixed(2);
                row.querySelector('.row-total-tax-input').value = '₹' + rowTotalTax.toFixed(2);

                subtotal += rowSubtotal;
                totalTax += rowTax;
            });

            const discount = parseFloat(document.getElementById('discount_amount').value) || 0;
            const shipping = parseFloat(document.getElementById('shipping_cost').value) || 0;
            const grandTotal = Math.max(0, subtotal + totalTax - discount + shipping);

            document.getElementById('subtotalDisplay').textContent = '₹' + subtotal.toFixed(2);
            document.getElementById('taxDisplay').textContent = '₹' + totalTax.toFixed(2);
            document.getElementById('grandTotalDisplay').textContent = '₹' + grandTotal.toFixed(2);
            
            syncPaymentStatus(false);
        }

        function syncPaymentStatus(isStatusChange = false) {
            const statusSelect = document.getElementById('payment_status');
            if (!statusSelect) return;
            const status = statusSelect.value;
            const paidInput = document.getElementById('paid_amount');
            if (!paidInput) return;

            const grandTotalText = document.getElementById('grandTotalDisplay').textContent.replace(/[^\d.]/g, '');
            const grandTotalValue = parseFloat(grandTotalText) || 0;

            if (status === 'paid') {
                paidInput.value = grandTotalValue.toFixed(2);
                paidInput.readOnly = true;
                paidInput.classList.add('bg-light');
            } else if (status === 'unpaid' || status === 'pending') {
                paidInput.value = '0';
                paidInput.readOnly = true;
                paidInput.classList.add('bg-light');
            } else if (status === 'partial') {
                if (isStatusChange) {
                    paidInput.value = '0';
                }
                paidInput.readOnly = false;
                paidInput.classList.remove('bg-light');
            }
        }

        window.syncPaymentStatus = syncPaymentStatus;

        const paymentStatusEl = document.getElementById('payment_status');
        if (paymentStatusEl) {
            paymentStatusEl.addEventListener('change', function() {
                syncPaymentStatus(true);
            });
        }

        const purchaseFormEl = document.getElementById('purchaseForm');
        const submitPurchaseBtn = document.getElementById('submitPurchaseBtn');
        let isSubmittingPurchase = false;

        window.addEventListener('pageshow', function(event) {
            if (event.persisted && submitPurchaseBtn) {
                isSubmittingPurchase = false;
                submitPurchaseBtn.disabled = false;
                submitPurchaseBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Submit Purchase Order';
            }
        });

        if (purchaseFormEl) {
            purchaseFormEl.addEventListener('submit', function(e) {
                if (isSubmittingPurchase) {
                    e.preventDefault();
                    return false;
                }

                const supplierSelectEl = document.getElementById('supplier_id');
                const chosenSupplier = supplierSelect ? supplierSelect.getValue() : (supplierSelectEl ? supplierSelectEl.value : '');
                if (!chosenSupplier) {
                    e.preventDefault();
                    e.stopPropagation();
                    alert('Please select a Supplier Name.');
                    if (supplierSelect) {
                        supplierSelect.focus();
                    } else if (supplierSelectEl) {
                        supplierSelectEl.focus();
                    }
                    return false;
                }

                const invoiceInputEl = document.getElementById('invoice_number');
                if (invoiceInputEl) {
                    invoiceInputEl.value = invoiceInputEl.value.trim();
                    if (!invoiceInputEl.value) {
                        e.preventDefault();
                        e.stopPropagation();
                        alert('Please enter an Invoice No.');
                        invoiceInputEl.focus();
                        return false;
                    }
                }

                const purchaseDateEl = document.getElementById('purchase_date');
                if (purchaseDateEl && !purchaseDateEl.value) {
                    e.preventDefault();
                    e.stopPropagation();
                    alert('Please select a Purchase Date.');
                    purchaseDateEl.focus();
                    return false;
                }

                const rows = document.querySelectorAll('.item-row');
                for (let i = 0; i < rows.length; i++) {
                    const row = rows[i];
                    const prodSelect = row.querySelector('.product-select');
                    if (!prodSelect) continue;

                    const ts = prodSelect.tomselect;
                    const chosenVal = ts ? ts.getValue() : prodSelect.value;

                    if (!chosenVal) {
                        e.preventDefault();
                        e.stopPropagation();
                        alert('Please select a Product Item for all line items.');
                        if (ts) {
                            ts.focus();
                        } else {
                            prodSelect.focus();
                        }
                        return false;
                    }

                    // Ensure underlying select has this option selected so POST data sends it!
                    const prodObj = productsMap[chosenVal];
                    syncSelectOption(prodSelect, chosenVal, prodObj ? prodObj.text : chosenVal);
                }

                const costInputs = document.querySelectorAll('.cost-input');
                for (let i = 0; i < costInputs.length; i++) {
                    const costVal = parseFloat(costInputs[i].value);
                    if (isNaN(costVal) || costVal <= 0) {
                        e.preventDefault();
                        e.stopPropagation();
                        alert('Unit Cost (₹) value cannot be 0. Please enter a valid cost.');
                        costInputs[i].focus();
                        return false;
                    }
                }

                const statusSelect = document.getElementById('payment_status');
                const paidInput = document.getElementById('paid_amount');
                if (statusSelect && paidInput && statusSelect.value === 'partial') {
                    const grandTotalText = document.getElementById('grandTotalDisplay').textContent.replace(/[^\d.]/g, '');
                    const grandTotalValue = parseFloat(grandTotalText) || 0;
                    const val = parseFloat(paidInput.value) || 0;

                    if (val > grandTotalValue + 0.001) {
                        e.preventDefault();
                        e.stopPropagation();
                        alert('Paid Amount (₹' + val.toFixed(2) + ') cannot be greater than Grand Total (₹' + grandTotalValue.toFixed(2) + ').');
                        paidInput.focus();
                        return false;
                    }
                }

                isSubmittingPurchase = true;
                if (submitPurchaseBtn) {
                    submitPurchaseBtn.disabled = true;
                    submitPurchaseBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Submitting...';
                }
            });
        }

        // Initialize TomSelect on initial rows
        document.querySelectorAll('.item-row .category-select').forEach(selectEl => {
            initCategoryTomSelect(selectEl);
        });
        document.querySelectorAll('.item-row .product-select').forEach(selectEl => {
            initProductTomSelect(selectEl);
        });

        // Initial auto-fill for old input rows if redirected back with error
        document.querySelectorAll('.item-row').forEach(row => {
            const prodSelect = row.querySelector('.product-select');
            if (prodSelect) {
                const ts = prodSelect.tomselect;
                const val = ts ? ts.getValue() : prodSelect.value;
                if (val) {
                    handleProductChange(row, val, true);
                }
            }
        });

        // Initial calculation
        calculateTotals();

        // AJAX Add Company Form Handler
        const companyForm = document.getElementById('ajaxAddCompanyForm');
        if (companyForm) {
            companyForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const alertBox = document.getElementById('companyModalAlert');
                const submitBtn = document.getElementById('saveCompanyBtn');
                alertBox.classList.add('d-none');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';

                const formData = new FormData(companyForm);

                fetch("{{ route('suppliers.store') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(response => response.json().then(data => ({ status: response.status, body: data })))
                .then(res => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-plus-circle me-1"></i> Add Supplier';

                    if (res.status === 200 || res.status === 201) {
                        if (res.body.success) {
                            if (supplierSelect) {
                                supplierSelect.addOption({ value: res.body.supplier.id, text: res.body.supplier.company_name });
                                supplierSelect.setValue(res.body.supplier.id);
                            } else {
                                const select = document.getElementById('supplier_id');
                                const option = document.createElement('option');
                                option.value = res.body.supplier.id;
                                option.textContent = res.body.supplier.company_name;
                                option.selected = true;
                                select.appendChild(option);
                            }

                            companyForm.reset();
                            const modalEl = document.getElementById('addCompanyModal');
                            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                            if (modal) {
                                modal.hide();
                            }
                        }
                    } else {
                        let errMsg = 'Company Name already exists.';
                        if (res.body.errors) {
                            const firstErrKey = Object.keys(res.body.errors)[0];
                            if (firstErrKey) {
                                errMsg = res.body.errors[firstErrKey].join(' ');
                            }
                        } else if (res.body.message) {
                            errMsg = res.body.message;
                        }
                        alertBox.textContent = errMsg;
                        alertBox.classList.remove('d-none');
                    }
                })
                .catch(err => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-plus-circle me-1"></i> Add Supplier';
                    alertBox.textContent = 'Company Name already exists.';
                    alertBox.classList.remove('d-none');
                });
            });
        }
    });
</script>
@endpush
