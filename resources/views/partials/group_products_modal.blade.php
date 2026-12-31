<!-- {{ ucfirst($relationType) }} Products Detail Modal -->
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="rounded-circle dark-symbol-avatar {{ $avatarClass }}" style="width: 36px; height: 36px; font-size: 1rem;">
                        <i class="bi {{ $iconClass }}"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold font-outfit mb-0" id="{{ $modalId }}Label">
                            {{ $groupName }} — Products
                        </h5>
                        <small class="text-muted">
                            {{ $productsCount }} {{ \Illuminate\Support\Str::plural('Product', $productsCount) }}
                            @if(auth()->user()->isSuperAdmin())
                                • {{ $firmName }}
                            @endif
                        </small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">#</th>
                                <th>Product Name</th>
                                <th>{{ $relationType === 'category' ? 'Brand' : 'Category' }}</th>
                                <th>HSN Code</th>
                                <th>Type</th>
                                <th>Cost Price</th>
                                <th>Selling Price</th>
                                <th>Tax (%)</th>
                                <th>In Stock</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                <tr>
                                    <td class="ps-4 fw-bold text-muted">{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle dark-symbol-avatar dark-symbol-product" style="width: 34px; height: 34px;">
                                                @if(!empty($product->image) && file_exists(public_path('storage/' . $product->image)))
                                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="rounded-circle w-100 h-100 object-fit-cover">
                                                @else
                                                    <i class="bi bi-box-seam small"></i>
                                                @endif
                                            </div>
                                            <div>
                                                <a href="{{ route('products.show', $product) }}" class="fw-semibold text-dark text-decoration-none hover-primary">
                                                    {{ $product->name }}
                                                </a>
                                                @if($product->product_identifier)
                                                    <div class="mt-1">
                                                        <span class="badge text-dark fw-bold border border-warning font-monospace px-2 py-0.5" style="background-color: #fef08a; color: #713f12 !important;">
                                                            <i class="bi bi-qr-code me-1"></i>{{ $product->product_identifier }}
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($relationType === 'category')
                                            @if($product->brand)
                                                <span class="badge text-white rounded-pill px-2.5 py-1 fw-semibold" style="background-color: #6f42c1;">
                                                    <i class="bi bi-award-fill me-1"></i>{{ $product->brand->name }}
                                                </span>
                                            @else
                                                <span class="text-muted small">N/A</span>
                                            @endif
                                        @else
                                            @if($product->category)
                                                <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-semibold">
                                                    <i class="bi bi-tag-fill me-1"></i>{{ $product->category->name }}
                                                </span>
                                            @else
                                                <span class="text-muted small">N/A</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="small font-monospace">
                                        @if($product->hsn_code)
                                            <span class="badge bg-dark text-white rounded-pill px-2.5 py-1 font-monospace fw-semibold">
                                                <i class="bi bi-hash me-1 text-warning"></i>{{ $product->hsn_code }}
                                            </span>
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-info text-white rounded-pill px-2.5 py-1 fw-semibold">
                                            <i class="bi bi-rulers me-1"></i>{{ $product->unit }}
                                        </span>
                                    </td>
                                    <td class="text-dark small">₹{{ number_format($product->cost_price, 2) }}</td>
                                    <td class="fw-bold text-dark">₹{{ number_format($product->selling_price, 2) }}</td>
                                    <td>
                                        <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 fw-bold">
                                            {{ number_format($product->tax_percent, 2) }}%
                                        </span>
                                    </td>
                                    <td>
                                        @if($product->isLowStock())
                                            <span class="badge bg-danger text-white rounded-pill px-2.5 py-1 fw-bold">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $product->stock_quantity }} {{ $product->unit }}
                                            </span>
                                        @else
                                            <span class="badge bg-success text-white rounded-pill px-2.5 py-1 fw-bold">
                                                <i class="bi bi-check-circle-fill me-1"></i>{{ $product->stock_quantity }} {{ $product->unit }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($product->status === 'active')
                                            <span class="badge bg-success text-white rounded-pill px-2.5 py-1">Active</span>
                                        @else
                                            <span class="badge bg-danger text-white rounded-pill px-2.5 py-1">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group">
                                            <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-light border" title="View Product">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            @if(!auth()->user()->isSuperAdmin())
                                                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-light border" title="Edit Product">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="bi bi-box-seam fs-1 d-block mb-2 text-secondary"></i>
                                        {{ $emptyMessage }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top justify-content-between">
                <a href="{{ $productsPageUrl }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Open in Products Page
                </a>
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
