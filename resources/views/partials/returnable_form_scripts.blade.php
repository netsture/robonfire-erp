<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const returnableSalesMap = @json($returnableSalesMap ?? []);
    const allCategories = [
        @foreach($categories as $cat)
        {
            id: "{{ $cat->id }}",
            name: @json($cat->name)
        },
        @endforeach
    ];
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
            price: {{ (float)($prod->selling_price ?? 0) }},
            tax: {{ (float)($prod->tax_percent ?? 0) }}
        },
        @endforeach
    ];

    const productsMap = {};
    allProducts.forEach(p => {
        productsMap[p.id] = p;
    });

    const categoriesMap = {};
    allCategories.forEach(c => {
        categoriesMap[c.id] = c;
    });

    let rowCount = {{ $initialRowCount ?? 1 }};
    const confirmLastRowAlert = {{ !empty($confirmLastRowAlert) ? 'true' : 'false' }};
    const initialProjectValue = @json($initialProjectValue ?? '');

    const customerEl = document.getElementById('customer_id');
    const projectEl = document.getElementById('project_name');
    const scopeBannerEl = document.getElementById('returnableScopeBanner');
    const itemsContainer = document.getElementById('itemsContainer');

    let customerTs = null;
    if (customerEl) {
        customerEl.required = false;
        customerTs = new TomSelect('#customer_id', {
            create: false,
            placeholder: 'Select or Search Customer Name',
            plugins: ['dropdown_input'],
            maxOptions: null
        });
    }

    let projectTs = null;
    if (projectEl) {
        projectEl.required = false;
        projectTs = new TomSelect('#project_name', {
            valueField: 'value',
            labelField: 'label',
            searchField: ['label'],
            options: [],
            create: false,
            placeholder: 'Select Customer first...',
            plugins: ['dropdown_input'],
            maxOptions: null
        });
    }

    function normalizeProjectKey(val) {
        const trimmed = (val || '').trim();
        if (!trimmed || trimmed === '__NONE__') {
            return '__NONE__';
        }
        return trimmed.toLowerCase();
    }

    function syncSelectOption(selectEl, value, text) {
        if (!selectEl) return;
        const valStr = value === null || value === undefined ? '' : String(value);
        let opt = Array.from(selectEl.options).find(o => o.value === valStr);
        if (!opt && valStr) {
            opt = document.createElement('option');
            opt.value = valStr;
            opt.textContent = text || valStr;
            selectEl.appendChild(opt);
        }
        selectEl.value = valStr;
        if (opt) {
            opt.selected = true;
        }
    }

    function getSelectedCustomerId() {
        return customerTs ? customerTs.getValue() : (customerEl ? customerEl.value : '');
    }

    function getSelectedProjectValue() {
        return projectTs ? projectTs.getValue() : (projectEl ? projectEl.value : '');
    }

    function getActiveReturnableState() {
        const custId = getSelectedCustomerId();
        const projVal = getSelectedProjectValue();

        if (Object.keys(returnableSalesMap).length === 0) {
            return { ready: false, reason: 'no_sales_at_all', products: {} };
        }
        if (!custId || !returnableSalesMap[custId]) {
            return { ready: false, reason: 'no_customer', products: {} };
        }
        if (!projVal) {
            return { ready: false, reason: 'no_project', products: {} };
        }

        const targetKey = normalizeProjectKey(projVal);
        const projObj = (returnableSalesMap[custId].projects || []).find(p => p.key === targetKey);
        if (!projObj) {
            return { ready: false, reason: 'no_project_sales', products: {} };
        }

        return {
            ready: true,
            reason: 'ok',
            custId,
            projVal: projObj.value,
            projectLabel: projObj.label,
            products: projObj.products || {}
        };
    }

    function updateScopeBanner(state) {
        if (!scopeBannerEl) return;

        scopeBannerEl.classList.remove('alert-info', 'alert-warning', 'alert-success', 'alert-danger');

        if (state.reason === 'no_sales_at_all') {
            scopeBannerEl.classList.add('alert-warning');
            scopeBannerEl.innerHTML = '<i class="bi bi-exclamation-triangle me-2"></i>No pending returnable sales found for any customer/project.';
        } else if (state.reason === 'no_customer') {
            scopeBannerEl.classList.add('alert-info');
            scopeBannerEl.innerHTML = '<i class="bi bi-info-circle me-2"></i>Select a <strong>Customer Name</strong> and <strong>Project Name</strong> above to load sold products and returnable quantities.';
        } else if (state.reason === 'no_project') {
            scopeBannerEl.classList.add('alert-info');
            scopeBannerEl.innerHTML = '<i class="bi bi-info-circle me-2"></i>Select a <strong>Project Name</strong> above for this customer to view sold items &amp; returnable quantities.';
        } else if (state.reason === 'no_project_sales') {
            scopeBannerEl.classList.add('alert-warning');
            scopeBannerEl.innerHTML = '<i class="bi bi-exclamation-triangle me-2"></i>No returnable sales items found for this Customer &amp; Project.';
        } else {
            const count = Object.keys(state.products).length;
            scopeBannerEl.classList.add('alert-success');
            scopeBannerEl.innerHTML = '<i class="bi bi-check-circle me-2"></i>Showing <strong>' + count + '</strong> returnable product(s) sold under <strong>' + state.projectLabel + '</strong> (quantities cannot exceed remaining sold balance).';
        }
    }

    function getEligibleProductsForActiveState() {
        const state = getActiveReturnableState();
        if (!state.ready) return [];

        return allProducts
            .filter(p => Boolean(state.products[p.id] && state.products[p.id].remaining_qty > 0))
            .map(p => ({
                ...p,
                sold_qty: state.products[p.id].sold_qty,
                returned_qty: state.products[p.id].returned_qty,
                remaining_qty: state.products[p.id].remaining_qty
            }));
    }

    function getEligibleCategoriesForActiveState() {
        const eligibleProducts = getEligibleProductsForActiveState();
        const catIds = new Set(eligibleProducts.map(p => p.category_id).filter(Boolean));
        return allCategories.filter(c => catIds.has(c.id));
    }

    function updateRowQtyLimit(row, prodId, state) {
        const qtyEl = row.querySelector('.qty-input');
        const hintEl = row.querySelector('.qty-limit-hint');
        if (!qtyEl) return;

        if (!state || !state.ready || !prodId || !state.products[prodId]) {
            qtyEl.removeAttribute('max');
            qtyEl.classList.remove('is-invalid');
            if (hintEl) hintEl.textContent = '';
            return;
        }

        const bal = state.products[prodId];
        const prod = productsMap[prodId];
        const unitLabel = (prod && prod.unit) ? (' ' + prod.unit) : '';
        qtyEl.max = bal.remaining_qty;

        if (hintEl) {
            hintEl.textContent = 'Sold: ' + bal.sold_qty + unitLabel + ' | Max Return: ' + bal.remaining_qty + unitLabel;
        }

        const val = parseInt(qtyEl.value || '0', 10);
        if (val > bal.remaining_qty) {
            qtyEl.classList.add('is-invalid');
        } else {
            qtyEl.classList.remove('is-invalid');
        }
    }

    function initCategoryTomSelect(catSelect) {
        if (!catSelect || catSelect.tomselect) return catSelect ? catSelect.tomselect : null;

        const row = catSelect.closest('.item-row');
        const initialVal = catSelect.value || '';
        const eligibleCats = getEligibleCategoriesForActiveState();

        catSelect.required = false;

        const ts = new TomSelect(catSelect, {
            valueField: 'id',
            labelField: 'name',
            searchField: ['name'],
            options: eligibleCats,
            items: (initialVal && eligibleCats.some(c => c.id === initialVal)) ? [initialVal] : [],
            create: false,
            placeholder: 'Search Category...',
            plugins: ['dropdown_input'],
            dropdownParent: 'body',
            maxOptions: null,
            closeAfterSelect: true,
            sortField: {
                field: 'name',
                direction: 'asc'
            },
            onChange: function(value) {
                const optData = categoriesMap[value];
                syncSelectOption(catSelect, value, optData ? optData.name : value);
                if (row) {
                    filterProductsInRow(row, Boolean(value));
                }
            }
        });

        ts.clear(true);
        ts.clearOptions();
        eligibleCats.forEach(c => ts.addOption(c));
        if (initialVal && eligibleCats.some(c => c.id === initialVal)) {
            ts.setValue(initialVal, true);
            syncSelectOption(catSelect, initialVal, categoriesMap[initialVal].name);
        } else {
            syncSelectOption(catSelect, '', '');
        }
        ts.refreshOptions(false);

        return ts;
    }

    function initProductTomSelect(prodSelect) {
        if (!prodSelect || prodSelect.tomselect) return prodSelect ? prodSelect.tomselect : null;

        const row = prodSelect.closest('.item-row');
        const catSelect = row ? row.querySelector('.category-select') : null;
        const catTs = catSelect ? catSelect.tomselect : null;
        const selectedCatId = catTs ? catTs.getValue() : (catSelect ? catSelect.value : '');
        const initialVal = prodSelect.value || '';

        prodSelect.required = false;

        const eligibleProducts = getEligibleProductsForActiveState()
            .filter(p => !selectedCatId || p.category_id === selectedCatId);

        const ts = new TomSelect(prodSelect, {
            valueField: 'id',
            labelField: 'text',
            searchField: ['text', 'name', 'brand', 'identifier'],
            options: eligibleProducts,
            items: (initialVal && eligibleProducts.some(p => p.id === initialVal)) ? [initialVal] : [],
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
                    const remText = data.remaining_qty !== undefined
                        ? '<span class="badge bg-info-subtle text-dark border border-info-subtle font-monospace" style="font-size: 0.72rem;">Rem: ' + escape(String(data.remaining_qty)) + (data.unit ? ' ' + escape(data.unit) : '') + '</span>'
                        : '';
                    return '<div class="py-1 px-2 d-flex justify-content-between align-items-center gap-2">' +
                        '<div>' +
                            '<span class="fw-medium text-dark">' + escape(data.name) + '</span>' +
                            (data.brand ? ' <span class="text-muted small">(' + escape(data.brand) + ')</span>' : '') +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                            remText +
                            (data.identifier ? '<span class="badge text-dark fw-bold border border-warning font-monospace" style="background-color: #fef08a; color: #713f12 !important; font-size: 0.72rem;"><i class="bi bi-qr-code me-1"></i>' + escape(data.identifier) + '</span>' : '') +
                        '</div>' +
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
            }
        });

        ts.clear(true);
        ts.clearOptions();
        eligibleProducts.forEach(prod => ts.addOption(prod));
        if (initialVal && eligibleProducts.some(p => p.id === initialVal)) {
            ts.setValue(initialVal, true);
            syncSelectOption(prodSelect, initialVal, productsMap[initialVal].text);
        } else {
            syncSelectOption(prodSelect, '', '');
        }
        ts.refreshOptions(false);

        return ts;
    }

    function clearRowFields(row, resetPriceToDefault = true) {
        const hsnEl = row.querySelector('.hsn-input');
        const unitEl = row.querySelector('.unit-input');
        const priceEl = row.querySelector('.price-input');
        const taxEl = row.querySelector('.tax-percent-input');
        if (hsnEl) hsnEl.value = '';
        if (unitEl) unitEl.value = '';
        if (resetPriceToDefault && priceEl) priceEl.value = '1';
        if (resetPriceToDefault && taxEl) taxEl.value = '0.00';
        updateRowQtyLimit(row, '', getActiveReturnableState());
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
            const matchingProducts = getEligibleProductsForActiveState()
                .filter(prod => !selectedCatId || prod.category_id === selectedCatId);
            const hasSelectedValid = Boolean(currentVal && matchingProducts.some(prod => prod.id === currentVal));

            if (!hasSelectedValid) {
                ts.clear(true);
                syncSelectOption(prodSelect, '', '');
                clearRowFields(row, true);
                calculateTotals();
            }

            ts.clearOptions();
            matchingProducts.forEach(prod => ts.addOption(prod));

            if (hasSelectedValid) {
                ts.setValue(currentVal, true);
                const prodObj = productsMap[currentVal];
                syncSelectOption(prodSelect, currentVal, prodObj ? prodObj.text : currentVal);
                updateRowQtyLimit(row, currentVal, getActiveReturnableState());
            }
            ts.refreshOptions(false);

            if (openOnFilter && selectedCatId && !hasSelectedValid && matchingProducts.length > 0) {
                setTimeout(() => {
                    ts.focus();
                    ts.open();
                }, 30);
            }
        }
    }

    function handleProductChange(row, explicitVal, isUserChange = true) {
        const prodSelect = row.querySelector('.product-select');
        const ts = prodSelect ? prodSelect.tomselect : null;
        const prodId = (explicitVal !== undefined && explicitVal !== null && explicitVal !== '')
            ? explicitVal
            : (ts ? ts.getValue() : (prodSelect ? prodSelect.value : ''));

        const state = getActiveReturnableState();

        if (prodId && productsMap[prodId]) {
            const prod = productsMap[prodId];
            const catSelect = row.querySelector('.category-select');
            const catTs = catSelect ? catSelect.tomselect : null;
            const currentCatVal = catTs ? catTs.getValue() : (catSelect ? catSelect.value : '');

            if (catSelect && prod.category_id && (!currentCatVal || isUserChange) && currentCatVal !== prod.category_id) {
                if (catTs) {
                    catTs.setValue(prod.category_id, true);
                    syncSelectOption(catSelect, prod.category_id, categoriesMap[prod.category_id] ? categoriesMap[prod.category_id].name : prod.category_id);
                } else {
                    catSelect.value = prod.category_id;
                }
            }

            syncSelectOption(prodSelect, prodId, prod.text);

            const hsnEl = row.querySelector('.hsn-input');
            const unitEl = row.querySelector('.unit-input');
            if (hsnEl) hsnEl.value = prod.hsn || '';
            if (unitEl) unitEl.value = prod.unit || '';

            if (isUserChange) {
                const priceEl = row.querySelector('.price-input');
                const taxEl = row.querySelector('.tax-percent-input');
                if (priceEl) priceEl.value = (parseFloat(prod.price) > 0) ? parseFloat(prod.price).toFixed(2) : '1';
                if (taxEl) taxEl.value = parseFloat(prod.tax || 0).toFixed(2);
            }

            updateRowQtyLimit(row, prodId, state);
        } else {
            syncSelectOption(prodSelect, '', '');
            clearRowFields(row, isUserChange);
        }
        calculateTotals();
    }

    function refreshAllRowsForCustomerProject(resetInvalidSelections = true) {
        const state = getActiveReturnableState();
        updateScopeBanner(state);

        const eligibleCats = getEligibleCategoriesForActiveState();
        const eligibleCatIds = new Set(eligibleCats.map(c => c.id));

        document.querySelectorAll('.item-row').forEach(row => {
            const catSelect = row.querySelector('.category-select');
            const prodSelect = row.querySelector('.product-select');
            const catTs = catSelect ? catSelect.tomselect : null;
            const prodTs = prodSelect ? prodSelect.tomselect : null;

            if (catTs) {
                const curCat = catTs.getValue();
                const keepCat = curCat && eligibleCatIds.has(curCat);
                catTs.clear(true);
                catTs.clearOptions();
                eligibleCats.forEach(c => catTs.addOption(c));
                if (keepCat) {
                    catTs.setValue(curCat, true);
                    syncSelectOption(catSelect, curCat, categoriesMap[curCat] ? categoriesMap[curCat].name : curCat);
                } else if (resetInvalidSelections) {
                    syncSelectOption(catSelect, '', '');
                }
                catTs.refreshOptions(false);
            }

            if (prodTs) {
                const curProd = prodTs.getValue();
                const selectedCatId = catTs ? catTs.getValue() : (catSelect ? catSelect.value : '');
                const matchingProducts = getEligibleProductsForActiveState()
                    .filter(p => !selectedCatId || p.category_id === selectedCatId);
                const keepProd = Boolean(curProd && matchingProducts.some(p => p.id === curProd));

                prodTs.clear(true);
                prodTs.clearOptions();
                matchingProducts.forEach(p => prodTs.addOption(p));

                if (keepProd) {
                    prodTs.setValue(curProd, true);
                    syncSelectOption(prodSelect, curProd, productsMap[curProd].text);
                    updateRowQtyLimit(row, curProd, state);
                } else {
                    syncSelectOption(prodSelect, '', '');
                    if (resetInvalidSelections) {
                        clearRowFields(row, true);
                    }
                }
                prodTs.refreshOptions(false);
            }
        });

        calculateTotals();
    }

    function populateProjectsForCustomer(custId, preferredProject = null, openIfMultiple = false) {
        if (!projectTs) {
            return;
        }

        projectTs.clear(true);
        projectTs.clearOptions();

        const custProjects = (custId && returnableSalesMap[custId])
            ? (returnableSalesMap[custId].projects || [])
            : [];

        custProjects.forEach(p => projectTs.addOption(p));

        if (!custId) {
            projectTs.settings.placeholder = 'Select Customer first...';
            projectTs.inputState();
            return;
        }

        projectTs.settings.placeholder = custProjects.length > 0
            ? 'Select Project Name...'
            : 'No returnable projects for this customer';
        projectTs.inputState();

        let selectedValue = '';
        if (preferredProject !== null && preferredProject !== '') {
            const prefKey = normalizeProjectKey(preferredProject);
            const matched = custProjects.find(p => p.key === prefKey);
            if (matched) {
                selectedValue = matched.value;
            }
        } else if (custProjects.length === 1) {
            selectedValue = custProjects[0].value;
        }

        if (selectedValue) {
            projectTs.setValue(selectedValue, true);
            syncSelectOption(projectEl, selectedValue, selectedValue);
        } else {
            syncSelectOption(projectEl, '', '');
            if (openIfMultiple && custProjects.length > 1) {
                setTimeout(() => {
                    projectTs.focus();
                    projectTs.open();
                }, 30);
            }
        }

        projectTs.refreshOptions(false);
    }

    function refreshProjectsForCustomer(custId, preferredProject = null, openIfMultiple = false) {
        populateProjectsForCustomer(custId, preferredProject, openIfMultiple);
        refreshAllRowsForCustomerProject(preferredProject === null);
    }

    if (customerTs) {
        customerTs.on('change', function(custId) {
            refreshProjectsForCustomer(custId, null, true);
        });
    }

    if (projectTs) {
        projectTs.on('change', function(val) {
            syncSelectOption(projectEl, val || '', val || '');
            refreshAllRowsForCustomerProject(true);
        });
    }

    document.getElementById('addRowBtn').addEventListener('click', function () {
        const newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <td>
                <select class="form-select form-select-sm category-select" required>
                    <option value="">Select Category...</option>
                </select>
            </td>
            <td>
                <select name="products[${rowCount}][id]" class="form-select form-select-sm product-select" required>
                    <option value="">Select Product...</option>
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
                <div class="qty-limit-hint text-muted mt-1" style="font-size: 11px;"></div>
            </td>
            <td>
                <input type="number" step="any" min="0" name="products[${rowCount}][price]" class="form-control form-control-sm price-input" value="1" placeholder="e.g. 150" required>
            </td>
            <td>
                <input type="number" step="any" min="0" name="products[${rowCount}][tax_percent]" class="form-control form-control-sm tax-percent-input bg-light" value="0.00" readonly tabindex="-1" style="cursor: not-allowed;" placeholder="0.00">
            </td>
            <td>
                <input type="text" class="form-control form-control-sm line-total bg-light fw-bold" readonly value="0.00">
            </td>
            <td>
                <input type="text" class="form-control form-control-sm line-total-tax bg-light fw-bold text-primary" readonly value="0.00">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove"><i class="bi bi-trash"></i></button>
            </td>
        `;
        itemsContainer.appendChild(newRow);

        const newCatSelect = newRow.querySelector('.category-select');
        if (newCatSelect) initCategoryTomSelect(newCatSelect);

        const newProdSelect = newRow.querySelector('.product-select');
        if (newProdSelect) initProductTomSelect(newProdSelect);

        rowCount++;
        calculateTotals();
    });

    itemsContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-row-btn')) {
            const rows = document.querySelectorAll('.item-row');
            if (rows.length > 1) {
                const rowToRemove = e.target.closest('.item-row');
                const catSelect = rowToRemove.querySelector('.category-select');
                if (catSelect && catSelect.tomselect) catSelect.tomselect.destroy();
                const prodSelect = rowToRemove.querySelector('.product-select');
                if (prodSelect && prodSelect.tomselect) prodSelect.tomselect.destroy();
                rowToRemove.remove();
                calculateTotals();
            } else if (confirmLastRowAlert) {
                alert('Return entry must contain at least one line item.');
            }
        }
    });

    itemsContainer.addEventListener('input', function(e) {
        if (e.target.classList.contains('qty-input')) {
            const row = e.target.closest('.item-row');
            const prodSelect = row ? row.querySelector('.product-select') : null;
            const prodId = prodSelect ? (prodSelect.tomselect ? prodSelect.tomselect.getValue() : prodSelect.value) : '';
            updateRowQtyLimit(row, prodId, getActiveReturnableState());
            calculateTotals();
        } else if (e.target.classList.contains('price-input') || e.target.classList.contains('tax-percent-input')) {
            calculateTotals();
        }
    });

    const discountEl = document.getElementById('discount_amount');
    const shippingEl = document.getElementById('shipping_cost');
    const taxAmountEl = document.getElementById('tax_amount');
    if (discountEl) discountEl.addEventListener('input', calculateTotals);
    if (shippingEl) shippingEl.addEventListener('input', calculateTotals);
    if (taxAmountEl) taxAmountEl.addEventListener('input', calculateTotals);

    function calculateTotals() {
        let subtotal = 0;
        let calculatedTax = 0;

        document.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input')?.value || 0);
            const price = parseFloat(row.querySelector('.price-input')?.value || 0);
            const taxPercent = parseFloat(row.querySelector('.tax-percent-input')?.value || 0);

            const lineTotal = qty * price;
            const lineTax = (lineTotal * taxPercent) / 100;
            const lineTotalWithTax = lineTotal + lineTax;

            const lineTotalEl = row.querySelector('.line-total');
            const lineTotalTaxEl = row.querySelector('.line-total-tax');

            if (lineTotalEl) lineTotalEl.value = lineTotal.toFixed(2);
            if (lineTotalTaxEl) lineTotalTaxEl.value = lineTotalWithTax.toFixed(2);

            subtotal += lineTotal;
            calculatedTax += lineTax;
        });

        const discount = parseFloat(discountEl ? discountEl.value || 0 : 0);
        const shipping = parseFloat(shippingEl ? shippingEl.value || 0 : 0);

        if (taxAmountEl) {
            taxAmountEl.value = calculatedTax.toFixed(2);
        }

        const grandTotal = Math.max(0, subtotal - discount + calculatedTax + shipping);

        document.getElementById('displaySubtotal').innerText = '₹' + subtotal.toFixed(2);
        document.getElementById('displayTax').innerText = '₹' + calculatedTax.toFixed(2);
        document.getElementById('displayGrandTotal').innerText = '₹' + grandTotal.toFixed(2);
    }

    // Populate Customer -> Project first so initial rows initialize with active sold options
    const initialCustId = getSelectedCustomerId();
    populateProjectsForCustomer(initialCustId, initialCustId ? initialProjectValue : null, false);
    updateScopeBanner(getActiveReturnableState());

    document.querySelectorAll('.item-row').forEach(row => {
        const catSelect = row.querySelector('.category-select');
        if (catSelect) initCategoryTomSelect(catSelect);
        const prodSelect = row.querySelector('.product-select');
        if (prodSelect) {
            initProductTomSelect(prodSelect);
            const prodVal = prodSelect.tomselect ? prodSelect.tomselect.getValue() : prodSelect.value;
            if (prodVal) {
                handleProductChange(row, prodVal, false);
            }
        }
    });

    const activeForm = document.getElementById('returnableForm') || document.getElementById('returnForm');
    if (activeForm) {
        activeForm.addEventListener('submit', function(e) {
            const custId = getSelectedCustomerId();
            if (!custId) {
                e.preventDefault();
                e.stopPropagation();
                alert('Please select a Customer Name.');
                if (customerTs) customerTs.focus();
                return false;
            }

            const projVal = getSelectedProjectValue();
            if (!projVal) {
                e.preventDefault();
                e.stopPropagation();
                alert('Please select a Project Name.');
                if (projectTs) projectTs.focus();
                return false;
            }

            const state = getActiveReturnableState();
            const requestedByProduct = {};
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

                const prodObj = productsMap[chosenVal];
                syncSelectOption(prodSelect, chosenVal, prodObj ? prodObj.text : chosenVal);

                const qtyEl = row.querySelector('.qty-input');
                const qtyVal = parseInt(qtyEl ? qtyEl.value || '0' : '0', 10);
                if (isNaN(qtyVal) || qtyVal < 1) {
                    e.preventDefault();
                    e.stopPropagation();
                    alert('Quantity must be at least 1 for all line items.');
                    if (qtyEl) qtyEl.focus();
                    return false;
                }

                requestedByProduct[chosenVal] = (requestedByProduct[chosenVal] || 0) + qtyVal;

                if (!state.ready || !state.products[chosenVal] || state.products[chosenVal].sold_qty <= 0) {
                    e.preventDefault();
                    e.stopPropagation();
                    alert('Product "' + (prodObj ? prodObj.name : chosenVal) + '" was not sold to the selected Customer & Project.');
                    if (ts) ts.focus();
                    return false;
                }

                const bal = state.products[chosenVal];
                if (requestedByProduct[chosenVal] > bal.remaining_qty) {
                    e.preventDefault();
                    e.stopPropagation();
                    const unitStr = (prodObj && prodObj.unit) ? (' ' + prodObj.unit) : '';
                    alert('Return quantity (' + requestedByProduct[chosenVal] + unitStr + ') exceeds remaining returnable quantity for "' + (prodObj ? prodObj.name : chosenVal) + '".\nSold: ' + bal.sold_qty + unitStr + ', Already Returned: ' + bal.returned_qty + unitStr + ', Max Returnable: ' + bal.remaining_qty + unitStr + '.');
                    if (qtyEl) qtyEl.focus();
                    return false;
                }
            }
        });
    }

    calculateTotals();
});
</script>
