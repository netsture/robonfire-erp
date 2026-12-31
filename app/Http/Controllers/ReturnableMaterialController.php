<?php

namespace App\Http\Controllers;

use App\Models\ReturnableMaterial;
use App\Models\ReturnableMaterialItem;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Category;
use App\Models\TransactionAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnableMaterialController extends Controller
{
    private function normalizeProjectInput(?string $projectName): ?string
    {
        $trimmed = trim((string) ($projectName ?? ''));
        if ($trimmed === '' || $trimmed === '__NONE__') {
            return null;
        }

        return $trimmed;
    }

    private function projectKey(?string $projectName): string
    {
        $normalized = $this->normalizeProjectInput($projectName);

        return $normalized === null ? '__NONE__' : mb_strtolower($normalized);
    }

    /**
     * Build sold vs already-returned quantities per customer -> project -> product for a firm.
     */
    private function buildReturnableLedger(int $firmId, ?int $excludeReturnId = null): array
    {
        $ledger = [];

        $sales = Sale::with('items')
            ->where('firm_id', $firmId)
            ->orderBy('id')
            ->get();

        foreach ($sales as $sale) {
            $customerId = (int) $sale->customer_id;
            $displayProject = $this->normalizeProjectInput($sale->project_name);
            $pKey = $this->projectKey($sale->project_name);

            if (!isset($ledger[$customerId])) {
                $ledger[$customerId] = ['projects' => []];
            }
            if (!isset($ledger[$customerId]['projects'][$pKey])) {
                $ledger[$customerId]['projects'][$pKey] = [
                    'key'      => $pKey,
                    'value'    => $displayProject ?? '__NONE__',
                    'label'    => $displayProject ?? 'General Sales (No Project)',
                    'products' => [],
                ];
            }

            foreach ($sale->items as $item) {
                $productId = (int) $item->product_id;
                if (!isset($ledger[$customerId]['projects'][$pKey]['products'][$productId])) {
                    $ledger[$customerId]['projects'][$pKey]['products'][$productId] = [
                        'sold_qty'      => 0,
                        'returned_qty'  => 0,
                        'remaining_qty' => 0,
                    ];
                }
                $ledger[$customerId]['projects'][$pKey]['products'][$productId]['sold_qty'] += (int) $item->quantity;
            }
        }

        $returnsQuery = ReturnableMaterial::with('items')
            ->where('firm_id', $firmId);
        if ($excludeReturnId !== null) {
            $returnsQuery->where('id', '!=', $excludeReturnId);
        }

        foreach ($returnsQuery->get() as $ret) {
            $customerId = (int) $ret->customer_id;
            $pKey = $this->projectKey($ret->project_name);

            foreach ($ret->items as $item) {
                $productId = (int) $item->product_id;
                if (isset($ledger[$customerId]['projects'][$pKey]['products'][$productId])) {
                    $ledger[$customerId]['projects'][$pKey]['products'][$productId]['returned_qty'] += (int) $item->quantity;
                }
            }
        }

        foreach ($ledger as $customerId => &$custData) {
            foreach ($custData['projects'] as $pKey => &$projData) {
                foreach ($projData['products'] as $productId => &$qtyData) {
                    $qtyData['remaining_qty'] = max(0, $qtyData['sold_qty'] - $qtyData['returned_qty']);
                }
                unset($qtyData);
            }
            unset($projData);
        }
        unset($custData);

        return $ledger;
    }

    /**
     * Build filtered customers, products, categories, projects, and returnable balance map for create/edit forms.
     */
    private function buildReturnableFormContext(int $firmId, ?ReturnableMaterial $editingReturn = null): array
    {
        $ledger = $this->buildReturnableLedger($firmId, $editingReturn?->id);
        $returnableSalesMap = [];

        foreach ($ledger as $customerId => $custData) {
            $filteredProjects = [];
            foreach ($custData['projects'] as $pKey => $projData) {
                $returnableProducts = [];
                foreach ($projData['products'] as $productId => $qtyData) {
                    if ($qtyData['remaining_qty'] > 0) {
                        $returnableProducts[(string) $productId] = $qtyData;
                    }
                }
                if (!empty($returnableProducts)) {
                    $filteredProjects[$pKey] = [
                        'key'      => $projData['key'],
                        'value'    => $projData['value'],
                        'label'    => $projData['label'],
                        'products' => $returnableProducts,
                    ];
                }
            }
            if (!empty($filteredProjects)) {
                $returnableSalesMap[(string) $customerId] = [
                    'projects' => array_values($filteredProjects),
                ];
            }
        }

        $eligibleCustomerIds = array_map('intval', array_keys($returnableSalesMap));
        if ($editingReturn && !in_array((int) $editingReturn->customer_id, $eligibleCustomerIds, true)) {
            $eligibleCustomerIds[] = (int) $editingReturn->customer_id;
        }

        $customers = empty($eligibleCustomerIds)
            ? collect()
            : Customer::where('status', 'active')
                ->where('firm_id', $firmId)
                ->whereIn('id', $eligibleCustomerIds)
                ->orderBy('company_name')
                ->get();

        $editingProductIds = $editingReturn
            ? $editingReturn->items->pluck('product_id')->map(fn ($id) => (int) $id)->all()
            : [];

        $products = Product::with(['category', 'brand'])
            ->where('firm_id', $firmId)
            ->where(function ($q) use ($editingProductIds) {
                $q->where('status', 'active');
                if (!empty($editingProductIds)) {
                    $q->orWhereIn('id', $editingProductIds);
                }
            })
            ->orderBy('name')
            ->get();

        $categories = Category::where('firm_id', $firmId)->orderBy('name')->get();

        $projectNames = collect($returnableSalesMap)
            ->flatMap(fn ($c) => collect($c['projects'])->pluck('value'))
            ->unique()
            ->values();

        return compact('customers', 'products', 'categories', 'projectNames', 'returnableSalesMap');
    }

    /**
     * Validate that every returned item was sold to the selected customer & project and does not exceed remaining returnable qty.
     */
    private function validateReturnableQuantities(int $firmId, int $customerId, ?string $projectName, array $requestedItems, ?int $excludeReturnId = null): ?string
    {
        $ledger = $this->buildReturnableLedger($firmId, $excludeReturnId);
        $pKey = $this->projectKey($projectName);
        $displayProject = $this->normalizeProjectInput($projectName);
        $projectLabel = $displayProject ? ' under Project "' . $displayProject . '"' : ' (General Sales / No Project)';

        $requestedByProduct = [];
        foreach ($requestedItems as $item) {
            $productId = (int) $item['id'];
            $requestedByProduct[$productId] = ($requestedByProduct[$productId] ?? 0) + (int) $item['qty'];
        }

        $products = Product::with(['category', 'brand'])
            ->whereIn('id', array_keys($requestedByProduct))
            ->get()
            ->keyBy('id');

        $projectLedger = $ledger[$customerId]['projects'][$pKey]['products'] ?? [];

        foreach ($requestedByProduct as $productId => $requestedQty) {
            $product = $products->get($productId);
            $details = $product ? $product->name : ('Product #' . $productId);
            if ($product) {
                $meta = [];
                if ($product->category) {
                    $meta[] = 'Category: ' . $product->category->name;
                }
                if ($product->brand) {
                    $meta[] = 'Brand: ' . $product->brand->name;
                }
                if (!empty($meta)) {
                    $details .= ' (' . implode(', ', $meta) . ')';
                }
            }
            $unitStr = ($product && $product->unit) ? (' ' . $product->unit) : '';

            if (!isset($projectLedger[$productId]) || $projectLedger[$productId]['sold_qty'] <= 0) {
                return 'Product "' . $details . '" was not sold to the selected Customer' . $projectLabel . ' and cannot be returned.';
            }

            $soldQty = $projectLedger[$productId]['sold_qty'];
            $returnedQty = $projectLedger[$productId]['returned_qty'];
            $remainingQty = $projectLedger[$productId]['remaining_qty'];

            if ($requestedQty > $remainingQty) {
                return 'Return quantity (' . $requestedQty . $unitStr . ') exceeds returnable balance for "' . $details . '"' . $projectLabel . '. Sold: ' . $soldQty . $unitStr . ', Already Returned: ' . $returnedQty . $unitStr . ', Remaining Returnable: ' . $remainingQty . $unitStr . '.';
            }
        }

        return null;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = ReturnableMaterial::with('customer', 'user', 'firm');

        if (!$user->isSuperAdmin()) {
            $query->where('returnable_materials.firm_id', $user->firm_id);
        } elseif ($request->filled('firm_id')) {
            $query->where('returnable_materials.firm_id', $request->firm_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('returnable_materials.return_number', 'like', "%{$search}%")
                  ->orWhere('returnable_materials.project_name', 'like', "%{$search}%")
                  ->orWhere('returnable_materials.return_reason', 'like', "%{$search}%")
                  ->orWhere('returnable_materials.return_date', 'like', "%{$search}%")
                  ->orWhereRaw("DATE_FORMAT(returnable_materials.return_date, '%m-%d-%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("DATE_FORMAT(returnable_materials.return_date, '%d-%m-%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("DATE_FORMAT(returnable_materials.return_date, '%m/%d/%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("DATE_FORMAT(returnable_materials.return_date, '%d/%m/%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });

                if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $search, $matches)) {
                    $month = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
                    $day   = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
                    $year  = $matches[3];
                    $dateFormatted = "{$year}-{$month}-{$day}";
                    $q->orWhere('returnable_materials.return_date', 'like', "%{$dateFormatted}%");
                }
            });
        }

        // Sorting logic
        $sortBy = $request->get('sort_by');
        $sortOrder = strtolower($request->get('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy) {
            if ($sortBy === 'return_number') {
                $query->orderBy('returnable_materials.return_number', $sortOrder);
            } elseif ($sortBy === 'customer_name') {
                $query->leftJoin('customers', 'returnable_materials.customer_id', '=', 'customers.id')
                      ->select('returnable_materials.*')
                      ->orderBy('customers.company_name', $sortOrder);
            } elseif ($sortBy === 'firm_name') {
                $query->leftJoin('firms', 'returnable_materials.firm_id', '=', 'firms.id')
                      ->select('returnable_materials.*')
                      ->orderBy('firms.name', $sortOrder);
            } elseif (in_array($sortBy, ['return_date', 'return_reason', 'grand_total', 'created_at'])) {
                $query->orderBy("returnable_materials.{$sortBy}", $sortOrder);
            } else {
                $query->latest('returnable_materials.created_at');
            }
        } else {
            $query->latest('returnable_materials.created_at');
        }

        $returns = $query->paginate(10)->withQueryString();
        $firms = $user->isSuperAdmin() ? \App\Models\Firm::all() : collect();

        return view('returnable.index', compact('returns', 'firms'));
    }

    public function create()
    {
        $user = auth()->user();
        $firmId = (int) ($user->firm_id ?? 1);

        $context = $this->buildReturnableFormContext($firmId);
        $autoReturnNumber = $this->generateNextReturnNumber($firmId);

        return view('returnable.create', array_merge($context, compact('autoReturnNumber')));
    }

    private function generateNextReturnNumber($firmId)
    {
        return $this->generateFirmYearlyCode(ReturnableMaterial::class, 'return_number', (int) $firmId, 'R', 'RT');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $firmId = (int) ($user->isSuperAdmin() ? ($request->input('firm_id') ?? 1) : $user->firm_id);

        $validated = $request->validate([
            'customer_id'     => ['required', 'exists:customers,id'],
            'return_number'   => ['nullable', 'string'],
            'project_name'    => ['nullable', 'string', 'max:255'],
            'return_reason'   => ['required', 'string'],
            'return_date'     => ['required', 'date'],
            'products'        => ['required', 'array', 'min:1'],
            'products.*.id'   => ['required', 'exists:products,id'],
            'products.*.qty'  => ['required', 'integer', 'min:1'],
            'products.*.price'=> ['required', 'numeric', 'min:0'],
            'products.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount'      => ['nullable', 'numeric', 'min:0'],
            'shipping_cost'   => ['nullable', 'numeric', 'min:0'],
            'notes'           => ['nullable', 'string'],
        ], [
            'products.*.price.required' => 'Selling Price (₹) is required for all returned items.',
        ]);

        $validated['return_number'] = $this->generateNextReturnNumber($firmId);

        $projectName = $this->normalizeProjectInput($validated['project_name'] ?? null);

        if ($returnError = $this->validateReturnableQuantities($firmId, (int) $validated['customer_id'], $projectName, $validated['products'])) {
            return back()->withInput()->with('error', $returnError);
        }

        $this->ensureOptionalProjectNameSchema('returnable_materials');
        $this->ensureValidProductForeignKey('returnable_material_items');

        DB::transaction(function () use ($validated, $firmId, $user, $projectName, &$returnableMaterial) {
            $subtotal = 0;
            $totalTax = 0;
            $itemsData = [];

            foreach ($validated['products'] as $item) {
                $itemSubtotal = $item['qty'] * $item['price'];
                $taxPercent = $item['tax_percent'] ?? 0;
                $itemTax = ($itemSubtotal * $taxPercent) / 100;

                $subtotal += $itemSubtotal;
                $totalTax += $itemTax;

                $itemsData[] = [
                    'product_id'  => $item['id'],
                    'unit_price'  => $item['price'],
                    'quantity'    => $item['qty'],
                    'subtotal'    => $itemSubtotal,
                    'tax_percent' => $taxPercent,
                    'tax_amount'  => $itemTax,
                ];
            }

            $discount = $validated['discount_amount'] ?? 0;
            $tax = $validated['tax_amount'] ?? $totalTax;
            $shipping = $validated['shipping_cost'] ?? 0;
            $grandTotal = $subtotal - $discount + $tax + $shipping;

            $returnableMaterial = ReturnableMaterial::create([
                'firm_id'         => $firmId,
                'return_number'   => $validated['return_number'],
                'project_name'    => $projectName,
                'return_reason'   => $validated['return_reason'],
                'customer_id'     => $validated['customer_id'],
                'user_id'         => $user->id,
                'return_date'     => $validated['return_date'],
                'subtotal'        => $subtotal,
                'tax_amount'      => $tax,
                'discount_amount' => $discount,
                'shipping_cost'   => $shipping,
                'grand_total'     => $grandTotal,
                'status'          => 'returned',
                'notes'           => $validated['notes'] ?? null,
            ]);

            foreach ($itemsData as $iData) {
                $returnableMaterial->items()->create($iData);

                // Re-add / increment inventory stock
                Product::where('id', $iData['product_id'])->increment('stock_quantity', $iData['quantity']);
            }
        });

        if (isset($returnableMaterial)) {
            TransactionAuditLog::record('returnable', 'create', $returnableMaterial->fresh(['customer', 'items.product']));
        }

        return redirect()->route('returnable.index')->with('success', 'Returnable Entry #' . $returnableMaterial->return_number . ' created & inventory stock updated!');
    }

    public function edit(ReturnableMaterial $returnableMaterial)
    {
        $user = auth()->user();
        if (!$user->isAdmin() || $user->isSuperAdmin() || ($returnableMaterial->firm_id !== $user->firm_id && !$user->isSuperAdmin())) {
            abort(403, 'Unauthorized access to edit returnable material entry.');
        }

        $firmId = (int) $returnableMaterial->firm_id;
        $returnableMaterial->load('items.product');
        $context = $this->buildReturnableFormContext($firmId, $returnableMaterial);

        return view('returnable.edit', array_merge($context, compact('returnableMaterial', 'firmId')));
    }

    public function update(Request $request, ReturnableMaterial $returnableMaterial)
    {
        $user = auth()->user();
        if (!$user->isAdmin() || $user->isSuperAdmin() || ($returnableMaterial->firm_id !== $user->firm_id && !$user->isSuperAdmin())) {
            abort(403, 'Unauthorized access to update returnable material entry.');
        }

        $validated = $request->validate([
            'customer_id'            => ['required', 'exists:customers,id'],
            'return_number'          => ['required', 'string'],
            'project_name'           => ['nullable', 'string', 'max:255'],
            'return_reason'          => ['required', 'string'],
            'return_date'            => ['required', 'date'],
            'products'               => ['required', 'array', 'min:1'],
            'products.*.id'          => ['required', 'exists:products,id'],
            'products.*.qty'         => ['required', 'integer', 'min:1'],
            'products.*.price'       => ['nullable', 'numeric', 'min:0'],
            'products.*.unit_price'  => ['nullable', 'numeric', 'min:0'],
            'products.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'discount_amount'        => ['nullable', 'numeric', 'min:0'],
            'tax_amount'             => ['nullable', 'numeric', 'min:0'],
            'shipping_cost'          => ['nullable', 'numeric', 'min:0'],
            'notes'                  => ['nullable', 'string'],
        ]);

        $firmId = (int) $returnableMaterial->firm_id;

        $existsNum = ReturnableMaterial::where('firm_id', $firmId)->where('return_number', $validated['return_number'])->where('id', '!=', $returnableMaterial->id)->exists();
        if ($existsNum) {
            return back()->withErrors(['return_number' => 'Return Slip # already exists for this firm.'])->withInput();
        }

        $projectName = $this->normalizeProjectInput($validated['project_name'] ?? null);

        if ($returnError = $this->validateReturnableQuantities($firmId, (int) $validated['customer_id'], $projectName, $validated['products'], $returnableMaterial->id)) {
            return back()->withInput()->with('error', $returnError);
        }

        $this->ensureOptionalProjectNameSchema('returnable_materials');
        $this->ensureValidProductForeignKey('returnable_material_items');

        $returnableMaterial->loadMissing(['customer', 'items.product']);
        $before = [
            'return_number'  => $returnableMaterial->return_number,
            'project_name'   => $returnableMaterial->project_name,
            'customer_name'  => $returnableMaterial->customer->company_name ?? 'N/A',
            'grand_total'    => $returnableMaterial->grand_total,
            'items_count'    => $returnableMaterial->items->count(),
            'items_summary'  => $returnableMaterial->items->map(fn($it) => ($it->product->name ?? 'Item') . ' (x' . $it->quantity . ')')->join(', '),
        ];

        DB::transaction(function () use ($validated, $returnableMaterial, $projectName) {
            // Revert old inventory stock additions
            foreach ($returnableMaterial->items as $oldItem) {
                Product::where('id', $oldItem->product_id)->decrement('stock_quantity', $oldItem->quantity);
            }
            $returnableMaterial->items()->delete();

            $subtotal = 0;
            $totalTax = 0;
            $itemsData = [];

            foreach ($validated['products'] as $item) {
                $unitPrice = $item['price'] ?? ($item['unit_price'] ?? 0);
                $product = Product::find($item['id']);
                $itemSubtotal = $item['qty'] * $unitPrice;
                $taxPercent = isset($item['tax_percent']) && $item['tax_percent'] !== '' 
                    ? (float)$item['tax_percent'] 
                    : ($product ? (float)($product->tax_percent ?? 0) : 0);
                $itemTax = ($itemSubtotal * $taxPercent) / 100;

                $subtotal += $itemSubtotal;
                $totalTax += $itemTax;

                $itemsData[] = [
                    'product_id'  => $item['id'],
                    'unit_price'  => $unitPrice,
                    'quantity'    => $item['qty'],
                    'subtotal'    => $itemSubtotal,
                    'tax_percent' => $taxPercent,
                    'tax_amount'  => $itemTax,
                ];
            }

            $discount = $validated['discount_amount'] ?? 0;
            $tax = $validated['tax_amount'] ?? $totalTax;
            $shipping = $validated['shipping_cost'] ?? 0;
            $grandTotal = max(0, $subtotal - $discount + $tax + $shipping);

            $returnableMaterial->update([
                'return_number'   => $validated['return_number'],
                'project_name'    => $projectName,
                'return_reason'   => $validated['return_reason'],
                'customer_id'     => $validated['customer_id'],
                'return_date'     => $validated['return_date'],
                'subtotal'        => $subtotal,
                'tax_amount'      => $tax,
                'discount_amount' => $discount,
                'shipping_cost'   => $shipping,
                'grand_total'     => $grandTotal,
                'notes'           => $validated['notes'] ?? null,
            ]);

            foreach ($itemsData as $iData) {
                $returnableMaterial->items()->create($iData);

                // Re-increment stock for updated items
                Product::where('id', $iData['product_id'])->increment('stock_quantity', $iData['quantity']);
            }
        });

        $returnableMaterial->load(['customer', 'items.product']);
        $after = [
            'return_number'  => $returnableMaterial->return_number,
            'project_name'   => $returnableMaterial->project_name,
            'customer_name'  => $returnableMaterial->customer->company_name ?? 'N/A',
            'grand_total'    => $returnableMaterial->grand_total,
            'items_count'    => $returnableMaterial->items->count(),
            'items_summary'  => $returnableMaterial->items->map(fn($it) => ($it->product->name ?? 'Item') . ' (x' . $it->quantity . ')')->join(', '),
        ];
        TransactionAuditLog::record('returnable', 'update', $returnableMaterial, $before, $after);

        return redirect()->route('returnable.index')->with('success', 'Returnable entry updated successfully & stock updated!');
    }

    public function show(ReturnableMaterial $returnableMaterial)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $returnableMaterial->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $returnableMaterial->load(['customer', 'user', 'firm', 'items.product.brand', 'items.product.category']);

        return view('returnable.show', compact('returnableMaterial'));
    }

    public function challan(ReturnableMaterial $returnableMaterial)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $returnableMaterial->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $returnableMaterial->load(['customer', 'user', 'firm', 'items.product.brand', 'items.product.category']);

        return view('returnable.challan_view', compact('returnableMaterial'));
    }

    public function printInvoice(ReturnableMaterial $returnableMaterial)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $returnableMaterial->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $returnableMaterial->load(['customer', 'user', 'firm', 'items.product.brand', 'items.product.category']);

        return view('returnable.invoice', compact('returnableMaterial'));
    }

    public function printChallan(ReturnableMaterial $returnableMaterial)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $returnableMaterial->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $returnableMaterial->load(['customer', 'user', 'firm', 'items.product.brand', 'items.product.category']);

        return view('returnable.challan', compact('returnableMaterial'));
    }

    public function destroy(ReturnableMaterial $returnableMaterial)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $returnableMaterial->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $returnableMaterial->loadMissing(['customer', 'items.product']);
        TransactionAuditLog::record('returnable', 'delete', $returnableMaterial);

        DB::transaction(function () use ($returnableMaterial) {
            foreach ($returnableMaterial->items as $item) {
                // Revert stock quantity (decrement)
                Product::where('id', $item->product_id)->decrement('stock_quantity', $item->quantity);
            }
            $returnableMaterial->delete();
        });

        return redirect()->route('returnable.index')->with('success', 'Returnable Entry deleted & stock adjusted.');
    }
}
