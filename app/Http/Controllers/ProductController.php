<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\ProductLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Apply search, firm, category, brand, and low-stock filters to a products query.
     * For SuperAdmin, category and brand filters match by normalized name across all firms.
     */
    private function applyProductFilters($query, Request $request, $user): array
    {
        if (!$user->isSuperAdmin()) {
            $query->where('products.firm_id', $user->firm_id);
        } elseif ($request->filled('firm_id')) {
            $query->where('products.firm_id', $request->firm_id);
        }

        if ($request->filled('product_id')) {
            $query->where('products.id', $request->product_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                  ->orWhere('products.product_identifier', 'like', "%{$search}%")
                  ->orWhere('products.hsn_code', 'like', "%{$search}%")
                  ->orWhereHas('brand', function ($bq) use ($search) {
                      $bq->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('category', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $selectedCategoryName = null;
        if ($request->filled('category_id')) {
            if ($user->isSuperAdmin()) {
                $selectedCategory = Category::find($request->category_id);
                if ($selectedCategory) {
                    $selectedCategoryName = mb_strtolower(trim($selectedCategory->name));
                    $query->whereHas('category', function ($cq) use ($selectedCategoryName) {
                        $cq->whereRaw('LOWER(TRIM(name)) = ?', [$selectedCategoryName]);
                    });
                } else {
                    $query->where('products.category_id', $request->category_id);
                }
            } else {
                $query->where('products.category_id', $request->category_id);
            }
        }

        $selectedBrandName = null;
        if ($request->filled('brand_id')) {
            if ($user->isSuperAdmin()) {
                $selectedBrand = Brand::find($request->brand_id);
                if ($selectedBrand) {
                    $selectedBrandName = mb_strtolower(trim($selectedBrand->name));
                    $query->whereHas('brand', function ($bq) use ($selectedBrandName) {
                        $bq->whereRaw('LOWER(TRIM(name)) = ?', [$selectedBrandName]);
                    });
                } else {
                    $query->where('products.brand_id', $request->brand_id);
                }
            } else {
                $query->where('products.brand_id', $request->brand_id);
            }
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('products.stock_quantity', '<=', 'products.alert_quantity');
        }

        return [$selectedCategoryName, $selectedBrandName];
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Product::select('products.*')->with('category', 'brand', 'firm');

        [$selectedCategoryName, $selectedBrandName] = $this->applyProductFilters($query, $request, $user);

        // Sorting logic
        $sortBy = $request->get('sort_by');
        $sortOrder = strtolower($request->get('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy) {
            if ($sortBy === 'category_name') {
                $query->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                      ->select('products.*')
                      ->orderBy('categories.name', $sortOrder)
                      ->orderBy('products.id', $sortOrder);
            } elseif ($sortBy === 'brand_name') {
                $query->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
                      ->select('products.*')
                      ->orderBy('brands.name', $sortOrder)
                      ->orderBy('products.id', $sortOrder);
            } elseif ($sortBy === 'firm_name') {
                $query->leftJoin('firms', 'products.firm_id', '=', 'firms.id')
                      ->select('products.*')
                      ->orderBy('firms.name', $sortOrder)
                      ->orderBy('products.id', $sortOrder);
            } elseif (in_array($sortBy, ['name', 'product_identifier', 'hsn_code', 'unit', 'cost_price', 'selling_price', 'tax_percent', 'stock_quantity', 'alert_quantity', 'status', 'created_at'])) {
                $query->orderBy("products.{$sortBy}", $sortOrder)
                      ->orderBy('products.id', $sortOrder);
            } else {
                $query->latest('products.created_at')->orderBy('products.id', 'desc');
            }
        } else {
            $query->latest('products.created_at')->orderBy('products.id', 'desc');
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $products = $query->paginate($perPage)->withQueryString();

        $catQuery = Category::orderBy('name');
        $brandQuery = Brand::orderBy('name');
        $filterProductsQuery = Product::with(['category', 'brand'])->orderBy('name');
        if (!$user->isSuperAdmin()) {
            $catQuery->where('firm_id', $user->firm_id);
            $brandQuery->where('firm_id', $user->firm_id);
            $filterProductsQuery->where('firm_id', $user->firm_id);
        }

        $allCategories = $catQuery->get();
        $allBrands = $brandQuery->get();
        $filterProducts = $filterProductsQuery->get();

        $categories = $allCategories;
        $brands = $allBrands;

        if ($user->isSuperAdmin()) {
            $categories = $allCategories->unique(fn ($cat) => mb_strtolower(trim($cat->name)))->values();
            $brands = $allBrands->unique(fn ($brand) => mb_strtolower(trim($brand->name)))->values();
        }

        $firms = $user->isSuperAdmin() ? \App\Models\Firm::all() : collect();

        return view('products.index', compact(
            'products',
            'categories',
            'brands',
            'allCategories',
            'allBrands',
            'filterProducts',
            'firms',
            'selectedCategoryName',
            'selectedBrandName'
        ));
    }

    public function printReport(Request $request)
    {
        $user = auth()->user();
        $query = Product::with('category', 'brand', 'firm');

        $this->applyProductFilters($query, $request, $user);

        // Sorting logic
        $sortBy = $request->get('sort_by');
        $sortOrder = strtolower($request->get('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy) {
            if ($sortBy === 'category_name') {
                $query->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                      ->select('products.*')
                      ->orderBy('categories.name', $sortOrder);
            } elseif ($sortBy === 'brand_name') {
                $query->leftJoin('brands', 'products.brand_id', '=', 'brands.id')
                      ->select('products.*')
                      ->orderBy('brands.name', $sortOrder);
            } elseif ($sortBy === 'firm_name') {
                $query->leftJoin('firms', 'products.firm_id', '=', 'firms.id')
                      ->select('products.*')
                      ->orderBy('firms.name', $sortOrder);
            } elseif (in_array($sortBy, ['name', 'product_identifier', 'hsn_code', 'unit', 'cost_price', 'selling_price', 'tax_percent', 'stock_quantity', 'alert_quantity', 'status', 'created_at'])) {
                $query->orderBy("products.{$sortBy}", $sortOrder);
            } else {
                $query->latest('products.created_at');
            }
        } else {
            $query->latest('products.created_at');
        }

        $products = $query->get();
        $totalProducts = $products->count();
        $totalStock = $products->sum('stock_quantity');
        $lowStockCount = $products->filter(function($p) { return $p->stock_quantity <= $p->alert_quantity; })->count();

        return view('products.print', compact('products', 'totalProducts', 'totalStock', 'lowStockCount'));
    }

    public function create()
    {
        $user = auth()->user();
        $catQuery = Category::query();
        $brandQuery = Brand::query();
        if (!$user->isSuperAdmin()) {
            $catQuery->where('firm_id', $user->firm_id);
            $brandQuery->where('firm_id', $user->firm_id);
        }

        $categories = $catQuery->get();
        $brands = $brandQuery->get();
        $autoIdentifier = Product::generateUniqueIdentifier();

        return view('products.create', compact('categories', 'brands', 'autoIdentifier'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $firmId = $user->isSuperAdmin() ? ($request->input('firm_id') ?? 1) : $user->firm_id;

        $validated = $request->validate([
            'name'           => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('products', 'name')
                    ->where('firm_id', $firmId)
                    ->where('category_id', $request->input('category_id'))
                    ->where('brand_id', $request->input('brand_id')),
            ],
            'product_identifier' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('products', 'product_identifier')],
            'hsn_code'       => ['required', 'string', 'max:50'],
            'category_id'    => ['required', 'exists:categories,id'],
            'brand_id'       => ['required', 'exists:brands,id'],
            'unit'           => ['required', 'string', 'max:50'],
            'cost_price'     => ['nullable', 'numeric', 'min:0'],
            'selling_price'  => ['nullable', 'numeric', 'min:0'],
            'tax_percent'    => ['required', 'numeric', 'min:0', 'max:100'],
            'alert_quantity' => ['required', 'integer', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'description'    => ['nullable', 'string'],
            'status'         => ['required', 'in:active,inactive'],
        ], [
            'name.unique'    => 'A product with this Title, Category, and Brand combination already exists for your firm.',
            'product_identifier.unique' => 'Product Unique Identifier already exists. Please use a unique identifier.',
        ]);

        $productIdentifier = (!empty($validated['product_identifier']) && is_numeric($validated['product_identifier']) && strlen(trim($validated['product_identifier'])) === 5) ? trim($validated['product_identifier']) : Product::generateUniqueIdentifier();

        $product = Product::create([
            'firm_id'            => $firmId,
            'name'               => $validated['name'],
            'product_identifier' => $productIdentifier,
            'hsn_code'           => $validated['hsn_code'],
            'category_id'        => $validated['category_id'],
            'brand_id'           => $validated['brand_id'],
            'unit'               => $validated['unit'],
            'cost_price'         => $validated['cost_price'] ?? 0.00,
            'selling_price'      => $validated['selling_price'] ?? 0.00,
            'tax_percent'        => $validated['tax_percent'],
            'alert_quantity'     => $validated['alert_quantity'],
            'stock_quantity'     => $validated['stock_quantity'] ?? 0,
            'description'        => $validated['description'] ?? null,
            'status'             => $validated['status'],
        ]);

        ProductLog::record('create', $product);

        return redirect()->route('products.index')->with('success', 'Product created and added to list.');
    }

    public function show(Product $product)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $product->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $product->load('category', 'brand', 'stockAdjustments.user', 'logs.user');
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $product->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $catQuery = Category::query();
        $brandQuery = Brand::query();
        if (!$user->isSuperAdmin()) {
            $catQuery->where('firm_id', $user->firm_id);
            $brandQuery->where('firm_id', $user->firm_id);
        }

        $categories = $catQuery->get();
        $brands = $brandQuery->get();

        return view('products.edit', compact('product', 'categories', 'brands'));
    }

    public function update(Request $request, Product $product)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $product->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $validated = $request->validate([
            'name'           => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('products', 'name')
                    ->where('firm_id', $product->firm_id)
                    ->where('category_id', $request->input('category_id'))
                    ->where('brand_id', $request->input('brand_id'))
                    ->ignore($product->id),
            ],
            'product_identifier' => [
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::unique('products', 'product_identifier')->ignore($product->id),
            ],
            'hsn_code'       => ['required', 'string', 'max:50'],
            'category_id'    => ['required', 'exists:categories,id'],
            'brand_id'       => ['required', 'exists:brands,id'],
            'unit'           => ['required', 'string', 'max:50'],
            'cost_price'     => ['nullable', 'numeric', 'min:0'],
            'selling_price'  => ['nullable', 'numeric', 'min:0'],
            'tax_percent'    => ['required', 'numeric', 'min:0', 'max:100'],
            'alert_quantity' => ['required', 'integer', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'description'    => ['nullable', 'string'],
            'status'         => ['required', 'in:active,inactive'],
        ], [
            'name.unique'    => 'A product with this Title, Category, and Brand combination already exists for your firm.',
            'product_identifier.unique' => 'Product Unique Identifier already exists. Please use a unique identifier.',
        ]);

        $validated['product_identifier'] = trim($validated['product_identifier']);
        $validated['cost_price'] = $validated['cost_price'] ?? 0.00;
        $validated['selling_price'] = $validated['selling_price'] ?? 0.00;
        if (!isset($validated['stock_quantity'])) {
            $validated['stock_quantity'] = $product->stock_quantity;
        }

        $before = $product->only([
            'name', 'product_identifier', 'hsn_code', 'category_id', 'brand_id',
            'unit', 'cost_price', 'selling_price', 'tax_percent', 'alert_quantity',
            'stock_quantity', 'description', 'status'
        ]);

        $product->update($validated);

        $after = $product->fresh()->only(array_keys($before));
        ProductLog::record('update', $product, $before, $after);

        return redirect()->route('products.index')->with('success', 'Product details updated successfully.');
    }

    public function destroy(Product $product)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $product->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $childCounts = $product->getChildRelationsCount();
        if (!empty($childCounts)) {
            $formattedDetails = [];
            foreach ($childCounts as $type => $count) {
                $formattedDetails[] = "{$count} " . Str::plural($type, $count);
            }
            $details = implode(', ', $formattedDetails);

            return back()->with('error', "Cannot delete product '{$product->name}' because it contains child records ({$details}). Please delete or reassign related transaction records first.");
        }

        try {
            ProductLog::record('delete', $product);
            $product->delete();
            return redirect()->route('products.index')->with('success', 'Product deleted from inventory.');
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', "Cannot delete product '{$product->name}' due to database integrity constraints (associated child records exist).");
        } catch (\Exception $e) {
            return back()->with('error', 'An unexpected error occurred while deleting the product: ' . $e->getMessage());
        }
    }
}
