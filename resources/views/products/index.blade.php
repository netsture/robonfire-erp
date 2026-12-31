@extends('layouts.app')

@section('title', 'Product List')
@section('page_title', 'Product & Inventory Management')
@section('page_subtitle', 'Master item list, prices, cost margins, and real-time stock levels')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<style>
    .ts-control {
        border-radius: 0.375rem !important;
        padding: 0.45rem 0.75rem !important;
        border-color: #dee2e6 !important;
        background-color: #f8f9fa !important;
        font-size: 0.9rem;
    }
    .ts-dropdown {
        border-radius: 0.5rem !important;
        box-shadow: 0 10px 25px rgba(0,0,0,0.12) !important;
        border: 1px solid #e2e8f0 !important;
        z-index: 1055 !important;
    }
    .ts-dropdown .option {
        padding: 0.35rem 0.75rem !important;
        font-size: 0.875rem !important;
    }
</style>
@endpush

@section('header_actions')
    <a href="{{ route('products.print', request()->query()) }}" target="_blank" class="btn btn-outline-secondary rounded-pill px-3 font-outfit fw-medium me-2 no-print">
        <i class="bi bi-printer me-1"></i> Print Report
    </a>
    @if(!auth()->user()->isSuperAdmin())
        <a href="{{ route('products.create') }}" class="btn btn-primary rounded-pill px-3 font-outfit fw-medium">
            <i class="bi bi-box-seam-fill me-1"></i> Add Product
        </a>
    @endif
@endsection

@section('content')

