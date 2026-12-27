<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customers\StoreCustomerRequest;
use App\Http\Requests\Customers\UpdateCustomerRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($x) => $x->where('name', 'like', '%'.$request->search.'%')->orWhere('phone', 'like', '%'.$request->search.'%')))
            ->when($request->filled('customer_type'), fn ($q) => $q->where('customer_type', $request->customer_type))
            ->withCount('orders')->orderBy('name')->paginate(15)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.form');
    }

    public function store(StoreCustomerRequest $request)
    {
        $customer = Customer::create($request->validated());
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'customer.created', 'entity_type' => 'customer', 'entity_id' => $customer->id, 'meta' => null, 'ip_address' => $request->ip(), 'created_at' => now()]);

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function show(Customer $customer)
    {
        $orders = $customer->orders()->latest()->paginate(10);

        return view('customers.show', compact('customer', 'orders'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.form', compact('customer'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer)
    {
        $customer->update($request->validated());
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'customer.updated', 'entity_type' => 'customer', 'entity_id' => $customer->id, 'meta' => null, 'ip_address' => $request->ip(), 'created_at' => now()]);

        return redirect()->route('customers.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->orders()->exists()) {
            return back()->with('error', 'Pelanggan tidak dapat dihapus karena masih memiliki pesanan.');
        }
        $customer->delete();

        return back()->with('success', 'Pelanggan berhasil dihapus.');
    }
}
