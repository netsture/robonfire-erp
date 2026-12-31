@extends('layouts.app')

@section('title', 'Edit Sales Order')
@section('page_title', 'Edit Sales Order: #' . $sale->invoice_number)
@section('page_subtitle', 'Modify sales order details and line items with automatic inventory recalculation')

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
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary rounded-pill px-3 font-outfit fw-medium">
        <i class="bi bi-arrow-left me-1"></i> Back to Sales
    </a>
@endsection

@section('content')
<form action="{{ route('sales.update', $sale) }}" method="POST" id="salesForm">
    @csrf
    @method('PUT')
    
    <div class="row g-3">
        <!-- Main Form Column -->
        <div class="col-12 col-xl-9 col-lg-8">
            <div class="card card-custom border-0 p-4 mb-3">
                <h5 class="fw-bold font-outfit text-dark mb-3">Edit Sales Details</h5>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <label for="customer_id" class="form-label fw-semibold text-dark">Select Customer Name <span class="text-danger">*</span></label>
                        <select class="form-select @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id" required>
                            <option value="">Select Customer Name</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ old('customer_id', $sale->customer_id) == $customer->id ? 'selected' : '' }}>{{ $customer->company_name }}</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="invoice_number" class="form-label fw-semibold text-dark">Challan No <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace @error('invoice_number') is-invalid @enderror" id="invoice_number" name="invoice_number" value="{{ old('invoice_number', $sale->invoice_number) }}" required>
                        @error('invoice_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="sale_date" class="form-label fw-semibold text-dark">Challan Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="sale_date" name="sale_date" value="{{ old('sale_date', $sale->sale_date) }}" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="project_name" class="form-label fw-semibold text-dark">Project Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('project_name') is-invalid @enderror" id="project_name" name="project_name" value="{{ old('project_name', $sale->project_name) }}" placeholder="Enter Project Name" required>
                        @error('project_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="vehicle_number" class="form-label fw-semibold text-dark">Vehicle Number</label>
                        <input type="text" class="form-control @error('vehicle_number') is-invalid @enderror" id="vehicle_number" name="vehicle_number" value="{{ old('vehicle_number', $sale->vehicle_number) }}">
                        @error('vehicle_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Line Items Table -->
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
                                <th style="min-width: 110px;">Qty</th>
                                <th style="min-width: 110px;">Selling Price(₹)</th>
                                <th style="min-width: 90px;">Tax (%)</th>
                                <th style="min-width: 110px;">Total (₹)</th>
                                <th style="min-width: 110px;">Total w/ Tax</th>
                                <th style="width: 50px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="itemsContainer">
                            @php
                                $itemsToDisplay = old('products') ?? $sale->items->toArray();
                            @endphp
                            @foreach($itemsToDisplay as $index => $item)
                                @php
                                    $prodId = $item['product_id'] ?? ($item['id'] ?? null);
                                    $selProd = $products->firstWhere('id', $prodId);
                                    $selCatId = $selProd ? $selProd->category_id : null;
                                    $qty = $item['quantity'] ?? ($item['qty'] ?? 1);
                                    $price = $item['unit_price'] ?? ($item['price'] ?? ($selProd ? $selProd->selling_price : 0));
                                    if (isset($item['tax_percent']) && old('products')) {
                                        $tax = $item['tax_percent'];
                                    } elseif (isset($item['tax_percent']) && $item['tax_percent'] !== null) {
                                        $tax = $item['tax_percent'];
                                    } elseif ($sale->subtotal > 0 && count($itemsToDisplay) === 1 && (float)$sale->tax_amount > 0) {
                                        $tax = round(((float)$sale->tax_amount / (float)$sale->subtotal) * 100, 2);
                                    } else {
                                        $tax = $selProd ? $selProd->tax_percent : 0;
                                    }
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
                                                        {{ $prodId == $prod->id ? 'selected' : '' }}>
                                                    {{ $prod->name }}{{ $prod->brand ? ' ('.$prod->brand->name.')' : '' }}{{ $prod->product_identifier ? ' ['.$prod->product_identifier.']' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="text" class="form-control form-control-sm hsn-input bg-light" readonly placeholder="HSN"></td>
                                    <td><input type="text" class="form-control form-control-sm unit-input bg-light" readonly placeholder="Type"></td>
                                    <td>
                                        <input type="number" name="products[{{ $index }}][qty]" class="form-control form-control-sm qty-input" min="1" value="{{ $qty }}" required>
                                        <div class="stock-qty-hint text-muted mt-1" style="font-size: 11px;"></div>
                                    </td>
                                    <td><input type="number" min="0" step="any" name="products[{{ $index }}][price]" class="form-control form-control-sm price-input" value="{{ $price }}" required></td>
                                    <td><input type="number" step="any" min="0" name="products[{{ $index }}][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="{{ $tax }}" readonly></td>
                                    <td><input type="text" class="form-control form-control-sm row-subtotal-input bg-light" readonly value="₹0"></td>
                                    <td><input type="text" class="form-control form-control-sm row-total-tax-input bg-light fw-bold text-dark" readonly value="₹0"></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-light border text-danger remove-row-btn"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Summary Column -->
        <div class="col-12 col-xl-3 col-lg-4">
            <div class="card card-custom border-0 p-4">
                <h5 class="fw-bold font-outfit text-dark mb-3">Order Summary</h5>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small">Subtotal:</span>
                    <span class="fw-bold text-dark" id="displaySubtotal">₹0.00</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small">Tax Total:</span>
                    <span class="fw-semibold text-dark" id="displayTax">₹0.00</span>
                </div>
                
                <div class="mb-2">
                    <label for="discount_amount" class="form-label small fw-semibold">Discount Amount (₹)</label>
                    <input type="number" step="any" min="0" class="form-control form-control-sm" id="discount_amount" name="discount_amount" value="{{ (float)old('discount_amount', $sale->discount_amount) == 0 ? 0 : old('discount_amount', $sale->discount_amount) }}">
                </div>

                <div class="mb-3">
                    <label for="shipping_cost" class="form-label small fw-semibold">Shipping Cost (₹)</label>
                    <input type="number" step="any" min="0" class="form-control form-control-sm" id="shipping_cost" name="shipping_cost" value="{{ (float)old('shipping_cost', $sale->shipping_cost) == 0 ? 0 : old('shipping_cost', $sale->shipping_cost) }}">
                </div>

                <hr class="my-3 text-muted">

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fw-bold text-dark">Grand Total:</span>
                    <span class="fs-4 fw-bold text-primary" id="displayGrandTotal">₹0.00</span>
                </div>

                <div class="mb-3">
                    <label for="payment_status" class="form-label fw-semibold text-dark">Payment Status</label>
                    <select class="form-select form-select-sm" id="payment_status" name="payment_status">
                        <option value="pending" {{ old('payment_status', $sale->payment_status) == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="paid" {{ old('payment_status', $sale->payment_status) == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ old('payment_status', $sale->payment_status) == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="partial" {{ old('payment_status', $sale->payment_status) == 'partial' ? 'selected' : '' }}>Partial</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label for="paid_amount" class="form-label fw-semibold text-dark">Paid Amount (₹)</label>
                    <input type="number" class="form-control form-control-sm" id="paid_amount" name="paid_amount" value="{{ (float)old('paid_amount', $sale->paid_amount) == 0 ? 0 : old('paid_amount', $sale->paid_amount) }}" required>
                </div>

                <div class="mb-4">
                    <label for="notes" class="form-label fw-semibold text-dark">Sales Order Notes / Remark</label>
                    <textarea class="form-control form-control-sm" id="notes" name="notes" rows="2" placeholder="Optional notes...">{{ old('notes', $sale->notes) }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 rounded-3 font-outfit fw-semibold">
                    <i class="bi bi-check-circle me-1"></i> Update Sales Order
                </button>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let rowIndex = {{ count($itemsToDisplay) }};
    const itemsContainer = document.getElementById('itemsContainer');
    const addRowBtn = document.getElementById('addRowBtn');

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
            stock: {{ (int)($prod->stock_quantity ?? 0) + (int)$sale->items->where('product_id', $prod->id)->sum('quantity') }},
            price: {{ (float)($prod->selling_price ?? 0) }},
            tax: {{ (float)($prod->tax_percent ?? 0) }}
        },
        @endforeach
    ];

    const productsMap = {};
    allProducts.forEach(p => {
        productsMap[p.id] = p;
    });

    const categoryOptions = `@foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach`;
    const productsOptions = `@foreach($products as $prod)<option value="{{ $prod->id }}" data-category="{{ $prod->category_id }}" data-identifier="{{ $prod->product_identifier ?? '' }}" data-hsn="{{ $prod->hsn_code ?? '' }}" data-unit="{{ $prod->unit }}" data-price="{{ $prod->selling_price }}" data-tax="{{ $prod->tax_percent }}">{{ $prod->name }}{{ $prod->brand ? ' ('.$prod->brand->name.')' : '' }}{{ $prod->product_identifier ? ' ['.$prod->product_identifier.']' : '' }}</option>@endforeach`;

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
                    filterProductsInRow(row);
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
                handleProductChange(row, value, true);
                if (value) {
                    const priceInput = row.querySelector('.price-input');
                    if (priceInput) {
                        const priceVal = parseFloat(priceInput.value) || 0;
                        if (priceVal <= 0) {
                            alert('Selling Price (₹) value cannot be 0. Please enter a valid selling price.');
                            priceInput.value = '';
                            setTimeout(() => priceInput.focus(), 10);
                        }
                    }
                }
            }
        });

        if (initialVal) {
            const prodObj = productsMap[initialVal];
            syncSelectOption(prodSelect, initialVal, prodObj ? prodObj.text : initialVal);
        }

        return ts;
    }

    function calculateTotals() {
        let subtotal = 0;
        let totalTax = 0;

        document.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const taxPct = parseFloat(row.querySelector('.tax-percent-input').value) || 0;

            const rowSubtotal = qty * price;
            const rowTax = (rowSubtotal * taxPct) / 100;
            const rowTotalTax = rowSubtotal + rowTax;

            subtotal += rowSubtotal;
            totalTax += rowTax;

            row.querySelector('.row-subtotal-input').value = '₹' + rowSubtotal.toFixed(2);
            row.querySelector('.row-total-tax-input').value = '₹' + rowTotalTax.toFixed(2);
        });

        const discount = parseFloat(document.getElementById('discount_amount').value) || 0;
        const shipping = parseFloat(document.getElementById('shipping_cost').value) || 0;
        const grandTotal = subtotal + totalTax - discount + shipping;

        document.getElementById('displaySubtotal').textContent = '₹' + subtotal.toFixed(2);
        document.getElementById('displayTax').textContent = '₹' + totalTax.toFixed(2);
        document.getElementById('displayGrandTotal').textContent = '₹' + Math.max(0, grandTotal).toFixed(2);

        syncPaymentStatus(false);
    }

    function updateRowStockHint(row, prodId) {
        const qtyEl = row.querySelector('.qty-input');
        const hintEl = row.querySelector('.stock-qty-hint');
        if (!qtyEl || !hintEl) return;

        if (!prodId || !productsMap[prodId]) {
            hintEl.textContent = '';
            hintEl.className = 'stock-qty-hint text-muted mt-1';
            qtyEl.classList.remove('is-invalid');
            return;
        }

        const prod = productsMap[prodId];
        const stock = parseInt(prod.stock ?? 0, 10);
        const enteredQty = parseInt(qtyEl.value || '0', 10);
        const unitStr = prod.unit ? (' ' + prod.unit) : '';

        hintEl.textContent = 'Available: ' + stock + unitStr;
        if (stock <= 0 || enteredQty > stock) {
            hintEl.className = 'stock-qty-hint text-danger fw-semibold mt-1';
            qtyEl.classList.toggle('is-invalid', enteredQty > stock);
        } else {
            hintEl.className = 'stock-qty-hint text-muted mt-1';
            qtyEl.classList.remove('is-invalid');
        }
    }

    function filterProductsInRow(row) {
        const catSelect = row.querySelector('.category-select');
        const prodSelect = row.querySelector('.product-select');
        if (!catSelect || !prodSelect) return;

        const catTs = catSelect.tomselect;
        const selectedCatId = catTs ? catTs.getValue() : catSelect.value;
        const ts = prodSelect.tomselect;

        if (ts) {
            const currentVal = ts.getValue();
            ts.clearOptions();

            let hasSelectedValid = false;
            allProducts.forEach(prod => {
                if (!selectedCatId || prod.category_id === selectedCatId) {
                    ts.addOption(prod);
                    if (prod.id === currentVal) {
                        hasSelectedValid = true;
                    }
                }
            });

            if (currentVal && hasSelectedValid) {
                ts.setValue(currentVal, true);
                const prodObj = productsMap[currentVal];
                syncSelectOption(prodSelect, currentVal, prodObj ? prodObj.text : currentVal);
            } else {
                ts.setValue('', true);
                syncSelectOption(prodSelect, '', '');
                row.querySelector('.hsn-input').value = '';
                row.querySelector('.unit-input').value = '';
                row.querySelector('.price-input').value = '';
                row.querySelector('.tax-percent-input').value = '0.00';
                updateRowStockHint(row, '');
                calculateTotals();
            }
            ts.refreshOptions(false);
        }
    }

    function handleProductChange(row, explicitVal, isUserChange = true) {
        const prodSelect = row.querySelector('.product-select');
        const ts = prodSelect ? prodSelect.tomselect : null;
        const prodId = (explicitVal !== undefined && explicitVal !== null && explicitVal !== '') 
            ? explicitVal 
            : (ts ? ts.getValue() : (prodSelect ? prodSelect.value : ''));

        if (prodId && productsMap[prodId]) {
            const prod = productsMap[prodId];
            const catSelect = row.querySelector('.category-select');
            const catTs = catSelect ? catSelect.tomselect : null;
            const currentCatVal = catTs ? catTs.getValue() : (catSelect ? catSelect.value : '');

            if (catSelect && prod.category_id && (!currentCatVal || isUserChange) && currentCatVal !== prod.category_id) {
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

            if (isUserChange) {
                row.querySelector('.price-input').value = (parseFloat(prod.price) > 0) ? parseFloat(prod.price).toFixed(2) : '';
                row.querySelector('.tax-percent-input').value = parseFloat(prod.tax || 0).toFixed(2);
            } else {
                // Initial load: keep existing values if already present
                if (!row.querySelector('.price-input').value) {
                    row.querySelector('.price-input').value = (parseFloat(prod.price) > 0) ? parseFloat(prod.price).toFixed(2) : '';
                }
                if (row.querySelector('.tax-percent-input').value === '' || isNaN(parseFloat(row.querySelector('.tax-percent-input').value))) {
                    row.querySelector('.tax-percent-input').value = parseFloat(prod.tax || 0).toFixed(2);
                }
            }
            updateRowStockHint(row, prodId);
        } else {
            syncSelectOption(prodSelect, '', '');
            row.querySelector('.hsn-input').value = '';
            row.querySelector('.unit-input').value = '';
            if (isUserChange) {
                row.querySelector('.price-input').value = '';
                row.querySelector('.tax-percent-input').value = '0.00';
            }
            updateRowStockHint(row, '');
        }
        calculateTotals();
    }

    function initRowEvents(row) {
        const catSelect = row.querySelector('.category-select');
        const prodSelect = row.querySelector('.product-select');

        if (catSelect) {
            initCategoryTomSelect(catSelect);
        }
        if (prodSelect) {
            initProductTomSelect(prodSelect);
        }

        row.querySelectorAll('.qty-input, .price-input, .tax-percent-input').forEach(input => {
            input.addEventListener('input', function() {
                if (input.classList.contains('qty-input')) {
                    const pVal = prodSelect ? (prodSelect.tomselect ? prodSelect.tomselect.getValue() : prodSelect.value) : '';
                    updateRowStockHint(row, pVal);
                }
                calculateTotals();
            });
            input.addEventListener('change', calculateTotals);
        });

        const priceEl = row.querySelector('.price-input');
        if (priceEl) {
            priceEl.addEventListener('change', function() {
                const val = parseFloat(this.value);
                if (this.value !== '' && (isNaN(val) || val <= 0)) {
                    alert('Selling Price (₹) value cannot be 0. Please enter a valid selling price.');
                    this.value = '';
                    this.focus();
                    calculateTotals();
                }
            });
        }

        row.querySelector('.remove-row-btn').addEventListener('click', function() {
            if (document.querySelectorAll('.item-row').length > 1) {
                const cSel = row.querySelector('.category-select');
                if (cSel && cSel.tomselect) {
                    cSel.tomselect.destroy();
                }
                const pSel = row.querySelector('.product-select');
                if (pSel && pSel.tomselect) {
                    pSel.tomselect.destroy();
                }
                row.remove();
                calculateTotals();
            } else {
                alert('Sales order must contain at least one line item.');
            }
        });

        // Initialize metadata without overwriting saved price/tax
        handleProductChange(row, prodSelect ? prodSelect.value : '', false);
    }

    document.querySelectorAll('.item-row').forEach(initRowEvents);

    addRowBtn.addEventListener('click', function() {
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
                <select name="products[${rowIndex}][id]" class="form-select form-select-sm product-select" required>
                    <option value="">Select Product...</option>
                    ${productsOptions}
                </select>
            </td>
            <td><input type="text" class="form-control form-control-sm hsn-input bg-light" readonly placeholder="HSN"></td>
            <td><input type="text" class="form-control form-control-sm unit-input bg-light" readonly placeholder="Type"></td>
            <td>
                <input type="number" name="products[${rowIndex}][qty]" class="form-control form-control-sm qty-input" min="1" value="1" required>
                <div class="stock-qty-hint text-muted mt-1" style="font-size: 11px;"></div>
            </td>
            <td><input type="number" min="0" step="any" name="products[${rowIndex}][price]" class="form-control form-control-sm price-input" value="" placeholder="e.g. 150" required></td>
            <td><input type="number" step="any" min="0" name="products[${rowIndex}][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="0" readonly></td>
            <td><input type="text" class="form-control form-control-sm row-subtotal-input bg-light" readonly value="₹0"></td>
            <td><input type="text" class="form-control form-control-sm row-total-tax-input bg-light fw-bold text-dark" readonly value="₹0"></td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-light border text-danger remove-row-btn"><i class="bi bi-trash"></i></button>
            </td>
        `;

        itemsContainer.appendChild(newRow);
        initRowEvents(newRow);
        rowIndex++;
        calculateTotals();
    });

    document.getElementById('discount_amount').addEventListener('input', calculateTotals);
    document.getElementById('shipping_cost').addEventListener('input', calculateTotals);

    function syncPaymentStatus(isStatusChange = false) {
        const statusSelect = document.getElementById('payment_status');
        if (!statusSelect) return;
        const status = statusSelect.value;
        const paidInput = document.getElementById('paid_amount');
        if (!paidInput) return;

        const grandTotalText = document.getElementById('displayGrandTotal').textContent.replace(/[^\d.]/g, '');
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

    const paymentStatusEl = document.getElementById('payment_status');
    if (paymentStatusEl) {
        paymentStatusEl.addEventListener('change', function() {
            syncPaymentStatus(true);
        });
    }

    const salesForm = document.getElementById('salesForm') || document.getElementById('saleForm');
    if (salesForm) {
        salesForm.addEventListener('submit', function(e) {
            const projectNameEl = document.getElementById('project_name');
            if (projectNameEl && !projectNameEl.value.trim()) {
                e.preventDefault();
                e.stopPropagation();
                alert('Please enter a Project Name.');
                projectNameEl.focus();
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

            const priceInputs = document.querySelectorAll('.price-input');
            for (let i = 0; i < priceInputs.length; i++) {
                const priceVal = parseFloat(priceInputs[i].value);
                if (isNaN(priceVal) || priceVal <= 0) {
                    e.preventDefault();
                    e.stopPropagation();
                    alert('Selling Price (₹) value cannot be 0. Please enter a valid selling price.');
                    priceInputs[i].focus();
                    return false;
                }
            }

            const statusSelect = document.getElementById('payment_status');
            const paidInput = document.getElementById('paid_amount');
            if (statusSelect && paidInput && statusSelect.value === 'partial') {
                const grandTotalText = document.getElementById('displayGrandTotal').textContent.replace(/[^\d.]/g, '');
                const grandTotalValue = parseFloat(grandTotalText) || 0;
                const val = parseFloat(paidInput.value) || 0;

                if (val > grandTotalValue + 0.001) {
                    e.preventDefault();
                    e.stopPropagation();
                    alert('Amount Received (₹' + val.toFixed(2) + ') cannot be greater than Grand Total (₹' + grandTotalValue.toFixed(2) + ').');
                    paidInput.focus();
                    return false;
                }
            }
        });
    }

    calculateTotals();
});
</script>
@endpush
@endsection
