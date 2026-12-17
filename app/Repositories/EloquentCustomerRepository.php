<?php

namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    // Di dalam class:
    public function all(array $filters): LengthAwarePaginator
    {
        $query = Customer::with('category:id,name')->latest();

        if ($search = ($filters['search'] ?? null)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($categoryId = ($filters['category_id'] ?? null)) {
            $query->where('category_id', $categoryId);
        }

        return $query->paginate(10);
    }

    public function trashed(): Collection
    {
        return Customer::onlyTrashed()
            ->with('category:id,name')
            ->latest('deleted_at')
            ->get();
    }

    public function find(string $id): Customer
    {
        return Customer::with('category')->findOrFail($id);
    }

    public function findTrashed(string $id): Customer
    {
        return Customer::onlyTrashed()->findOrFail($id);
    }

    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer;
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }

    public function restore(Customer $customer): void
    {
        $customer->restore();
    }
}