<!-- Search & Filter Bar -->
<div class="card card-custom border-0 p-3 mb-4">
    <form method="GET" action="{{ route('products.index') }}" class="row g-2 align-items-center" id="productsFilterForm">
        <div class="col-12 {{ auth()->user()->isSuperAdmin() ? 'col-md-2' : 'col-md-3' }}">
            <select name="product_id" id="products_filter_product_id" class="form-select bg-light">
                <option value="">Search Product Name / HSN Code</option>
                @foreach($filterProducts as $fp)
                    <option value="{{ $fp->id }}" {{ request('product_id') == $fp->id ? 'selected' : '' }}>
                        {{ $fp->name }}{{ $fp->brand ? ' ('.$fp->brand->name.')' : '' }}{{ $fp->hsn_code ? ' - HSN: '.$fp->hsn_code : '' }}{{ $fp->product_identifier ? ' ['.$fp->product_identifier.']' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        @if(auth()->user()->isSuperAdmin())
        <div class="col-12 col-md-2">
            <select name="firm_id" id="products_filter_firm_id" class="form-select bg-light">
                <option value="">All Firms</option>
                @foreach($firms as $firm)
                    <option value="{{ $firm->id }}" {{ request('firm_id') == $firm->id ? 'selected' : '' }}>{{ $firm->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="col-12 col-md-2">
            <select name="category_id" id="products_filter_category_id" class="form-select bg-light">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    @php
                        $isCatSelected = request('category_id') == $category->id
                            || (isset($selectedCategoryName) && $selectedCategoryName !== null && mb_strtolower(trim($category->name)) === $selectedCategoryName);
                    @endphp
                    <option value="{{ $category->id }}" {{ $isCatSelected ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2">
            <select name="brand_id" id="products_filter_brand_id" class="form-select bg-light">
                <option value="">All Brands</option>
                @foreach($brands as $brand)
                    @php
                        $isBrandSelected = request('brand_id') == $brand->id
                            || (isset($selectedBrandName) && $selectedBrandName !== null && mb_strtolower(trim($brand->name)) === $selectedBrandName);
                    @endphp
                    <option value="{{ $brand->id }}" {{ $isBrandSelected ? 'selected' : '' }}>{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-1">
            <div class="form-check pt-1">
                <input class="form-check-input" type="checkbox" name="low_stock" value="1" id="low_stock" {{ request('low_stock') ? 'checked' : '' }}>
                <label class="form-check-label small text-dark fw-medium" for="low_stock">
                    Low Stock
                </label>
            </div>
        </div>
        <div class="col-6 {{ auth()->user()->isSuperAdmin() ? 'col-md-1' : 'col-md-2' }}">
            <select name="per_page" class="form-select bg-light" title="Items per page" onchange="this.form.submit()">
                <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10 / page</option>
                <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25 / page</option>
                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 / page</option>
                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 / page</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100 rounded-3">Filter</button>
            <a href="{{ route('products.index') }}" class="btn btn-light border w-100 rounded-3">Reset</a>
        </div>
    </form>
</div>

<!-- Products Table -->
<div class="card card-custom border-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4" style="width: 50px;">#</th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'name', 'sort_order' => request('sort_by') === 'name' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Product Name /<br> Unique ID
                            @if(request('sort_by') === 'name')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    @if(auth()->user()->isSuperAdmin())
                        <th>
                            <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'firm_name', 'sort_order' => request('sort_by') === 'firm_name' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                                Firm
                                @if(request('sort_by') === 'firm_name')
                                    <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                                @else
                                    <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                                @endif
                            </a>
                        </th>
                    @endif
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'category_name', 'sort_order' => request('sort_by') === 'category_name' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Category
                            @if(request('sort_by') === 'category_name')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'brand_name', 'sort_order' => request('sort_by') === 'brand_name' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Brand
                            @if(request('sort_by') === 'brand_name')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'hsn_code', 'sort_order' => request('sort_by') === 'hsn_code' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            HSN Code
                            @if(request('sort_by') === 'hsn_code')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'unit', 'sort_order' => request('sort_by') === 'unit' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Type
                            @if(request('sort_by') === 'unit')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'cost_price', 'sort_order' => request('sort_by') === 'cost_price' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Cost Price
                            @if(request('sort_by') === 'cost_price')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'selling_price', 'sort_order' => request('sort_by') === 'selling_price' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Selling Price
                            @if(request('sort_by') === 'selling_price')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'tax_percent', 'sort_order' => request('sort_by') === 'tax_percent' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Tax (%)
                            @if(request('sort_by') === 'tax_percent')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'stock_quantity', 'sort_order' => request('sort_by') === 'stock_quantity' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            In Stock
                            @if(request('sort_by') === 'stock_quantity')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'alert_quantity', 'sort_order' => request('sort_by') === 'alert_quantity' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Low Stock
                            @if(request('sort_by') === 'alert_quantity')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'status', 'sort_order' => request('sort_by') === 'status' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Status
                            @if(request('sort_by') === 'status')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th>
                        <a href="{{ route('products.index', array_merge(request()->query(), ['sort_by' => 'created_at', 'sort_order' => request('sort_by') === 'created_at' && request('sort_order', 'asc') === 'asc' ? 'desc' : 'asc'])) }}" class="text-dark text-decoration-none d-inline-flex align-items-center">
                            Created Date
                            @if(request('sort_by') === 'created_at')
                                <i class="bi bi-arrow-{{ request('sort_order', 'asc') === 'asc' ? 'up' : 'down' }} text-primary ms-1"></i>
                            @else
                                <i class="bi bi-arrow-down-up text-muted opacity-50 ms-1 small"></i>
                            @endif
                        </a>
                    </th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $index => $product)
                    <tr>
                        <td class="ps-4 fw-bold text-muted">{{ $products->firstItem() + $index }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle dark-symbol-avatar dark-symbol-product" style="width: 40px; height: 40px;">
                                    @if(!empty($product->image) && file_exists(public_path('storage/' . $product->image)))
                                        <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="rounded-circle w-100 h-100 object-fit-cover">
                                    @else
                                        <i class="bi bi-box-seam fs-5"></i>
                                    @endif
                                </div>
                                <div>
                                    <a href="{{ route('products.show', $product) }}" class="fw-semibold text-dark text-decoration-none hover-primary">
                                        {{ $product->name }}
                                    </a>
                                    @if($product->product_identifier)
                                        <div class="mt-1">
                                            <span class="badge text-dark fw-bold border border-warning font-monospace px-2 py-0.5" style="background-color: #fef08a; color: #713f12 !important;" title="Product Unique Identifier"><i class="bi bi-qr-code me-1"></i>{{ $product->product_identifier }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        @if(auth()->user()->isSuperAdmin())
                            <td>
                                <span class="badge bg-light text-dark border">{{ $product->firm->name ?? 'N/A' }}</span>
                            </td>
                        @endif
                        <td>
                            <span class="badge bg-primary text-white rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-tag-fill me-1"></i>{{ $product->category->name }}</span>
                        </td>
                        <td>
                            @if($product->brand)
                                <span class="badge text-white rounded-pill px-3 py-1 fw-semibold" style="background-color: #6f42c1;"><i class="bi bi-award-fill me-1"></i>{{ $product->brand->name }}</span>
                            @else
                                <span class="text-muted small">N/A</span>
                            @endif
                        </td>
                        <td class="small font-monospace">
                            @if($product->hsn_code)
                                <span class="badge bg-dark text-white rounded-pill px-2.5 py-1 font-monospace fw-semibold"><i class="bi bi-hash me-1 text-warning"></i>{{ $product->hsn_code }}</span>
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-info text-white rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-rulers me-1"></i>{{ $product->unit }}</span>
                        </td>
                        <td class="text-dark small">₹{{ number_format($product->cost_price, 2) }}</td>
                        <td class="fw-bold text-dark">₹{{ number_format($product->selling_price, 2) }}</td>
                        <td>
                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold">
                                {{ number_format($product->tax_percent, 2) }}%
                            </span>
                        </td>
                        <td>
                            @if($product->isLowStock())
                                <span class="badge bg-danger text-white rounded-pill px-3 py-1 fw-bold">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $product->stock_quantity }} {{ $product->unit }}
                                </span>
                            @else
                                <span class="badge bg-success text-white rounded-pill px-3 py-1 fw-bold">
                                    <i class="bi bi-check-circle-fill me-1"></i>{{ $product->stock_quantity }} {{ $product->unit }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 fw-bold">
                                <i class="bi bi-bell-fill me-1"></i>{{ $product->alert_quantity }} {{ $product->unit }}
                            </span>
                        </td>
                        <td>
                            @if($product->status === 'active')
                                <span class="badge bg-success text-white rounded-pill px-3 py-1">Active</span>
                            @else
                                <span class="badge bg-danger text-white rounded-pill px-3 py-1">Inactive</span>
                            @endif
                        </td>
                        <td class="small text-dark font-monospace text-nowrap" style="color: #000000 !important;">
                            @if($product->created_at)
                                {{ $product->created_at->copy()->timezone('Asia/Kolkata')->format('d-m-Y') }}<br>{{ $product->created_at->copy()->timezone('Asia/Kolkata')->format('h:i A') }}
                            @else
                                N/A
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group">
                                <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-light border" title="View Audit Trail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if(!auth()->user()->isSuperAdmin())
                                    <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-light border" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product? Note: Products with existing transactions or stock history cannot be deleted.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->isSuperAdmin() ? 15 : 14 }}" class="text-center py-5 text-muted">
                            <i class="bi bi-box-seam fs-1 d-block mb-2 text-secondary"></i>
                            No products found. Click "Add Product" to add stock items.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())
        <div class="p-3 border-top">
            {{ $products->links() }}
        </div>
    @elseif($products->total() > 0)
        <div class="p-3 border-top text-muted small font-outfit">
            Showing all <span class="fw-bold text-dark">{{ $products->total() }}</span> products
        </div>
    @endif
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isSuperAdmin = @json(auth()->user()->isSuperAdmin());

    const rawCategories = [
        @foreach($allCategories as $cat)
        {
            id: "{{ $cat->id }}",
            name: @json($cat->name),
            name_key: @json(mb_strtolower(trim($cat->name))),
            firm_id: "{{ $cat->firm_id ?? '' }}"
        },
        @endforeach
    ];

    const rawBrands = [
        @foreach($allBrands as $brand)
        {
            id: "{{ $brand->id }}",
            name: @json($brand->name),
            name_key: @json(mb_strtolower(trim($brand->name))),
            firm_id: "{{ $brand->firm_id ?? '' }}"
        },
        @endforeach
    ];

    const allProducts = [
        @foreach($filterProducts as $fp)
        {
            id: "{{ $fp->id }}",
            name: @json($fp->name),
            hsn: @json($fp->hsn_code ?? ''),
            identifier: @json($fp->product_identifier ?? ''),
            category_id: "{{ $fp->category_id ?? '' }}",
            category_name: @json($fp->category ? $fp->category->name : ''),
            category_name_key: @json($fp->category ? mb_strtolower(trim($fp->category->name)) : ''),
            brand_id: "{{ $fp->brand_id ?? '' }}",
            brand_name: @json($fp->brand ? $fp->brand->name : ''),
            brand_name_key: @json($fp->brand ? mb_strtolower(trim($fp->brand->name)) : ''),
            firm_id: "{{ $fp->firm_id ?? '' }}",
            text: @json($fp->name . ($fp->brand ? ' (' . $fp->brand->name . ')' : '') . ($fp->hsn_code ? ' - HSN: ' . $fp->hsn_code : '') . ($fp->product_identifier ? ' [' . $fp->product_identifier . ']' : ''))
        },
        @endforeach
    ];

    const firmSelectEl = document.getElementById('products_filter_firm_id');
    const categorySelectEl = document.getElementById('products_filter_category_id');
    const brandSelectEl = document.getElementById('products_filter_brand_id');
    const productSelectEl = document.getElementById('products_filter_product_id');

    const emptyCategoryOption = { id: '', name: 'All Categories', name_key: '', firm_id: '' };
    const emptyBrandOption = { id: '', name: 'All Brands', name_key: '', firm_id: '' };
    const emptyProductOption = { id: '', name: 'All Products', hsn: '', identifier: '', category_id: '', category_name: '', category_name_key: '', brand_id: '', brand_name: '', brand_name_key: '', firm_id: '', text: 'Search Product Name / HSN Code' };

    let isCascading = false;

    function deduplicateByNameKey(items) {
        const seen = new Set();
        return items.filter(item => {
            if (seen.has(item.name_key)) return false;
            seen.add(item.name_key);
            return true;
        });
    }

    const categoryTs = categorySelectEl ? new TomSelect(categorySelectEl, {
        valueField: 'id',
        labelField: 'name',
        searchField: ['name'],
        options: [emptyCategoryOption, ...(isSuperAdmin ? deduplicateByNameKey(rawCategories) : rawCategories)],
        items: categorySelectEl.value ? [categorySelectEl.value] : [],
        create: false,
        allowEmptyOption: true,
        placeholder: 'All Categories',
        plugins: ['dropdown_input'],
        dropdownParent: 'body',
        maxOptions: null,
        closeAfterSelect: true,
        onChange: function () {
            if (!isCascading) {
                applyCascadingFilters('category');
            }
        }
    }) : null;

    const brandTs = brandSelectEl ? new TomSelect(brandSelectEl, {
        valueField: 'id',
        labelField: 'name',
        searchField: ['name'],
        options: [emptyBrandOption, ...(isSuperAdmin ? deduplicateByNameKey(rawBrands) : rawBrands)],
        items: brandSelectEl.value ? [brandSelectEl.value] : [],
        create: false,
        allowEmptyOption: true,
        placeholder: 'All Brands',
        plugins: ['dropdown_input'],
        dropdownParent: 'body',
        maxOptions: null,
        closeAfterSelect: true,
        onChange: function () {
            if (!isCascading) {
                applyCascadingFilters('brand');
            }
        }
    }) : null;

    const productTs = productSelectEl ? new TomSelect(productSelectEl, {
        valueField: 'id',
        labelField: 'text',
        searchField: ['text', 'name', 'hsn', 'identifier', 'brand_name', 'category_name'],
        options: [emptyProductOption, ...allProducts],
        items: productSelectEl.value ? [productSelectEl.value] : [],
        create: false,
        allowEmptyOption: true,
        placeholder: 'Search Product Name / HSN Code',
        plugins: ['dropdown_input'],
        dropdownParent: 'body',
        maxOptions: null,
        closeAfterSelect: true,
        render: {
            option: function (data, escape) {
                if (!data.id) {
                    return '<div class="py-1 px-2 text-muted">' + escape(data.text) + '</div>';
                }
                return '<div class="py-1 px-2 d-flex justify-content-between align-items-center gap-2">' +
                    '<div>' +
                        '<div class="fw-medium text-dark">' + escape(data.name) +
                            (data.brand_name ? ' <span class="text-muted small">(' + escape(data.brand_name) + ')</span>' : '') +
                        '</div>' +
                        (data.category_name ? '<div class="text-muted" style="font-size: 0.72rem;">' + escape(data.category_name) + '</div>' : '') +
                    '</div>' +
                    '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        (data.hsn ? '<span class="badge font-monospace" style="background-color: #e0e7ff; color: #3730a3; font-size: 0.72rem;">HSN: ' + escape(data.hsn) + '</span>' : '') +
                        (data.identifier ? '<span class="badge border border-warning font-monospace" style="background-color: #fef08a; color: #713f12; font-size: 0.72rem;">' + escape(data.identifier) + '</span>' : '') +
                    '</div>' +
                '</div>';
            },
            item: function (data, escape) {
                if (!data.id) {
                    return '<div class="text-muted">' + escape(data.text) + '</div>';
                }
                return '<div class="d-flex align-items-center gap-1 text-truncate">' +
                    '<span>' + escape(data.name) + '</span>' +
                    (data.hsn ? '<span class="badge font-monospace ms-1" style="background-color: #e0e7ff; color: #3730a3; font-size: 0.7rem;">' + escape(data.hsn) + '</span>' : '') +
                    '</div>';
            }
        }
    }) : null;

    function rebuildTomSelectOptions(ts, items, currentValue, emptyOption, matchByNameKey = false, rawList = []) {
        if (!ts) return '';
        ts.clearOptions();
        if (emptyOption) {
            ts.addOption(emptyOption);
        }

        let targetNameKey = '';
        if (matchByNameKey && currentValue) {
            const prevItem = rawList.find(it => it.id === currentValue);
            targetNameKey = prevItem ? prevItem.name_key : '';
        }

        let matchedId = '';
        items.forEach(item => {
            ts.addOption(item);
            if (currentValue) {
                if (item.id === currentValue) {
                    matchedId = item.id;
                } else if (matchByNameKey && targetNameKey && item.name_key === targetNameKey && !matchedId) {
                    matchedId = item.id;
                }
            }
        });

        if (matchedId) {
            ts.setValue(matchedId, true);
        } else {
            ts.clear(true);
        }
        ts.refreshOptions(false);
        return matchedId;
    }

    function applyCascadingFilters(source) {
        isCascading = true;
        try {
            const selectedFirmId = firmSelectEl ? firmSelectEl.value : '';
            let selectedCategoryId = categoryTs ? categoryTs.getValue() : '';
            let selectedBrandId = brandTs ? brandTs.getValue() : '';
            const selectedProductId = productTs ? productTs.getValue() : '';

            // 1. Filter categories when firm changes
            if (source === 'firm' || source === 'init') {
                let filteredCategories = rawCategories.filter(c => !selectedFirmId || c.firm_id === selectedFirmId);
                if (isSuperAdmin && !selectedFirmId) {
                    filteredCategories = deduplicateByNameKey(filteredCategories);
                }
                selectedCategoryId = rebuildTomSelectOptions(categoryTs, filteredCategories, selectedCategoryId, emptyCategoryOption, isSuperAdmin, rawCategories);
            }

            const selectedCatObj = selectedCategoryId ? rawCategories.find(c => c.id === selectedCategoryId) : null;
            const selectedCatNameKey = selectedCatObj ? selectedCatObj.name_key : '';

            // 2. Bifurcate brands by selected firm and selected category
            const productsInCategory = allProducts.filter(p => {
                if (selectedFirmId && p.firm_id !== selectedFirmId) return false;
                if (selectedCategoryId) {
                    return (isSuperAdmin && selectedCatNameKey)
                        ? p.category_name_key === selectedCatNameKey
                        : p.category_id === selectedCategoryId;
                }
                return true;
            });

            const allowedBrandIds = new Set(productsInCategory.map(p => p.brand_id).filter(Boolean));
            const allowedBrandNameKeys = new Set(productsInCategory.map(p => p.brand_name_key).filter(Boolean));

            let filteredBrands = rawBrands.filter(b => {
                if (selectedFirmId && b.firm_id !== selectedFirmId) return false;
                if (selectedCategoryId) {
                    return (isSuperAdmin && !selectedFirmId)
                        ? allowedBrandNameKeys.has(b.name_key)
                        : allowedBrandIds.has(b.id);
                }
                return true;
            });
            if (isSuperAdmin && !selectedFirmId) {
                filteredBrands = deduplicateByNameKey(filteredBrands);
            }
            selectedBrandId = rebuildTomSelectOptions(brandTs, filteredBrands, selectedBrandId, emptyBrandOption, isSuperAdmin, rawBrands);

            const selectedBrandObj = selectedBrandId ? rawBrands.find(b => b.id === selectedBrandId) : null;
            const selectedBrandNameKey = selectedBrandObj ? selectedBrandObj.name_key : '';

            // 3. Bifurcate products by selected firm, selected category, and selected brand
            const filteredProducts = productsInCategory.filter(p => {
                if (selectedBrandId) {
                    return (isSuperAdmin && selectedBrandNameKey)
                        ? p.brand_name_key === selectedBrandNameKey
                        : p.brand_id === selectedBrandId;
                }
                return true;
            });
            rebuildTomSelectOptions(productTs, filteredProducts, selectedProductId, emptyProductOption);
        } finally {
            isCascading = false;
        }
    }

    if (firmSelectEl) {
        firmSelectEl.addEventListener('change', function () {
            applyCascadingFilters('firm');
        });
    }

    // Apply initial bifurcation if firm/category/brand came pre-selected in URL query
    applyCascadingFilters('init');
});
</script>
@endpush

@endsection
