<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Customer::with('firm');

        if (!$user->isSuperAdmin()) {
            $query->where('customers.firm_id', $user->firm_id);
        } elseif ($request->filled('firm_id')) {
            $query->where('customers.firm_id', $request->firm_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customers.company_name', 'like', "%{$search}%")
                  ->orWhere('customers.gst_number', 'like', "%{$search}%")
                  ->orWhere('customers.email', 'like', "%{$search}%")
                  ->orWhere('customers.phone', 'like', "%{$search}%")
                  ->orWhere('customers.address', 'like', "%{$search}%");
            });
        }

        // Sorting logic
        $sortBy = $request->get('sort_by');
        $sortOrder = strtolower($request->get('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy) {
            if ($sortBy === 'firm_name') {
                $query->leftJoin('firms', 'customers.firm_id', '=', 'firms.id')
                      ->select('customers.*')
                      ->orderBy('firms.name', $sortOrder);
            } elseif (in_array($sortBy, ['company_name', 'gst_number', 'address', 'email', 'phone', 'status', 'created_at'])) {
                $query->orderBy("customers.{$sortBy}", $sortOrder);
            } else {
                $query->latest('customers.created_at');
            }
        } else {
            $query->latest('customers.created_at');
        }

        $customers = $query->paginate(10)->withQueryString();
        $firms = $user->isSuperAdmin() ? \App\Models\Firm::all() : collect();

        return view('customers.index', compact('customers', 'firms'));
    }

    public function printReport(Request $request)
    {
        $user = auth()->user();
        $query = Customer::with('firm');

        if (!$user->isSuperAdmin()) {
            $query->where('customers.firm_id', $user->firm_id);
        } elseif ($request->filled('firm_id')) {
            $query->where('customers.firm_id', $request->firm_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customers.company_name', 'like', "%{$search}%")
                  ->orWhere('customers.gst_number', 'like', "%{$search}%")
                  ->orWhere('customers.email', 'like', "%{$search}%")
                  ->orWhere('customers.phone', 'like', "%{$search}%")
                  ->orWhere('customers.address', 'like', "%{$search}%");
            });
        }

        // Sorting logic
        $sortBy = $request->get('sort_by');
        $sortOrder = strtolower($request->get('sort_order', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy) {
            if ($sortBy === 'firm_name') {
                $query->leftJoin('firms', 'customers.firm_id', '=', 'firms.id')
                      ->select('customers.*')
                      ->orderBy('firms.name', $sortOrder);
            } elseif (in_array($sortBy, ['company_name', 'gst_number', 'address', 'email', 'phone', 'status', 'created_at'])) {
                $query->orderBy("customers.{$sortBy}", $sortOrder);
            } else {
                $query->latest('customers.created_at');
            }
        } else {
            $query->latest('customers.created_at');
        }

        $customers = $query->get();
        $totalCustomers = $customers->count();
        $activeCustomers = $customers->where('status', 'active')->count();
        $inactiveCustomers = $totalCustomers - $activeCustomers;

        return view('customers.print', compact('customers', 'totalCustomers', 'activeCustomers', 'inactiveCustomers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $firmId = $user->isSuperAdmin() ? ($request->input('firm_id') ?? 1) : $user->firm_id;

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255', Rule::unique('customers', 'company_name')->where('firm_id', $firmId)],
            'email'        => ['nullable', 'email', 'max:255'],
            'phone'        => ['required', 'string', 'min:10', 'max:10', 'regex:/^[0-9]{10}$/'],
            'gst_number'   => ['required', 'string', 'max:50'],
            'address'      => ['required', 'string'],
            'status'       => ['required', 'in:active,inactive'],
        ], [
            'company_name.unique' => 'Company Name already exists.',
            'phone.min'   => 'Phone number must be exactly 10 digits.',
            'phone.max'   => 'Phone number must be exactly 10 digits.',
            'phone.regex' => 'Phone number must contain 10 digits only.',
        ]);

        $customer = Customer::create([
            'firm_id'      => $firmId,
            'company_name' => $validated['company_name'],
            'email'        => $validated['email'] ?? null,
            'phone'        => $validated['phone'],
            'gst_number'   => $validated['gst_number'],
            'address'      => $validated['address'],
            'status'       => $validated['status'],
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Customer created successfully.',
                'customer' => $customer
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer record added successfully.');
    }

    public function show(Customer $customer)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $customer->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $sales = $customer->sales()->latest()->paginate(5)->withQueryString();
        return view('customers.show', compact('customer', 'sales'));
    }

    public function edit(Customer $customer)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $customer->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $customer->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255', Rule::unique('customers', 'company_name')->where('firm_id', $customer->firm_id)->ignore($customer->id)],
            'email'        => ['nullable', 'email', 'max:255'],
            'phone'        => ['required', 'string', 'min:10', 'max:10', 'regex:/^[0-9]{10}$/'],
            'gst_number'   => ['required', 'string', 'max:50'],
            'address'      => ['required', 'string'],
            'status'       => ['required', 'in:active,inactive'],
        ], [
            'company_name.unique' => 'Company Name already exists.',
            'phone.min'   => 'Phone number must be exactly 10 digits.',
            'phone.max'   => 'Phone number must be exactly 10 digits.',
            'phone.regex' => 'Phone number must contain 10 digits only.',
        ]);

        $customer->update($validated);

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $customer->firm_id !== $user->firm_id) {
            abort(403, 'Unauthorized access to firm record.');
        }

        $childCounts = $customer->getChildRelationsCount();
        if (!empty($childCounts)) {
            $formattedDetails = [];
            foreach ($childCounts as $type => $count) {
                $formattedDetails[] = "{$count} " . Str::plural($type, $count);
            }
            $details = implode(', ', $formattedDetails);

            return back()->with('error', "Cannot delete customer '{$customer->company_name}' because it contains child records ({$details}). Please delete or reassign related records first.");
        }

        try {
            $customer->delete();
            return redirect()->route('customers.index')->with('success', 'Customer record deleted.');
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', "Cannot delete customer '{$customer->company_name}' due to database integrity constraints (associated child records exist).");
        } catch (\Exception $e) {
            return back()->with('error', 'An unexpected error occurred while deleting the customer: ' . $e->getMessage());
        }
    }
}
