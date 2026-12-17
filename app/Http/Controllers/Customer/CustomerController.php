<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(private CustomerService $customerService) {}


    /**
     * Display a listing of the resource.
     */
    // public function index()
    // {
    //     // logic

    //     $customers = Customer::select('id', 'name', 'address', 'category_id')
    //         ->latest()
    //         ->with('category:id,name')
    //         ->get();
    //     // dd($customers);

    //     return view('customers.index', compact('customers'));
    //     // return response()->json($customers, 200);
    // }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        // $query = Customer::with('category:id,name')->latest();

        // if ($search = ($filters['search'] ?? null)) {
        //     $query->where(function ($q) use ($search) {
        //         $q->where('name', 'like', "%{$search}%")
        //             ->orWhere('email', 'like', "%{$search}%");
        //     });
        // }

        // if ($categoryId = ($filters['category_id'] ?? null)) {
        //     $query->where('category_id', $categoryId);
        // }

        // $customers = $query->get();
        $customers = $this->customerService
            ->all($filters)
            ->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('customers.index', compact('customers', 'categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('customers.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCustomerRequest $request)
    {
        $this->customerService->create($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // $customer = Customer::with('category')->findOrFail($id);
        $customer = $this->customerService->find($id);

        return view('customers.detail', compact('customer'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // $customer = Customer::findOrFail($id);

        $customer = $this->customerService->find($id);
        $categories = Category::orderBy('name')->get();

        return view('customers.edit', compact('customer', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCustomerRequest $request, string $id)
    {
        // $customer = Customer::findOrFail($id);
        $customer = $this->customerService->find($id);

        // $customer->update($request->validated());
        $this->customerService->update($customer, $request->validated());

        return redirect()
            ->route('customers.index')
            ->with('success', 'Update Customer Successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // $customer = Customer::findOrFail($id);
        // $customer->delete();

        $customer = $this->customerService->find($id);
        $this->customerService->delete($customer);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer berhasil dihapus sementara.');
    }

    public function trash()
    {
        // $customers = Customer::onlyTrashed()
        //     ->with('category:id,name')
        //     ->latest('deleted_at')
        //     ->get();

        $customers = $this->customerService->trashed();

        return view('customers.trash', compact('customers'));
    }

    public function restore(string $id)
    {
        // $customer = Customer::onlyTrashed()->findOrFail($id);
        // $customer->restore();

        $customer = $this->customerService->findTrashed($id);
        $this->customerService->restore($customer);

        return redirect()
            ->route('customers.trash')
            ->with('success', 'Customer success recovery');
    }
}
