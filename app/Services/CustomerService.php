<?php

namespace App\Services;

use App\Models\Customer;
use App\Repositories\CustomerRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CustomerService
{

    public function __construct(
        private CustomerRepositoryInterface $customers
    ) {}

    // Di dalam class:
    public function all(array $filters): LengthAwarePaginator
    {
        return $this->customers->all($filters);
    }

    public function trashed(): Collection
    {
        return $this->customers->trashed();
    }

    public function find(string $id): Customer
    {
        return $this->customers->find($id);
    }

    public function findTrashed(string $id): Customer
    {
        return $this->customers->findTrashed($id);
    }

    public function create(array $data): Customer
    {
        return $this->customers->create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        return $this->customers->update($customer, $data);
    }

    public function delete(Customer $customer): void
    {
        $this->customers->delete($customer);
    }

    public function restore(Customer $customer): void
    {
        $this->customers->restore($customer);
    }
}
