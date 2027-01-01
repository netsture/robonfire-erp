<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Category;
use App\Models\TransactionAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Purchase::with(['supplier', 'user', 'firm', 'payments']);

        if (!$user->isSuperAdmin()) {
            $query->where('purchases.firm_id', $user->firm_id);
        } elseif ($request->filled('firm_id')) {
            $query->where('purchases.firm_id', $request->firm_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('purchases.project_name', 'like', "%{$search}%")
                  ->orWhere('purchases.invoice_number', 'like', "%{$search}%")
                  ->orWhere('purchases.purchase_date', 'like', "%{$search}%")
                  ->orWhereRaw("DATE_FORMAT(purchases.purchase_date, '%m-%d-%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("DATE_FORMAT(purchases.purchase_date, '%d-%m-%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("DATE_FORMAT(purchases.purchase_date, '%m/%d/%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereRaw("DATE_FORMAT(purchases.purchase_date, '%d/%m/%Y') LIKE ?", ["%{$search}%"])
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });

                if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $search, $matches)) {
                    $month = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
                    $day   = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
                    $year  = $matches[3];
                    $dateFormatted = "{$year}-{$month}-{$day}";
                    $q->orWhere('purchases.purchase_date', 'like', "%{$dateFormatted}%");
                }
            });
        }

        // Sorting logic
        $sortBy = $request->get('sort_by');
        $sortOrder = strtolower($request->get('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy) {
            if ($sortBy === 'invoice_number') {
                $query->orderBy('purchases.invoice_number', $sortOrder);
            } elseif ($sortBy === 'supplier_name') {
                $query->leftJoin('suppliers', 'purchases.supplier_id', '=', 'suppliers.id')
                      ->select('purchases.*')
                      ->orderBy('suppliers.company_name', $sortOrder);
            } elseif ($sortBy === 'firm_name') {
                $query->leftJoin('firms', 'purchases.firm_id', '=', 'firms.id')
                      ->select('purchases.*')
                      ->orderBy('firms.name', $sortOrder);
            } elseif (in_array($sortBy, ['purchase_date', 'grand_total', 'paid_amount', 'payment_status', 'created_at'])) {
                $query->orderBy("purchases.{$sortBy}", $sortOrder);
            } else {
                $query->latest('purchases.created_at');
            }
        } else {
            $query->latest('purchases.created_at');
        }

        $purchases = $query->paginate(10)->withQueryString();
        $firms = $user->isSuperAdmin() ? \App\Models\Firm::all() : collect();

        return view('purchases.index', compact('purchases', 'firms'));
    }

    public function create()
    {
        $user = auth()->user();
        $firmId = $user->firm_id ?? 1;

        $suppliersQuery = Supplier::where('status', 'active');
        $productsQuery = Product::with(['category', 'brand'])->where('status', 'active');
        $categoriesQuery = Category::query();

        if (!$user->isSuperAdmin()) {
            $suppliersQuery->where('firm_id', $firmId);
            $productsQuery->where('firm_id', $firmId);
            $categoriesQuery->where('firm_id', $firmId);
        }

        $suppliers = $suppliersQuery->get();
        $products = $productsQuery->get();
        $categories = $categoriesQuery->get();

        $autoInv = $this->generateNextInvoiceNumber($firmId);

        return view('purchases.create', compact('suppliers', 'products', 'categories', 'autoInv', 'firmId'));
    }

    private function generateNextInvoiceNumber($firmId)
    {
        $lastPurchase = Purchase::where('firm_id', $firmId)
            ->where('invoice_number', 'LIKE', 'PINV-FRM' . $firmId . '-%')
            ->orderByRaw('CAST(SUBSTRING_INDEX(invoice_number, "-", -1) AS UNSIGNED) DESC')
            ->first();

        $maxSeq = 0;
        if ($lastPurchase && preg_match('/(\d+)$/', $lastPurchase->invoice_number, $matches)) {
            $maxSeq = (int) $matches[1];
        }

        $countSeq = Purchase::where('firm_id', $firmId)->count();
        $nextSeq = max($maxSeq, $countSeq) + 1;

        do {
            $candidate = 'PINV-FRM' . $firmId . '-' . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Purchase::where('firm_id', $firmId)->where('invoice_number', $candidate)->exists();
            if ($exists) {
                $nextSeq++;
            }
        } while ($exists);

        return $candidate;
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $firmId = $user->isSuperAdmin() ? ($request->input('firm_id') ?? 1) : $user->firm_id;

        $validated = $request->validate([
            'supplier_id'            => ['required', 'exists:suppliers,id'],
            'project_name'           => ['nullable', 'string', 'max:255'],
            'invoice_number'         => ['nullable', 'string'],
            'purchase_date'          => ['required', 'date'],
            'products'               => ['required', 'array', 'min:1'],
            'products.*.id'          => ['required', 'exists:products,id'],
            'products.*.qty'         => ['required', 'integer', 'min:1'],
            'products.*.cost'        => ['required', 'numeric', 'gt:0'],
            'products.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'discount_amount'        => ['nullable', 'numeric', 'min:0'],
            'shipping_cost'          => ['nullable', 'numeric', 'min:0'],
            'payment_status'         => ['nullable', 'in:pending,paid,unpaid,due,partial'],
            'paid_amount'            => ['required', 'numeric', 'min:0'],
            'notes'                  => ['nullable', 'string'],
        ], [
            'products.*.cost.gt'       => 'Unit Cost (₹) must be greater than 0 for all product items.',
            'products.*.cost.required' => 'Unit Cost (₹) is required for all product items.',
        ]);

        $invoiceNumber = trim((string) ($validated['invoice_number'] ?? ''));
        if ($invoiceNumber === '') {
            $validated['invoice_number'] = $this->generateNextInvoiceNumber($firmId);
        } else {
            $validated['invoice_number'] = $invoiceNumber;
            $existsInv = Purchase::where('firm_id', $firmId)
                ->where('invoice_number', $invoiceNumber)
                ->exists();
            if ($existsInv) {
                return back()->withErrors([
                    'invoice_number' => 'Invoice number already exists for this firm.'
                ])->withInput();
            }
        }

        $projectName = isset($validated['project_name']) && trim($validated['project_name']) !== ''
            ? trim($validated['project_name'])
            : null;
        $this->ensureOptionalProjectNameSchema('purchases');
        $this->ensureValidProductForeignKey('purchase_items');

        try {
            DB::transaction(function () use ($validated, $firmId, $user, $projectName, &$purchase) {
                $subtotal = 0;
                $totalTax = 0;
                $itemsData = [];

                foreach ($validated['products'] as $item) {
                    $itemSubtotal = $item['qty'] * $item['cost'];
                    $taxPercent = $item['tax_percent'] ?? 0;
                    $itemTax = ($itemSubtotal * $taxPercent) / 100;

                    $subtotal += $itemSubtotal;
                    $totalTax += $itemTax;

                    $itemsData[] = [
                        'product_id'  => $item['id'],
                        'unit_cost'   => $item['cost'],
                        'quantity'    => $item['qty'],
                        'subtotal'    => $itemSubtotal,
                        'tax_percent' => $taxPercent,
                        'tax_amount'  => $itemTax,
                    ];
                }

                $discount = $validated['discount_amount'] ?? 0;
                $shipping = $validated['shipping_cost'] ?? 0;
                $grandTotal = $subtotal + $totalTax - $discount + $shipping;

                $statusInput = $validated['payment_status'] ?? 'pending';
                if ($statusInput === 'paid') {
                    $paid = $grandTotal;
                    $paymentStatus = 'paid';
                } elseif ($statusInput === 'unpaid' || $statusInput === 'pending') {
                    $paid = 0.00;
                    $paymentStatus = $statusInput;
                } else {
                    $paid = (float)($validated['paid_amount'] ?? 0);
                    $paymentStatus = $statusInput;
                }

                if ($paid > ($grandTotal + 0.001)) {
                    throw new \InvalidArgumentException('Paid Amount (₹' . number_format($paid, 2) . ') cannot be greater than Grand Total (₹' . number_format($grandTotal, 2) . ').');
                }

                $purchase = Purchase::create([
                    'firm_id'         => $firmId,
                    'project_name'    => $projectName,
                    'invoice_number'  => $validated['invoice_number'],
                    'supplier_id'     => $validated['supplier_id'],
                    'user_id'         => $user->id,
                    'purchase_date'   => $validated['purchase_date'],
                    'subtotal'        => $subtotal,
                    'tax_amount'      => $totalTax,
                    'discount_amount' => $discount,
                    'shipping_cost'   => $shipping,
                    'grand_total'     => $grandTotal,
                    'paid_amount'     => $paid,
                    'payment_status'  => $paymentStatus,
                    'notes'           => $validated['notes'] ?? null,
                ]);

                if ($paid > 0) {
                    $purchase->payments()->create([
                        'payment_date' => $validated['purchase_date'],
                        'amount'       => $paid,
                        'notes'        => 'Initial payment upon purchase order creation',
                    ]);
                }

                foreach ($itemsData as $iData) {
                    $purchase->items()->create($iData);

                    // Auto-increment stock quantity
                    $product = Product::find($iData['product_id']);
                    $product->increment('stock_quantity', $iData['quantity']);
                    $product->update(['cost_price' => $iData['unit_cost']]);
                }
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['paid_amount' => $e->getMessage()])->withInput();
        }

        if (isset($purchase)) {
            TransactionAuditLog::record('purchase', 'create', $purchase->fresh(['supplier', 'items.product']));
        }

        return redirect()->route('purchases.index')->with('success', 'Purchase order created & product stock updated!');
    }

    public function updatePaymentStatus(Request $request, Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $purchase->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $validated = $request->validate([
            'payment_status' => ['required', 'in:pending,paid,unpaid,due,partial'],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount'    => ['nullable', 'numeric', 'min:0'],
            'payment_date'   => ['nullable', 'date'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        $status = $validated['payment_status'];
        $amountInput = $validated['payment_amount'] ?? $validated['paid_amount'] ?? null;
        $amount = ($amountInput !== null && $amountInput !== '') ? (float)$amountInput : null;
        $date = $validated['payment_date'] ?? date('Y-m-d');
        $notes = $validated['notes'] ?? null;

        $currentPaid = (float) $purchase->payments()->sum('amount');
        $grandTotal  = (float) $purchase->grand_total;
        $remainingDue = max(0, $grandTotal - $currentPaid);

        if ($status === 'paid') {
            if ($remainingDue > 0) {
                $purchase->payments()->create([
                    'payment_date' => $date,
                    'amount'       => $remainingDue,
                    'notes'        => $notes ?? 'Full payment completed',
                ]);
            }
            $purchase->recalculatePaymentStatus();
            return back()->with('success', 'Payment status updated to Paid.');
        }

        if ($status === 'unpaid') {
            $purchase->payments()->delete();
            $purchase->recalculatePaymentStatus();
            return back()->with('success', 'Payment status reset to Unpaid.');
        }

        // Partial or custom payment entry
        if ($amount !== null && $amount > 0) {
            if ($amount > ($remainingDue + 0.001)) {
                return back()->withErrors([
                    'payment_amount' => 'Payment amount (₹' . number_format($amount, 2) . ') cannot exceed remaining balance of ₹' . number_format($remainingDue, 2) . '.'
                ])->withInput();
            }

            $purchase->payments()->create([
                'payment_date' => $date,
                'amount'       => $amount,
                'notes'        => $notes ?? 'Partial payment',
            ]);
            $purchase->recalculatePaymentStatus();
            return back()->with('success', 'Partial payment of ₹' . number_format($amount, 2) . ' recorded successfully.');
        }

        $purchase->recalculatePaymentStatus();
        return back()->with('success', 'Payment status updated successfully.');
    }

    public function destroyPayment(Purchase $purchase, \App\Models\PurchasePayment $payment)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $purchase->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        if ($payment->purchase_id !== $purchase->id) {
            abort(400, 'Invalid payment record.');
        }

        $payment->delete();
        $purchase->recalculatePaymentStatus();

        return back()->with('success', 'Payment entry deleted and total recalculated successfully.');
    }

    public function edit(Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isAdmin() || $user->isSuperAdmin() || ($purchase->firm_id !== $user->firm_id && !$user->isSuperAdmin())) {
            abort(403, 'Unauthorized access to edit purchase order.');
        }

        $firmId = $purchase->firm_id;
        $suppliers = Supplier::where('status', 'active')->where('firm_id', $firmId)->get();
        $products = Product::with(['category', 'brand'])->where('status', 'active')->where('firm_id', $firmId)->get();
        $categories = Category::where('firm_id', $firmId)->get();
        $purchase->load('items.product');

        return view('purchases.edit', compact('purchase', 'suppliers', 'products', 'categories', 'firmId'));
    }

    public function update(Request $request, Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isAdmin() || $user->isSuperAdmin() || ($purchase->firm_id !== $user->firm_id && !$user->isSuperAdmin())) {
            abort(403, 'Unauthorized access to update purchase order.');
        }

        $validated = $request->validate([
            'supplier_id'            => ['required', 'exists:suppliers,id'],
            'project_name'           => ['nullable', 'string', 'max:255'],
            'invoice_number'         => ['required', 'string'],
            'purchase_date'          => ['required', 'date'],
            'products'               => ['required', 'array', 'min:1'],
            'products.*.id'          => ['required', 'exists:products,id'],
            'products.*.qty'         => ['required', 'integer', 'min:1'],
            'products.*.cost'        => ['required', 'numeric', 'gt:0'],
            'products.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
            'discount_amount'        => ['nullable', 'numeric', 'min:0'],
            'shipping_cost'          => ['nullable', 'numeric', 'min:0'],
            'payment_status'         => ['nullable', 'in:pending,paid,unpaid,due,partial'],
            'paid_amount'            => ['required', 'numeric', 'min:0'],
            'notes'                  => ['nullable', 'string'],
        ], [
            'products.*.cost.gt'       => 'Unit Cost (₹) must be greater than 0 for all product items.',
            'products.*.cost.required' => 'Unit Cost (₹) is required for all product items.',
        ]);

        $firmId = $purchase->firm_id;

        $existsInv = Purchase::where('firm_id', $firmId)->where('invoice_number', $validated['invoice_number'])->where('id', '!=', $purchase->id)->exists();
        if ($existsInv) {
            return back()->withErrors(['invoice_number' => 'Invoice number already exists for this firm.'])->withInput();
        }

        $projectName = isset($validated['project_name']) && trim($validated['project_name']) !== ''
            ? trim($validated['project_name'])
            : null;
        $this->ensureOptionalProjectNameSchema('purchases');
        $this->ensureValidProductForeignKey('purchase_items');

        $purchase->loadMissing(['supplier', 'items.product']);
        $before = [
            'invoice_number' => $purchase->invoice_number,
            'project_name'   => $purchase->project_name,
            'supplier_name'  => $purchase->supplier->company_name ?? 'N/A',
            'grand_total'    => $purchase->grand_total,
            'paid_amount'    => $purchase->paid_amount,
            'payment_status' => $purchase->payment_status,
            'items_count'    => $purchase->items->count(),
            'items_summary'  => $purchase->items->map(fn($it) => ($it->product->name ?? 'Item') . ' (x' . $it->quantity . ')')->join(', '),
        ];

        try {
            DB::transaction(function () use ($validated, $purchase, $projectName) {
                // Revert old inventory stock additions
                foreach ($purchase->items as $oldItem) {
                    Product::where('id', $oldItem->product_id)->decrement('stock_quantity', $oldItem->quantity);
                }
                $purchase->items()->delete();

                $subtotal = 0;
                $totalTax = 0;
                $itemsData = [];

                foreach ($validated['products'] as $item) {
                    $itemSubtotal = $item['qty'] * $item['cost'];
                    $taxPercent = $item['tax_percent'] ?? 0;
                    $itemTax = ($itemSubtotal * $taxPercent) / 100;

                    $subtotal += $itemSubtotal;
                    $totalTax += $itemTax;

                    $itemsData[] = [
                        'product_id'  => $item['id'],
                        'unit_cost'   => $item['cost'],
                        'quantity'    => $item['qty'],
                        'subtotal'    => $itemSubtotal,
                        'tax_percent' => $taxPercent,
                        'tax_amount'  => $itemTax,
                    ];
                }

                $discount = $validated['discount_amount'] ?? 0;
                $shipping = $validated['shipping_cost'] ?? 0;
                $grandTotal = $subtotal + $totalTax - $discount + $shipping;

                $statusInput = $validated['payment_status'] ?? 'pending';
                if ($statusInput === 'paid') {
                    $paid = $grandTotal;
                    $paymentStatus = 'paid';
                } elseif ($statusInput === 'unpaid' || $statusInput === 'pending') {
                    $paid = 0.00;
                    $paymentStatus = $statusInput;
                } else {
                    $paid = (float)$validated['paid_amount'];
                    $paymentStatus = $statusInput;
                }

                if ($paid > ($grandTotal + 0.001)) {
                    throw new \InvalidArgumentException('Paid Amount (₹' . number_format($paid, 2) . ') cannot be greater than Grand Total (₹' . number_format($grandTotal, 2) . ').');
                }

                $purchase->update([
                    'project_name'    => $projectName,
                    'invoice_number'  => $validated['invoice_number'],
                    'supplier_id'     => $validated['supplier_id'],
                    'purchase_date'   => $validated['purchase_date'],
                    'subtotal'        => $subtotal,
                    'tax_amount'      => $totalTax,
                    'discount_amount' => $discount,
                    'shipping_cost'   => $shipping,
                    'grand_total'     => $grandTotal,
                    'paid_amount'     => $paid,
                    'payment_status'  => $paymentStatus,
                    'notes'           => $validated['notes'] ?? null,
                ]);

                foreach ($itemsData as $iData) {
                    $purchase->items()->create($iData);

                    // Increment new stock
                    $product = Product::find($iData['product_id']);
                    $product->increment('stock_quantity', $iData['quantity']);
                    $product->update(['cost_price' => $iData['unit_cost']]);
                }
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['paid_amount' => $e->getMessage()])->withInput();
        }

        $purchase->load(['supplier', 'items.product']);
        $after = [
            'invoice_number' => $purchase->invoice_number,
            'project_name'   => $purchase->project_name,
            'supplier_name'  => $purchase->supplier->company_name ?? 'N/A',
            'grand_total'    => $purchase->grand_total,
            'paid_amount'    => $purchase->paid_amount,
            'payment_status' => $purchase->payment_status,
            'items_count'    => $purchase->items->count(),
            'items_summary'  => $purchase->items->map(fn($it) => ($it->product->name ?? 'Item') . ' (x' . $it->quantity . ')')->join(', '),
        ];
        TransactionAuditLog::record('purchase', 'update', $purchase, $before, $after);

        return redirect()->route('purchases.index')->with('success', 'Purchase order updated successfully & product stock recalculated!');
    }

    public function show(Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $purchase->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $purchase->load('supplier', 'user', 'items.product.category', 'items.product.brand', 'firm', 'payments');
        return view('purchases.show', compact('purchase'));
    }

    public function printInvoice(Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $purchase->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $purchase->load('supplier', 'user', 'items.product.category', 'items.product.brand', 'firm');
        return view('purchases.print', compact('purchase'));
    }

    public function destroy(Purchase $purchase)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $purchase->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $purchase->loadMissing(['supplier', 'items.product']);
        TransactionAuditLog::record('purchase', 'delete', $purchase);

        DB::transaction(function () use ($purchase) {
            foreach ($purchase->items as $item) {
                Product::where('id', $item->product_id)->decrement('stock_quantity', $item->quantity);
            }
            $purchase->delete();
        });

        return redirect()->route('purchases.index')->with('success', 'Purchase record deleted and stock decremented.');
    }
}
