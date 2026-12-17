<?php

namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CustomerRepositoryInterface
{
    public function create(array $data): Customer;

    public function update(Customer $customer, array $data): Customer;

    public function delete(Customer $customer): void;

    public function restore(Customer $customer): void;

    // Di dalam interface:
    public function all(array $filters): LengthAwarePaginator;

    public function trashed(): Collection;

    public function find(string $id): Customer;

    public function findTrashed(string $id): Customer;
}
